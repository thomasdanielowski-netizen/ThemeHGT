// Mobile Navigation (Kern-Navigation mit Overlay): Tastatur, Escape, Fokusrückgabe.
import { test, expect } from '@playwright/test';
import { BASIS } from './hilfen.js';

test.use( { viewport: { width: 390, height: 844 } } );

test( 'Menü öffnet und schließt per Tastatur, Fokus kehrt zurück', async ( { page } ) => {
	await page.goto( BASIS + '/' );
	const oeffnen = page.locator( '.hgt-nav-haupt .wp-block-navigation__responsive-container-open' );
	await expect( oeffnen ).toBeVisible();
	await expect( oeffnen ).toHaveAccessibleName( /.+/ );
	await oeffnen.focus();
	await page.keyboard.press( 'Enter' );
	const dialog = page.locator( '.hgt-nav-haupt .wp-block-navigation__responsive-container.is-menu-open' );
	await expect( dialog ).toBeVisible();
	await expect( dialog.getByRole( 'link', { name: 'Über mich' } ) ).toBeVisible();
	// Fokus liegt im geöffneten Menü.
	await expect.poll( () => page.evaluate( () => !! document.activeElement?.closest( '.is-menu-open' ) ) ).toBe( true );
	await page.keyboard.press( 'Escape' );
	await expect( dialog ).toHaveCount( 0 );
	await expect( oeffnen ).toBeFocused();
} );
