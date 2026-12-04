// Einrichtungsassistent und Verwaltung der Beispielinhalte.
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { BASIS, anmelden, wpPhp } from './hilfen.js';

test.describe.configure( { mode: 'serial' } );

const SEITE = BASIS + '/wp-admin/admin.php?page=hgp-einrichtung';

async function globaleStileAendern( page, code ) {
	return page.evaluate( async ( { basis, code } ) => {
		const nonce = await ( await fetch( basis + '/wp-admin/admin-ajax.php?action=rest-nonce' ) ).text();
		const kopf = { 'X-WP-Nonce': nonce, 'Content-Type': 'application/json' };
		const themen = await ( await fetch( basis + '/wp-json/wp/v2/themes?status=active', { headers: kopf } ) ).json();
		const id = themen[ 0 ]._links[ 'wp:user-global-styles' ][ 0 ].href.split( '/' ).pop();
		const daten = await ( await fetch( `${ basis }/wp-json/wp/v2/global-styles/${ id }?context=edit`, { headers: kopf } ) ).json();
		const settings = daten.settings ?? {};
		settings.custom = settings.custom ?? {};
		new Function( 'settings', code )( settings );
		return ( await fetch( `${ basis }/wp-json/wp/v2/global-styles/${ id }`, { method: 'POST', headers: kopf, body: JSON.stringify( { settings, styles: daten.styles ?? {} } ) } ) ).ok;
	}, { basis: BASIS, code } );
}

test( 'Durchlauf: Design, Farben mit Kontrastwarnung, Kontakt, Testmodus, Beispielinhalte', async ( { page } ) => {
	const vorherName = wpPhp( "echo get_option( 'blogname' );" );
	await anmelden( page );
	await page.goto( SEITE );
	await expect( page.locator( '[aria-current="step"]' ) ).toHaveText( 'Design' );
	await expect( page.locator( 'input[name="design"][value="klar"]' ) ).toBeChecked();
	const axe = await new AxeBuilder( { page } ).include( '.hgp-assistent' ).withTags( [ 'wcag2a', 'wcag2aa' ] ).analyze();
	expect( axe.violations.map( ( v ) => v.id ) ).toEqual( [] );
	await page.getByRole( 'button', { name: 'Speichern und weiter' } ).click();

	// Name, Logo, Farben: zu helle Hauptfarbe → Warnung, Schritt bleibt offen.
	await expect( page.locator( '[aria-current="step"]' ) ).toHaveText( 'Name, Logo und Farben' );
	await expect( page.getByLabel( 'Name der Website' ) ).toHaveValue( vorherName );
	await page.locator( '#hgp-farbe-primaer' ).fill( '#88c0c0' );
	await page.getByRole( 'button', { name: 'Speichern und weiter' } ).click();
	await expect( page.locator( '.notice-warning', { hasText: 'Schrift auf Schaltflächen' } ) ).toBeVisible();
	await expect( page.locator( '[aria-current="step"]' ) ).toHaveText( 'Name, Logo und Farben' );
	await expect( page.locator( '#hgp-farbe-primaer' ) ).toHaveValue( '#88c0c0' );
	await expect( page.getByText( 'Vorlage: #1D6A72' ) ).toBeVisible();

	// Vorlagenfarben wiederherstellen.
	await page.getByLabel( 'Alle Farben auf die Vorlage des Designs zurücksetzen' ).check();
	await page.getByRole( 'button', { name: 'Speichern und weiter' } ).click();
	await expect( page.locator( '[aria-current="step"]' ) ).toHaveText( 'Kontakt und Arbeitsweise' );
	expect( wpPhp( "echo strtolower( Hundegesundheit\\Theme\\Globale_Stile::farbe( 'primaer' ) );" ) ).toBe( '#1d6a72' );

	// Kontakt: Arbeitsweise „noch offen“ ist vorausgewählt.
	await expect( page.getByRole( 'radio', { name: /Noch offen/ } ) ).toBeChecked();
	await page.getByRole( 'button', { name: 'Speichern und weiter' } ).click();

	// Anfragen: bestehende Website → Testmodus nicht vorausgewählt, deutlicher Hinweis.
	await expect( page.locator( '[aria-current="step"]' ) ).toHaveText( 'Anfragen und Testmodus' );
	await expect( page.getByLabel( 'Anfragen nur speichern, nicht per E-Mail versenden' ) ).not.toBeChecked();
	await expect( page.getByText( 'Ihr Formular versendet derzeit echte Anfragen.' ) ).toBeVisible();
	await page.getByRole( 'button', { name: 'Speichern und weiter' } ).click();
	expect( wpPhp( "echo Hundegesundheit\\Praxis\\Einstellungen::wert( 'testmodus' ) ? 'an' : 'aus';" ) ).toBe( 'aus' );

	// Beispielinhalte: alles vorhanden.
	await expect( page.getByText( 'Alle Beispielinhalte sind vorhanden.' ) ).toBeVisible();
	await page.getByRole( 'button', { name: 'Speichern und weiter' } ).click();
	await expect( page.locator( '[aria-current="step"]' ) ).toHaveText( 'Fertig' );
	await expect( page.getByRole( 'link', { name: 'Website ansehen' } ) ).toBeVisible();
	await expect( page.locator( '.notice-warning.inline:not(.update-nag)' ) ).toContainText( 'Impressum' );
} );

test( 'Konfliktschutz: Farben werden nicht über eine Website-Editor-Änderung geschrieben', async ( { page } ) => {
	await anmelden( page );
	await page.goto( SEITE + '&schritt=marke' );
	expect( await globaleStileAendern( page, "settings.custom.hgtTestmarke = 'editor';" ) ).toBe( true );
	try {
		await page.locator( '#hgp-farbe-primaer' ).fill( '#174f56' );
		await page.getByRole( 'button', { name: 'Speichern und weiter' } ).click();
		await expect( page.locator( '.notice-error' ) ).toContainText( 'inzwischen an anderer Stelle geändert' );
		expect( wpPhp( "echo strtolower( Hundegesundheit\\Theme\\Globale_Stile::farbe( 'primaer' ) );" ) ).toBe( '#1d6a72' );
	} finally {
		expect( await globaleStileAendern( page, 'delete settings.custom.hgtTestmarke;' ) ).toBe( true );
	}
} );

test( 'Beispielinhalte: Statusliste und Aktualisieren', async ( { page } ) => {
	await anmelden( page );
	await page.goto( BASIS + '/wp-admin/admin.php?page=hgp-beispielinhalte' );
	const zeilen = page.locator( 'table tbody tr' );
	expect( await zeilen.count() ).toBeGreaterThan( 15 );
	await expect( zeilen.filter( { hasText: 'Galerie' } ).first() ).toContainText( 'unverändert' );
	await expect( page.locator( 'table' ) ).not.toContainText( 'nicht vorhanden' );
	await page.getByRole( 'button', { name: 'Unveränderte auf den neuesten Stand bringen' } ).click();
	await expect( page.locator( '.notice-success' ) ).toContainText( 'aktualisiert' );
	const axe = await new AxeBuilder( { page } ).include( '.wrap' ).withTags( [ 'wcag2a', 'wcag2aa' ] ).analyze();
	expect( axe.violations.map( ( v ) => v.id ) ).toEqual( [] );
} );
