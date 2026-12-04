// Galerie: ohne JavaScript, große Bildansicht (Tastatur, Esc, Hintergrund, Wischen, Fokusrückgabe),
// Filter, Barrierefreiheit, Skript nur bei Bedarf, Layoutverschiebung, Editor.
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { BASIS, anmelden, wpPhp } from './hilfen.js';

async function axePruefen( page, ausschliessen = [] ) {
	let pruefung = new AxeBuilder( { page } ).withTags( [ 'wcag2a', 'wcag2aa', 'wcag21aa', 'wcag22aa' ] );
	for ( const sel of ausschliessen ) {
		pruefung = pruefung.exclude( sel );
	}
	const axe = await pruefung.analyze();
	expect( axe.violations.map( ( v ) => `${ v.id }: ${ v.nodes.map( ( n ) => n.target.join( ' ' ) ).slice( 0, 3 ).join( ', ' ) }` ) ).toEqual( [] );
}

test.describe( 'ohne JavaScript', () => {
	test.use( { javaScriptEnabled: false } );
	test( 'alle Bilder sichtbar und als Link zur Originaldatei erreichbar', async ( { page } ) => {
		await page.goto( BASIS + '/galerie/' );
		const links = page.locator( '.hgp-galerie__link' );
		await expect( links ).toHaveCount( 9 );
		await expect( links.first() ).toHaveAttribute( 'href', /\/wp-content\/uploads\/.+\.jpg$/ );
		await expect( page.locator( '.hgp-galerie__filter' ) ).toBeHidden();
		await expect( page.locator( '.hgp-galerie__eintrag:visible' ) ).toHaveCount( 9 );
	} );
} );

for ( const viewport of [ { width: 1440, height: 900 }, { width: 390, height: 844 } ] ) {
	test.describe( `${ viewport.width }px`, () => {
		test.use( { viewport, hasTouch: viewport.width < 600 } );

		test( 'große Bildansicht: Tastatur, Escape, Fokusrückgabe', async ( { page } ) => {
			await page.goto( BASIS + '/galerie/' );
			const erster = page.locator( '.hgp-galerie__link' ).first();
			await erster.focus();
			await page.keyboard.press( 'Enter' );
			const dialog = page.locator( '.hgp-lightbox' );
			await expect( dialog ).toBeVisible();
			await expect( dialog.locator( '[data-hgp-zaehler]' ) ).toHaveText( 'Bild 1 von 9' );
			await expect( dialog.locator( '.hgp-lightbox__schliessen' ) ).toBeFocused();
			await expect( dialog.locator( '[data-hgp-bild]' ) ).toHaveAttribute( 'alt', /Labrador/ );

			// Schaltflächen mindestens 44 × 44 px (WCAG 2.5.8 übertroffen).
			for ( const knopf of await dialog.locator( 'button' ).all() ) {
				const box = await knopf.boundingBox();
				expect( box.width ).toBeGreaterThanOrEqual( 44 );
				expect( box.height ).toBeGreaterThanOrEqual( 44 );
			}

			await page.keyboard.press( 'ArrowRight' );
			await expect( dialog.locator( '[data-hgp-zaehler]' ) ).toHaveText( 'Bild 2 von 9' );
			await page.keyboard.press( 'End' );
			await expect( dialog.locator( '[data-hgp-zaehler]' ) ).toHaveText( 'Bild 9 von 9' );
			await page.keyboard.press( 'ArrowRight' );
			await expect( dialog.locator( '[data-hgp-zaehler]' ) ).toHaveText( 'Bild 1 von 9' );
			await page.keyboard.press( 'Home' );
			await expect( dialog.locator( '[data-hgp-zaehler]' ) ).toHaveText( 'Bild 1 von 9' );
			await axePruefen( page );

			await page.keyboard.press( 'Escape' );
			await expect( dialog ).toBeHidden();
			await expect( erster ).toBeFocused();
		} );

		test( 'Schaltflächen, Hintergrund-Klick und Wischen', async ( { page } ) => {
			await page.goto( BASIS + '/galerie/' );
			await page.locator( '.hgp-galerie__link' ).nth( 2 ).click();
			const dialog = page.locator( '.hgp-lightbox' );
			const zaehler = dialog.locator( '[data-hgp-zaehler]' );
			await expect( zaehler ).toHaveText( 'Bild 3 von 9' );
			await dialog.locator( '.hgp-lightbox__weiter' ).click();
			await expect( zaehler ).toHaveText( 'Bild 4 von 9' );
			await dialog.locator( '.hgp-lightbox__zurueck' ).click();
			await expect( zaehler ).toHaveText( 'Bild 3 von 9' );

			// Wischen nach links → nächstes Bild.
			const figur = dialog.locator( '.hgp-lightbox__figur' );
			const box = await figur.boundingBox();
			const y = box.y + box.height / 2;
			await figur.dispatchEvent( 'pointerdown', { clientX: box.x + box.width * 0.8, clientY: y, pointerType: 'touch' } );
			await figur.dispatchEvent( 'pointerup', { clientX: box.x + box.width * 0.2, clientY: y, pointerType: 'touch' } );
			await expect( zaehler ).toHaveText( 'Bild 4 von 9' );

			// Klick auf den Hintergrund schließt.
			await page.mouse.click( 5, viewport.height / 2 );
			await expect( dialog ).toBeHidden();
			await expect( page.locator( '.hgp-galerie__link' ).nth( 2 ) ).toBeFocused();
		} );

		test( 'Filter: Auswahl, Ansage und Navigation nur durch sichtbare Bilder', async ( { page } ) => {
			await page.goto( BASIS + '/galerie/' );
			const knopf = page.locator( '.hgp-galerie__filterknopf', { hasText: 'Porträts' } );
			await knopf.click();
			await expect( knopf ).toHaveAttribute( 'aria-pressed', 'true' );
			await expect( page.locator( '.hgp-galerie__filterknopf', { hasText: 'Alle' } ) ).toHaveAttribute( 'aria-pressed', 'false' );
			const sichtbar = await page.locator( '.hgp-galerie__eintrag:visible' ).count();
			expect( sichtbar ).toBeLessThan( 9 );
			await expect( page.locator( '[data-hgp-status]' ) ).toHaveText( `${ sichtbar } Bilder angezeigt` );
			await page.locator( '.hgp-galerie__eintrag:visible a' ).first().click();
			await expect( page.locator( '[data-hgp-zaehler]' ) ).toHaveText( `Bild 1 von ${ sichtbar }` );
			await page.keyboard.press( 'Escape' );
			await page.locator( '.hgp-galerie__filterknopf', { hasText: 'Alle' } ).click();
			await expect( page.locator( '.hgp-galerie__eintrag:visible' ) ).toHaveCount( 9 );
			await axePruefen( page );
		} );
	} );
}

test( 'Galerieskript nur auf Seiten mit Galerie; keine Layoutverschiebung', async ( { page } ) => {
	for ( const pfad of [ '/kontakt/', '/impressum/', '/ueber-mich/' ] ) {
		await page.goto( BASIS + pfad );
		expect( await page.locator( 'script[src*="blocks/galerie/view"]' ).count(), pfad ).toBe( 0 );
	}
	await page.goto( BASIS + '/galerie/' );
	expect( await page.locator( 'script[src*="blocks/galerie/view"]' ).count() ).toBe( 1 );
	expect( await page.locator( 'script[src*="jquery"]' ).count() ).toBe( 0 );

	const cls = await page.evaluate( () => new Promise( ( fertig ) => {
		let summe = 0;
		new PerformanceObserver( ( liste ) => {
			for ( const e of liste.getEntries() ) {
				if ( ! e.hadRecentInput ) {
					summe += e.value;
				}
			}
		} ).observe( { type: 'layout-shift', buffered: true } );
		window.scrollTo( 0, document.body.scrollHeight );
		setTimeout( () => fertig( summe ), 1500 );
	} ) );
	expect( cls ).toBeLessThan( 0.05 );
} );

test( 'Editor: Bilderliste, Reihenfolge und Bearbeiten-Dialog', async ( { page } ) => {
	const id = wpPhp( "echo Hundegesundheit\\Praxis\\Demo_Import::finden( 'galerie-demo' );" );
	await anmelden( page );
	await page.goto( `${ BASIS }/wp-admin/post.php?post=${ id }&action=edit` );
	const panel = page.locator( '.hgp-galerie-bilder' );
	await expect( panel ).toBeVisible( { timeout: 30000 } );
	const kopf = panel.getByRole( 'button', { name: 'Bilder der Galerie' } );
	if ( 'true' !== ( await kopf.getAttribute( 'aria-expanded' ) ) ) {
		await kopf.click();
	}
	await expect( panel.locator( 'li' ) ).toHaveCount( 9 );
	// Die Arbeitsfläche zeigt die Galerie als Vorschau.
	await expect( page.frameLocator( 'iframe[name="editor-canvas"]' ).locator( '.hgp-galerie__link' ) ).toHaveCount( 9, { timeout: 15000 } );
	await expect( panel.getByRole( 'button', { name: /nach oben/ } ).first() ).toBeDisabled();
	await panel.getByRole( 'button', { name: 'Bearbeiten' } ).first().click();
	const modal = page.getByRole( 'dialog', { name: 'Bild bearbeiten' } );
	await expect( modal ).toBeVisible();
	await expect( modal.getByText( 'Fokuspunkt' ) ).toBeVisible();
	await expect( modal.getByRole( 'checkbox', { name: 'Porträts' } ) ).toBeChecked();
	await modal.getByRole( 'button', { name: 'Abbrechen' } ).click();
	await expect( modal ).toBeHidden();
} );
