// Textkarte im Einstieg: Varianten über „Design & Farben“, Darstellung, Konfliktschutz, Barrierefreiheit.
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { BASIS, anmelden } from './hilfen.js';

// Global-Styles-Eintrag per REST ändern – so wie der Website-Editor speichert.
async function globaleStileAendern( page, aendern ) {
	return page.evaluate( async ( { basis, code } ) => {
		const nonce = await ( await fetch( basis + '/wp-admin/admin-ajax.php?action=rest-nonce' ) ).text();
		const kopf = { 'X-WP-Nonce': nonce, 'Content-Type': 'application/json' };
		const themen = await ( await fetch( basis + '/wp-json/wp/v2/themes?status=active', { headers: kopf } ) ).json();
		const id = themen[ 0 ]._links[ 'wp:user-global-styles' ][ 0 ].href.split( '/' ).pop();
		const daten = await ( await fetch( `${ basis }/wp-json/wp/v2/global-styles/${ id }?context=edit`, { headers: kopf } ) ).json();
		const settings = daten.settings ?? {};
		settings.custom = settings.custom ?? {};
		new Function( 'settings', code )( settings );
		const antwort = await fetch( `${ basis }/wp-json/wp/v2/global-styles/${ id }`, { method: 'POST', headers: kopf, body: JSON.stringify( { settings, styles: daten.styles ?? {} } ) } );
		return antwort.ok;
	}, { basis: BASIS, code: aendern } );
}

test.describe.configure( { mode: 'serial' } );

async function varianteSetzen( page, variante, farbe ) {
	await page.goto( BASIS + '/wp-admin/themes.php?page=hgt-design' );
	await page.check( `input[name="variante"][value="${ variante }"]` );
	if ( farbe ) {
		await page.fill( '#hgt-textkarte-farbe', farbe );
	}
	await page.click( '#submit' );
	await expect( page.locator( '.notice-success' ) ).toContainText( 'gespeichert' );
}

async function heroMessen( page ) {
	return page.evaluate( () => {
		const karte = document.querySelector( '.hgt-hero__text' );
		const bild = document.querySelector( '.hgt-hero__bild' );
		const vorher = getComputedStyle( karte, '::before' );
		const k = karte.getBoundingClientRect();
		const b = bild.getBoundingClientRect();
		const ueberlappt = k.right > b.left + 1 && k.left < b.right - 1 && k.bottom > b.top + 1 && k.top < b.bottom - 1;
		return { deckkraft: vorher.opacity, hintergrund: vorher.backgroundColor, ueberlappt };
	} );
}

test( 'Varianten werden gespeichert und wirken im Frontend', async ( { page } ) => {
	await anmelden( page );

	await varianteSetzen( page, 'transparent' );
	for ( const viewport of [ { width: 1440, height: 900 }, { width: 390, height: 844 } ] ) {
		await page.setViewportSize( viewport );
		await page.goto( BASIS + '/' );
		const t = await heroMessen( page );
		expect( t.deckkraft ).toBe( '0' );
		expect( t.ueberlappt, `Text liegt bei ${ viewport.width }px über dem Foto` ).toBe( false );
		const axe = await new AxeBuilder( { page } ).withTags( [ 'wcag2a', 'wcag2aa', 'wcag21aa', 'wcag22aa' ] ).analyze();
		expect( axe.violations.map( ( v ) => v.id ) ).toEqual( [] );
	}
	await page.setViewportSize( { width: 1440, height: 900 } );

	await varianteSetzen( page, 'farbig', '#c8dfdb' );
	await page.goto( BASIS + '/' );
	const f = await heroMessen( page );
	expect( f.deckkraft ).toBe( '1' );
	expect( f.hintergrund ).toBe( 'rgb(200, 223, 219)' );
	expect( f.ueberlappt ).toBe( true );
	expect( ( await new AxeBuilder( { page } ).withTags( [ 'wcag2aa', 'wcag22aa' ] ).analyze() ).violations.map( ( v ) => v.id ) ).toEqual( [] );

	await varianteSetzen( page, 'weiss' );
	await page.goto( BASIS + '/' );
	const w = await heroMessen( page );
	expect( w.hintergrund ).toBe( 'rgb(255, 255, 255)' );
} );

test( 'Konfliktschutz: Änderung im Website-Editor wird nicht überschrieben', async ( { page } ) => {
	await anmelden( page );
	await page.goto( BASIS + '/wp-admin/themes.php?page=hgt-design' );

	// Währenddessen speichert der Website-Editor (gleiche REST-Route) eine Änderung.
	expect( await globaleStileAendern( page, "settings.custom.hgtTestmarke = 'website-editor';" ) ).toBe( true );
	await page.check( 'input[name="variante"][value="transparent"]' );
	await page.click( '#submit' );
	await expect( page.locator( '.notice-warning', { hasText: 'Nicht gespeichert' } ) ).toBeVisible();
	await expect( page.locator( '.notice-warning table' ).first() ).toContainText( 'Transparent' );

	// Die Website-Editor-Änderung ist erhalten, die Variante unverändert.
	await page.goto( BASIS + '/' );
	const css = await page.content();
	expect( css ).toContain( '--wp--custom--hgt-testmarke: website-editor' );
	expect( ( await heroMessen( page ) ).deckkraft ).toBe( '1' );

	// Erneut speichern übernimmt die Eingabe bewusst.
	await page.goto( BASIS + '/wp-admin/themes.php?page=hgt-design&hgt_meldung=konflikt' );
	await page.check( 'input[name="variante"][value="weiss"]' );
	await page.click( '#submit' );
	await expect( page.locator( '.notice-success' ) ).toBeVisible();

	// Aufräumen: Testmarke wieder entfernen.
	expect( await globaleStileAendern( page, 'delete settings.custom.hgtTestmarke;' ) ).toBe( true );
} );
