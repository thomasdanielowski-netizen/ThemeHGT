// Design → Startseite: Abschnitte ausblenden, ordnen, hinzufügen – Wirkung auf der Website, gültiges Blockmarkup.
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { BASIS, anmelden, ungueltigeBloecke, wpPhp } from './hilfen.js';

const startseite = () => wpPhp( 'echo get_post_field( "post_content", (int) get_option( "page_on_front" ) );' );
const zuruecksetzen = ( inhalt ) => wpPhp( `wp_update_post( array( 'ID' => (int) get_option( 'page_on_front' ), 'post_content' => base64_decode( '${ Buffer.from( inhalt ).toString( 'base64' ) }' ) ) );` );

test( 'Startseite: ausblenden, nach oben schieben, Abschnitt hinzufügen', async ( { page } ) => {
	const vorher = startseite();
	try {
		await anmelden( page );
		await page.goto( BASIS + '/wp-admin/themes.php?page=hgt-startseite' );
		await expect( page.getByRole( 'heading', { level: 1, name: 'Startseite' } ) ).toBeVisible();
		const zeile = ( name ) => page.locator( '[data-hgt-abschnitt]' ).filter( { has: page.locator( '[data-hgt-name-text]', { hasText: new RegExp( `^${ name }$` ) } ) } );

		await zeile( 'Merkmale' ).getByRole( 'combobox' ).selectOption( 'ausgeblendet' );
		// „Ablauf“ per Tastatur direkt hinter den Einstieg.
		const hoch = zeile( 'Ablauf' ).getByRole( 'button', { name: /Nach oben/ } );
		await hoch.focus();
		for ( let i = 0; i < 3; i++ ) {
			await page.keyboard.press( 'Enter' );
		}
		await expect( page.locator( '#a11y-speak-polite' ) ).toContainText( '„Ablauf“ steht jetzt an Position 2.' );
		await page.getByRole( 'checkbox', { name: 'Häufige Fragen' } ).check();

		const axe = await new AxeBuilder( { page } ).include( '.wrap' ).analyze();
		expect( axe.violations.map( ( v ) => v.id ) ).toEqual( [] );

		await page.getByRole( 'button', { name: 'Startseite speichern' } ).click();
		await expect( page.locator( '.notice-success' ) ).toContainText( 'Die Startseite wurde gespeichert.' );
		await expect( page.locator( '[data-hgt-name-text]' ) ).toHaveText( [ 'Einstieg', 'Ablauf', 'Merkmale', 'Angebote', 'Über mich', 'Galerieausschnitt', 'Kontakt-Aufruf', 'Häufige Fragen' ] );
		await expect( zeile( 'Merkmale' ).getByRole( 'combobox' ) ).toHaveValue( 'ausgeblendet' );

		// Website: Merkmale fehlen, Ablauf direkt nach dem Einstieg, Fragen am Ende.
		await page.goto( BASIS + '/' );
		await expect( page.locator( '.hgt-merkmale-abschnitt' ) ).toHaveCount( 0 );
		const reihenfolge = await page.locator( 'main > .entry-content > section, main .wp-block-post-content > section' ).evaluateAll( ( s ) => s.map( ( e ) => e.className ) );
		expect( reihenfolge[ 0 ] ).toContain( 'hgt-hero' );
		expect( reihenfolge[ 1 ] ).toContain( 'hgt-abschnitt' );
		expect( await page.locator( 'main section' ).nth( 1 ).locator( '.hgt-schritte' ).count() ).toBe( 1 );
		expect( reihenfolge[ reihenfolge.length - 1 ] ).toContain( 'hgt-faq-abschnitt' );

		// Der Editor lädt den Inhalt ohne ungültige Blöcke.
		await page.goto( BASIS + '/wp-admin/post-new.php?post_type=page' );
		await page.waitForFunction( () => window.wp?.blocks?.getBlockTypes?.().length > 50 );
		expect( await ungueltigeBloecke( page, startseite() ) ).toEqual( [] );
	} finally {
		zuruecksetzen( vorher );
	}
} );

test( 'Startseite ohne JavaScript: Positionsfelder; Hinweis, wenn die Hauptüberschrift fehlt', async ( { browser } ) => {
	const vorher = startseite();
	const kontext = await browser.newContext( { javaScriptEnabled: false } );
	const page = await kontext.newPage();
	try {
		await anmelden( page );
		await page.goto( BASIS + '/wp-admin/themes.php?page=hgt-startseite' );
		const zeilen = page.locator( '[data-hgt-abschnitt]' );
		await zeilen.filter( { hasText: 'Kontakt-Aufruf' } ).getByLabel( 'Position' ).fill( '0' );
		await zeilen.filter( { hasText: 'Einstieg' } ).getByRole( 'combobox' ).selectOption( 'ausgeblendet' );
		await page.getByRole( 'button', { name: 'Startseite speichern' } ).click();
		await expect( page.locator( '.notice-success' ) ).toBeVisible();
		await expect( page.locator( '.notice-warning', { hasText: 'keine sichtbare Hauptüberschrift' } ) ).toBeVisible();
		await expect( page.locator( '[data-hgt-name-text]' ).first() ).toHaveText( 'Kontakt-Aufruf' );
	} finally {
		await kontext.close();
		zuruecksetzen( vorher );
	}
} );
