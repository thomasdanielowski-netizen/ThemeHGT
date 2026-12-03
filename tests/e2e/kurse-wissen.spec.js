// Kurse (Termine, Anfrage zu einem Termin, Schnittstelle) und Wissensbereich (gezielte Sichtbarkeit).
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { BASIS, anmelden, wpPhp } from './hilfen.js';

test.describe.configure( { mode: 'serial' } );

const KURS = "Hundegesundheit\\Praxis\\Demo_Import::finden( 'kurs-bewegung' )";

async function axePruefen( page ) {
	const axe = await new AxeBuilder( { page } ).withTags( [ 'wcag2a', 'wcag2aa', 'wcag21aa', 'wcag22aa' ] ).analyze();
	expect( axe.violations.map( ( v ) => `${ v.id }: ${ v.nodes.map( ( n ) => n.target.join( ' ' ) ).slice( 0, 3 ).join( ', ' ) }` ) ).toEqual( [] );
}

test.beforeAll( () => {
	// Demotermine relativ zu heute neu setzen und Ratenbegrenzung zurücksetzen.
	wpPhp( "$d = Hundegesundheit\\Praxis\\Demo_Import::daten(); foreach ( $d['kurse'] as $k ) { update_post_meta( Hundegesundheit\\Praxis\\Demo_Import::finden( $k['id'] ), 'hgp_termine', Hundegesundheit\\Praxis\\Demo_Import::termine_aus_vorlage( $k['termine'] ) ); } global $wpdb; $wpdb->query( \"DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\\\_transient%hgp\\\\_rate\\\\_%'\" );" );
} );

test( 'Kurs: kommende Termine, vergangene und ausgebuchte korrekt behandelt', async ( { page } ) => {
	const id = wpPhp( `echo ${ KURS };` );
	// Einen vergangenen und einen ausgebuchten Termin ergänzen.
	wpPhp( `$id = ${ KURS }; $t = get_post_meta( $id, 'hgp_termine', true ); $t[] = array( 'schluessel' => 'vorbei', 'beginn' => '2020-01-01T10:00', 'verfuegbarkeit' => 'offen' ); $t[] = array( 'schluessel' => 'voll', 'beginn' => wp_date( 'Y-m-d', time() + 90 * DAY_IN_SECONDS ) . 'T09:00', 'verfuegbarkeit' => 'ausgebucht' ); update_post_meta( $id, 'hgp_termine', $t );` );
	try {
		await page.goto( `${ BASIS }/?p=${ id }` );
		const termine = page.locator( '.hgp-termin' );
		await expect( termine ).toHaveCount( 4 );
		await expect( page.locator( '.hgp-kurs-termine' ) ).not.toContainText( '2020' );
		await expect( page.locator( '.hgp-termin--ausgebucht' ) ).toContainText( 'Ausgebucht' );
		await expect( page.locator( '.hgp-termin--ausgebucht a' ) ).toHaveCount( 0 );
		await expect( page.locator( '.hgp-termin' ).first() ).toContainText( 'laut Stand vom' );
		await expect( page.locator( '.hgp-kurs-termine__hinweis' ) ).toContainText( 'keine verbindliche Anmeldung' );
		await axePruefen( page );

		// Schnittstelle: nur künftige, öffentliche Angaben.
		const api = await ( await page.request.get( `${ BASIS }/wp-json/hgp/v1/termine?kurs=${ id }` ) ).json();
		expect( api.map( ( t ) => t.schluessel ) ).not.toContain( 'vorbei' );
		expect( api.length ).toBe( 4 );
		expect( Object.keys( api[ 0 ] ) ).not.toContain( 'extern_id' );
	} finally {
		wpPhp( `$id = ${ KURS }; $t = array_values( array_filter( get_post_meta( $id, 'hgp_termine', true ), fn( $x ) => ! in_array( $x['schluessel'], array( 'vorbei', 'voll' ), true ) ) ); update_post_meta( $id, 'hgp_termine', $t );` );
	}
} );

test( 'Anfrage zu einem Termin: Vorauswahl, Hinweis und Bestätigung', async ( { page } ) => {
	const id = wpPhp( `echo ${ KURS };` );
	await page.goto( `${ BASIS }/?p=${ id }` );
	await page.locator( '.hgp-termin' ).nth( 1 ).getByRole( 'link', { name: /Zu diesem Termin anfragen/ } ).click();
	await expect( page ).toHaveURL( /kurs=\d+&termin=t2/ );
	const auswahl = page.getByLabel( 'Worum geht es?' );
	await expect( auswahl.locator( 'option:checked' ) ).toContainText( 'Fit im Alltag' );
	await expect( page.locator( '#hgp-hinweis-bezug' ) ).toContainText( 'keine verbindliche Anmeldung' );
	await expect( auswahl ).toHaveAttribute( 'aria-describedby', 'hgp-hinweis-bezug' );

	const nachricht = 'Kursanfrage ' + Date.now();
	await page.getByLabel( 'Name' ).fill( 'Kurs Interessiert' );
	await page.getByLabel( 'E-Mail-Adresse' ).fill( 'kurs@example.org' );
	await page.getByLabel( 'Ihre Nachricht' ).fill( nachricht );
	await page.getByRole( 'button', { name: 'Anfrage senden' } ).click();
	await expect( page ).toHaveURL( /anfrage=danke&art=kurs/ );
	await expect( page.locator( '.hgp-formular-bestaetigung' ) ).toContainText( 'noch keine verbindliche Anmeldung' );
	const bezug = wpPhp( `$p = get_posts( array( 'post_type' => 'hgp_anfrage', 'post_status' => array( 'hgp_offen', 'hgp_test' ), 's' => '${ nachricht }', 'posts_per_page' => 1 ) ); echo get_post_meta( $p[0]->ID, '_hgp_bezug_titel', true );` );
	expect( bezug ).toMatch( /^Kurs: Fit im Alltag – Bewegungskurs – \d{2}\.\d{2}\.\d{4}, 18:00 Uhr$/ );
} );

test( 'Kursübersicht ist barrierefrei', async ( { page } ) => {
	await page.goto( BASIS + '/kurse/' );
	await expect( page.locator( '.hgp-kurs-karte' ) ).toHaveCount( 2 );
	await axePruefen( page );
} );

test( 'Wissen: verborgen ohne echte Artikel – nur Seite und Links, Archive bleiben', async ( { page, browser } ) => {
	const antwort = await page.goto( BASIS + '/wissen/' );
	expect( antwort.status() ).toBe( 404 );
	expect( await page.locator( 'meta[name="robots"]' ).getAttribute( 'content' ) ).toContain( 'noindex' );
	await page.goto( BASIS + '/' );
	await expect( page.locator( 'nav a', { hasText: 'Wissen' } ) ).toHaveCount( 0 );
	expect( await ( await page.request.get( BASIS + '/wp-sitemap-posts-page-1.xml' ) ).text() ).not.toContain( '/wissen/' );
	expect( ( await page.request.get( BASIS + '/category/bewegung/' ) ).status() ).toBe( 200 );
	expect( ( await page.request.get( BASIS + '/feed/' ) ).status() ).toBe( 200 );

	// Redakteure sehen die Seite mit Hinweis.
	const kontext = await browser.newContext();
	const redaktion = await kontext.newPage();
	await anmelden( redaktion );
	await redaktion.goto( BASIS + '/wissen/' );
	await expect( redaktion.locator( '.hgp-wissen-hinweis' ) ).toContainText( 'Noch nicht öffentlich' );
	await kontext.close();
} );

test( 'Wissen: veröffentlichter Beispielartikel zählt nicht, echter Artikel schaltet frei', async ( { page } ) => {
	const demo = wpPhp( "echo Hundegesundheit\\Praxis\\Demo_Import::finden( 'artikel-bewegung' );" );
	const angebot = wpPhp( "echo Hundegesundheit\\Praxis\\Demo_Import::finden( 'angebot-gesundheitstraining' );" );
	let echt = '';
	try {
		wpPhp( `wp_publish_post( ${ demo } );` );
		expect( ( await page.request.get( BASIS + '/wissen/' ) ).status() ).toBe( 404 );

		echt = wpPhp( `$id = wp_insert_post( array( 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => 'Ruhepausen richtig planen', 'post_content' => '<!-- wp:paragraph --><p>Pausen sind Teil des Trainings.</p><!-- /wp:paragraph -->', 'post_excerpt' => 'Warum Pausen so wichtig sind.' ) ); add_post_meta( $id, 'hgp_passendes_angebot', ${ angebot } ); echo $id;` );
		const seite = await page.goto( BASIS + '/wissen/' );
		expect( seite.status() ).toBe( 200 );
		await expect( page.locator( '.hgt-artikel__karte', { hasText: 'Ruhepausen richtig planen' } ) ).toBeVisible();
		await expect( page.locator( 'nav a', { hasText: 'Wissen' } ).first() ).toBeVisible();
		await axePruefen( page );

		// Verweise in beide Richtungen.
		await page.goto( `${ BASIS }/?p=${ echt }` );
		await expect( page.locator( '.hgp-angebot-karte', { hasText: 'Gesundheitstraining' } ) ).toBeVisible();
		await axePruefen( page );
		await page.goto( BASIS + '/angebote/gesundheitstraining/' );
		await expect( page.locator( '.hgp-artikel-karte', { hasText: 'Ruhepausen richtig planen' } ) ).toBeVisible();
	} finally {
		if ( echt ) {
			wpPhp( `wp_delete_post( ${ echt }, true );` );
		}
		wpPhp( `wp_update_post( array( 'ID' => ${ demo }, 'post_status' => 'draft' ) );` );
	}
	expect( ( await page.request.get( BASIS + '/wissen/' ) ).status() ).toBe( 404 );
} );
