// Plugin-Kern: Einstellungen, Angebotsliste, Feld-Panel im Editor, neue Blöcke.
import { test, expect } from '@playwright/test';
import { BASIS, anmelden, ungueltigeBloecke } from './hilfen.js';

test.describe.configure( { mode: 'serial' } );

test( 'Einstellungen: Arbeitsweise steuert die Ortsangaben', async ( { page } ) => {
	await anmelden( page );
	await page.goto( BASIS + '/wp-admin/admin.php?page=hgp-praxis' );
	await page.check( 'input[value="praxis"]' );
	await page.fill( '#hgp-adresse', 'Beispielweg 1\n12345 Beispielstadt' );
	await page.click( '#submit' );
	await expect( page.locator( '#setting-error-settings_updated, .notice-success, .updated' ).first() ).toBeVisible();
	await expect( page.getByRole( 'cell', { name: /Beispielweg 1/ } ) ).toBeVisible();

	await page.goto( BASIS + '/angebote/gesundheitstraining/' );
	await expect( page.locator( '.hgp-angebot-details dt', { hasText: 'Ort' } ) ).toBeVisible();

	// Zurück auf „noch offen“: kein Ort, keine Adresse – auch wenn das Feld gefüllt bleibt.
	await page.goto( BASIS + '/wp-admin/admin.php?page=hgp-praxis' );
	await page.check( 'input[value="noch_offen"]' );
	await page.click( '#submit' );
	await page.goto( BASIS + '/angebote/gesundheitstraining/' );
	await expect( page.locator( '.hgp-angebot-details dt', { hasText: 'Ort' } ) ).toHaveCount( 0 );
	expect( await page.content() ).not.toContain( 'Beispielweg' );

	await page.goto( BASIS + '/wp-admin/admin.php?page=hgp-praxis' );
	await page.fill( '#hgp-adresse', '' );
	await page.click( '#submit' );
} );

test( 'Angebotsliste: Aktiv-Schalter und Reihenfolge ohne JavaScript bedienbar', async ( { page } ) => {
	await anmelden( page );
	await page.goto( BASIS + '/wp-admin/edit.php?post_type=hgp_angebot' );
	const titel = page.locator( '#the-list .row-title' );
	const vorher = await titel.allInnerTexts();
	expect( vorher.slice( 0, 3 ) ).toEqual( [ 'Gesundheitstraining', 'Ernährungsberatung', 'Seniorenfitness' ] );

	await page.getByRole( 'link', { name: '„Ernährungsberatung“ nach oben verschieben' } ).click();
	await expect( page.locator( '.notice-success' ) ).toContainText( 'Reihenfolge' );
	expect( ( await titel.allInnerTexts() ).slice( 0, 2 ) ).toEqual( [ 'Ernährungsberatung', 'Gesundheitstraining' ] );
	await page.getByRole( 'link', { name: '„Ernährungsberatung“ nach unten verschieben' } ).click();
	expect( ( await titel.allInnerTexts() ).slice( 0, 2 ) ).toEqual( [ 'Gesundheitstraining', 'Ernährungsberatung' ] );

	await page.getByRole( 'link', { name: '„Seniorenfitness“ deaktivieren' } ).click();
	await expect( page.locator( '.notice-success' ) ).toContainText( 'inaktiv' );
	await page.goto( BASIS + '/' );
	await expect( page.locator( '.hgp-angebot-karte' ) ).toHaveCount( 2 );

	await page.goto( BASIS + '/wp-admin/edit.php?post_type=hgp_angebot' );
	await page.getByRole( 'link', { name: '„Seniorenfitness“ aktivieren' } ).click();
	await page.goto( BASIS + '/' );
	await expect( page.locator( '.hgp-angebot-karte' ) ).toHaveCount( 3 );
} );

test( 'Feld-Panel im Editor speichert Preis und Einheit', async ( { page } ) => {
	await anmelden( page );
	await page.goto( BASIS + '/wp-admin/edit.php?post_type=hgp_angebot' );
	await page.locator( '#the-list .row-title', { hasText: 'Seniorenfitness' } ).click();
	await page.waitForSelector( 'iframe[name="editor-canvas"], .editor-styles-wrapper' );
	await page.evaluate( () => window.wp.data.dispatch( 'core/edit-post' )?.openGeneralSidebar?.( 'edit-post/document' ) );

	const panel = page.locator( '.hgp-angebot-felder' );
	await expect( panel ).toBeVisible();
	if ( ! ( await panel.locator( 'select' ).first().isVisible() ) ) {
		await panel.getByRole( 'button', { name: 'Angebotsdetails' } ).click();
	}
	await expect( panel.getByText( 'Arbeitsweise „Noch offen“' ) ).toBeVisible();
	await panel.getByLabel( 'Preisangabe' ).selectOption( 'ab' );
	await panel.getByLabel( 'Betrag in Euro' ).fill( '45,50' );
	await panel.getByLabel( 'Einheit' ).fill( 'je Termin' );
	await page.getByRole( 'button', { name: 'Aktualisieren', exact: true } ).or( page.getByRole( 'button', { name: 'Speichern', exact: true } ) ).first().click();
	await expect( page.locator( '.components-snackbar' ).first() ).toBeVisible();

	await page.goto( BASIS + '/angebote/seniorenfitness/' );
	await expect( page.locator( '.hgp-angebot-details' ) ).toContainText( 'ab 45,50 € je Termin' );

	// Zurücksetzen auf die Demowerte.
	const id = await page.evaluate( () => document.body.className.match( /postid-(\d+)/ )?.[ 1 ] );
	await page.goto( `${ BASIS }/wp-admin/post.php?post=${ id }&action=edit` );
	await page.waitForFunction( () => window.wp?.data?.select( 'core/editor' )?.getCurrentPostId() );
	await page.evaluate( async () => {
		window.wp.data.dispatch( 'core/editor' ).editPost( { meta: { hgp_preisart: 'anfrage', hgp_preis_cent: 0, hgp_preis_einheit: '' } } );
		await window.wp.data.dispatch( 'core/editor' ).savePost();
	} );
} );

test( 'Neue Blöcke lassen sich einfügen und speichern gültiges Markup', async ( { page } ) => {
	await anmelden( page );
	await page.goto( BASIS + '/wp-admin/post-new.php?post_type=page' );
	await page.waitForFunction( () => window.wp?.blocks?.getBlockType?.( 'hgp/preisuebersicht' ) );
	const markup = await page.evaluate( () => {
		const b = window.wp.blocks;
		return b.serialize( [ 'hgp/preisuebersicht', 'hgp/kontaktdaten', 'hgp/einsatzgebiet', 'hgp/angebot-details' ].map( ( n ) => b.createBlock( n ) ) );
	} );
	expect( await ungueltigeBloecke( page, markup ) ).toEqual( [] );
} );
