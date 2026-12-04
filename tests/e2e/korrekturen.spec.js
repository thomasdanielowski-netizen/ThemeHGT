// Korrekturen aus dem Code-Review: Formular in einem synchronisierten Muster, Sammelaktion ohne Auswahl.
import { test, expect } from '@playwright/test';
import { BASIS, anmelden, wpPhp } from './hilfen.js';

test.describe.configure( { mode: 'serial' } );

let muster = 0;
let seite = 0;

test.beforeAll( () => {
	wpPhp( "global $wpdb; $wpdb->query( \"DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient%hgp\\_rate\\_%'\" );" );
	muster = Number( wpPhp( `echo wp_insert_post( array( 'post_type' => 'wp_block', 'post_status' => 'publish', 'post_title' => 'Kontakt (synchronisiert)', 'post_content' => '<!-- wp:hgp/anfrageformular /-->' ) );` ) );
	seite = Number( wpPhp( `echo wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Muster-Kontakt', 'post_name' => 'muster-kontakt', 'post_content' => '<!-- wp:block {"ref":${ muster }} /-->' ) );` ) );
} );

test.afterAll( () => {
	wpPhp( `wp_delete_post( ${ seite }, true ); wp_delete_post( ${ muster }, true ); foreach ( get_posts( array( 'post_type' => 'hgp_anfrage', 'post_status' => array( 'hgp_offen', 'hgp_test' ), 'posts_per_page' => -1, 'fields' => 'ids', 'meta_key' => '_hgp_email', 'meta_value' => 'muster@example.org' ) ) as $i ) { wp_delete_post( $i, true ); }` );
} );

test( 'Formular in einem synchronisierten Muster speichert die Anfrage', async ( { page } ) => {
	await page.goto( BASIS + '/muster-kontakt/' );
	await page.getByLabel( 'Name' ).fill( 'Muster Test' );
	await page.getByLabel( 'E-Mail-Adresse' ).fill( 'muster@example.org' );
	await page.getByLabel( 'Ihre Nachricht' ).fill( `Anfrage über ein synchronisiertes Muster (${ Date.now() }).` );
	await page.getByRole( 'button', { name: 'Anfrage senden' } ).click();
	await expect( page ).toHaveURL( /\/muster-kontakt\/\?anfrage=danke#anfrage$/ );
	await expect( page.locator( '.hgp-formular-bestaetigung' ) ).toBeVisible();
	const anzahl = wpPhp( "echo count( get_posts( array( 'post_type' => 'hgp_anfrage', 'post_status' => array( 'hgp_offen', 'hgp_test' ), 'fields' => 'ids', 'meta_key' => '_hgp_email', 'meta_value' => 'muster@example.org' ) ) );" );
	expect( anzahl ).toBe( '1' );
} );

test( 'Sammelaktion ohne Auswahl: Hinweis statt Fehlerseite', async ( { page } ) => {
	await anmelden( page );
	await page.goto( BASIS + '/wp-admin/admin.php?page=hgp-anfragen&status=alle' );
	await page.locator( '#hgp-sammelaktion' ).selectOption( 'erledigt' );
	await page.locator( '#hgp-uebernehmen-top' ).click();
	await expect( page.locator( '.notice-warning', { hasText: 'Bitte wählen Sie mindestens eine Anfrage' } ) ).toBeVisible();
} );

test( 'Beispielinhalte: Häkchen setzt die Startseite, auch wenn alles schon vorhanden ist', async ( { page } ) => {
	const vorher = wpPhp( "echo get_option( 'show_on_front' ) . '|' . (int) get_option( 'page_on_front' );" );
	const startseite = wpPhp( "echo Hundegesundheit\\Praxis\\Demo_Import::finden( 'seite-startseite' );" );
	expect( Number( startseite ) ).toBeGreaterThan( 0 );
	wpPhp( "update_option( 'show_on_front', 'posts' ); update_option( 'page_on_front', 0 );" );
	try {
		await anmelden( page );
		await page.goto( BASIS + '/wp-admin/admin.php?page=hgp-beispielinhalte' );
		const haken = page.getByLabel( 'Beispiel-Startseite als Startseite festlegen' );
		await expect( haken ).toBeChecked();
		await expect( haken ).toBeEnabled();
		await page.getByRole( 'button', { name: 'Fehlende Beispielinhalte anlegen' } ).click();
		await expect( page.locator( '.notice' ).filter( { hasText: 'Einstellung „Startseite“' } ) ).toBeVisible();
		expect( wpPhp( "echo get_option( 'show_on_front' ) . '|' . (int) get_option( 'page_on_front' );" ) ).toBe( `page|${ startseite }` );

		// Ist eine Startseite festgelegt, ist das Häkchen gesperrt.
		await page.goto( BASIS + '/wp-admin/admin.php?page=hgp-beispielinhalte' );
		await expect( page.getByLabel( 'Beispiel-Startseite als Startseite festlegen' ) ).toBeDisabled();
	} finally {
		const [ zeigt, seite ] = vorher.split( '|' );
		wpPhp( `update_option( 'show_on_front', '${ zeigt }' ); update_option( 'page_on_front', ${ Number( seite ) } );` );
	}
} );
