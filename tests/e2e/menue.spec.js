// Design → Menü: Seiten auswählen, ordnen, umbenennen – Wirkung auf der Website; Tastatur und axe.
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { BASIS, anmelden, wpPhp } from './hilfen.js';

const menueInhalt = () => wpPhp( 'echo Hundegesundheit\\Theme\\Menue::beitrag( "hauptmenue" )->post_content;' );

test( 'Menü: Eintrag einblenden, umordnen, umbenennen, ausblenden – Kopfbereich folgt', async ( { page } ) => {
	const vorher = menueInhalt();
	try {
		await anmelden( page );
		await page.goto( BASIS + '/wp-admin/themes.php?page=hgt-menue' );
		await expect( page.getByRole( 'heading', { level: 1, name: 'Menü' } ) ).toBeVisible();
		const tabelle = page.locator( '.hgt-menue-tabelle' );
		const zeile = ( name ) => tabelle.locator( '[data-hgt-eintrag]' ).filter( { has: page.locator( `input[data-hgt-bezeichnung][value="${ name }"]` ) } );

		// Positionsfelder nur ohne JavaScript.
		await expect( tabelle.locator( '[data-hgt-position]' ).first() ).toBeHidden();

		// „Impressum“ einblenden: wandert ans Ende des Menüs.
		await zeile( 'Impressum' ).getByRole( 'checkbox' ).check();
		// „Kontakt“ per Tastatur ganz nach oben.
		const hoch = zeile( 'Kontakt' ).getByRole( 'button', { name: /Nach oben/ } );
		await hoch.focus();
		for ( let i = 0; i < 5; i++ ) {
			await page.keyboard.press( 'Enter' );
		}
		await expect( page.locator( '#a11y-speak-polite' ) ).toContainText( '„Kontakt“ steht jetzt an Position 1' );
		// „Galerie“ umbenennen, „Über mich“ ausblenden.
		await zeile( 'Galerie' ).locator( 'input[data-hgt-bezeichnung]' ).fill( 'Bilder' );
		await zeile( 'Über mich' ).getByRole( 'checkbox' ).uncheck();

		const axe = await new AxeBuilder( { page } ).include( '.wrap' ).analyze();
		expect( axe.violations.map( ( v ) => v.id ) ).toEqual( [] );

		await page.getByRole( 'button', { name: 'Menü speichern' } ).click();
		await expect( page.locator( '.notice-success' ) ).toContainText( 'Das Menü wurde gespeichert.' );

		await page.goto( BASIS + '/' );
		const links = await page.locator( '.hgt-nav-haupt .wp-block-navigation-item__content' ).allTextContents();
		const namen = links.map( ( t ) => t.trim() );
		expect( namen[ 0 ] ).toBe( 'Kontakt' );
		expect( namen ).toContain( 'Bilder' );
		expect( namen ).not.toContain( 'Galerie' );
		expect( namen ).not.toContain( 'Über mich' );
		expect( namen[ namen.length - 1 ] ).toBe( 'Impressum' );
	} finally {
		wpPhp( `wp_update_post( array( 'ID' => Hundegesundheit\\Theme\\Menue::beitrag( 'hauptmenue' )->ID, 'post_content' => base64_decode( '${ Buffer.from( vorher ).toString( 'base64' ) }' ) ) );` );
	}
} );

test( 'Menü: ohne JavaScript über Positionsfelder; Konflikt bei paralleler Änderung', async ( { browser } ) => {
	const vorher = menueInhalt();
	const kontext = await browser.newContext( { javaScriptEnabled: false } );
	const page = await kontext.newPage();
	try {
		await anmelden( page );
		await page.goto( BASIS + '/wp-admin/themes.php?page=hgt-menue' );
		const position = page.locator( '[data-hgt-eintrag]' ).filter( { has: page.locator( 'input[data-hgt-bezeichnung][value="Galerie"]' ) } ).getByLabel( 'Position' );
		await expect( position ).toBeVisible();
		await position.fill( '0' );
		await page.getByRole( 'button', { name: 'Menü speichern' } ).click();
		await expect( page.locator( '.notice-success' ) ).toBeVisible();
		await expect( page.locator( 'input[data-hgt-bezeichnung]' ).first() ).toHaveValue( 'Galerie' );

		// Änderung an anderer Stelle, dann speichern: nicht übernommen.
		wpPhp( `$b = Hundegesundheit\\Theme\\Menue::beitrag( 'hauptmenue' ); wp_update_post( array( 'ID' => $b->ID, 'post_content' => $b->post_content . '<!-- wp:navigation-link {"label":"Neu","url":"/neu/","kind":"custom"} /-->' ) );` );
		await page.locator( '[data-hgt-eintrag] input[type="checkbox"]' ).first().uncheck();
		await page.getByRole( 'button', { name: 'Menü speichern' } ).click();
		await expect( page.locator( '.notice-warning', { hasText: 'Nicht gespeichert' } ) ).toBeVisible();
		await expect( page.locator( 'input[data-hgt-bezeichnung]' ).first() ).toHaveValue( 'Galerie' );
	} finally {
		await kontext.close();
		wpPhp( `wp_update_post( array( 'ID' => Hundegesundheit\\Theme\\Menue::beitrag( 'hauptmenue' )->ID, 'post_content' => base64_decode( '${ Buffer.from( vorher ).toString( 'base64' ) }' ) ) );` );
	}
} );

test( 'Untermenü: einrücken, neue Überschrift, auf der Website per Klick öffnen (Desktop und Handy)', async ( { page } ) => {
	const vorher = menueInhalt();
	try {
		await anmelden( page );
		await page.goto( BASIS + '/wp-admin/themes.php?page=hgt-menue' );
		const zeile = ( name ) => page.locator( '[data-hgt-eintrag]' ).filter( { has: page.locator( `input[data-hgt-bezeichnung][value="${ name }"]` ) } );
		// Galerie unter „Über mich“: erst hinter „Über mich“ schieben, dann einrücken.
		const direktDarunter = () => page.locator( '[data-hgt-eintrag] input[data-hgt-bezeichnung]' ).evaluateAll( ( felder ) => {
			const namen = felder.map( ( f ) => f.getAttribute( 'value' ) );
			return namen.indexOf( 'Galerie' ) === namen.indexOf( 'Über mich' ) + 1;
		} );
		while ( ! ( await direktDarunter() ) ) {
			await zeile( 'Galerie' ).getByRole( 'button', { name: /Nach oben/ } ).click();
		}
		await zeile( 'Galerie' ).getByRole( 'button', { name: /Einrücken/ } ).click();
		await expect( page.locator( '#a11y-speak-polite' ) ).toContainText( '„Galerie“ ist jetzt Unterpunkt von „Über mich“' );
		// Neue Überschrift „Praxis“ mit Kontakt darunter.
		const neu = page.locator( '[data-hgt-eintrag]' ).last();
		await neu.locator( 'input[data-hgt-bezeichnung]' ).fill( 'Praxis' );
		await neu.getByRole( 'checkbox' ).check();
		await zeile( 'Kontakt' ).getByRole( 'button', { name: /Nach unten/ } ).click();
		await zeile( 'Kontakt' ).getByRole( 'button', { name: /Einrücken/ } ).click();
		await expect( zeile( 'Kontakt' ) ).toHaveAttribute( 'data-hgt-ebene', '1' );
		await page.getByRole( 'button', { name: 'Menü speichern' } ).click();
		await expect( page.locator( '.notice-success' ) ).toBeVisible();

		// Desktop: Hauptpunkt öffnet per Klick, erste Zeile ist seine eigene Seite.
		await page.setViewportSize( { width: 1280, height: 800 } );
		await page.goto( BASIS + '/' );
		const nav = page.locator( '.hgt-nav-haupt' );
		const umich = nav.getByRole( 'button', { name: 'Über mich' } );
		await expect( umich ).toHaveAttribute( 'aria-expanded', 'false' );
		await umich.hover();
		await expect( nav.getByRole( 'link', { name: 'Galerie' } ) ).toBeHidden();
		await umich.click();
		await expect( umich ).toHaveAttribute( 'aria-expanded', 'true' );
		const liste = nav.locator( '.wp-block-navigation__submenu-container' ).first();
		await expect( liste.getByRole( 'link' ) ).toHaveText( [ 'Über mich', 'Galerie' ] );
		await page.keyboard.press( 'Escape' );
		await expect( umich ).toHaveAttribute( 'aria-expanded', 'false' );
		await nav.getByRole( 'button', { name: 'Praxis' } ).click();
		await expect( nav.getByRole( 'link', { name: 'Kontakt' } ) ).toBeVisible();

		// Handy: Unterpunkte stehen im aufgeklappten Menü.
		await page.setViewportSize( { width: 390, height: 844 } );
		await page.goto( BASIS + '/' );
		await nav.locator( '.wp-block-navigation__responsive-container-open' ).click();
		const offen = nav.locator( '.is-menu-open' );
		await expect( offen.getByRole( 'link', { name: 'Galerie' } ) ).toBeVisible();
		await expect( offen.getByRole( 'link', { name: 'Kontakt' } ) ).toBeVisible();
	} finally {
		wpPhp( `wp_update_post( array( 'ID' => Hundegesundheit\\Theme\\Menue::beitrag( 'hauptmenue' )->ID, 'post_content' => base64_decode( '${ Buffer.from( vorher ).toString( 'base64' ) }' ) ) );` );
	}
} );
