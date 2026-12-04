// Block „Angebote“: Bilder je Block wählbar (wie im Design / anzeigen / ausblenden), auch im gesperrten
// Startseiten-Abschnitt über die Werkzeugleiste; Wirkung auf der Website in Klar und Klar Schlicht.
import { test, expect } from '@playwright/test';
import { BASIS, anmelden, wp, wpPhp } from './hilfen.js';

test.describe.configure( { mode: 'serial' } );

function designSetzen( slug ) {
	const antwort = wpPhp( `
		$r = apply_filters( 'hgt_design_anwenden', null, '${ slug }', \\Hundegesundheit\\Theme\\Globale_Stile::kennung() );
		echo is_wp_error( $r ) ? $r->get_error_message() : 'ok';
	` );
	expect( antwort ).toBe( 'ok' );
}

const sichtbareBilder = ( page ) => page.evaluate( () => [ ...document.querySelectorAll( '.hgp-angebote .hgp-angebot-karte__bild' ) ].filter( ( e ) => 'none' !== getComputedStyle( e ).display && e.getBoundingClientRect().height > 0 ).length );

test( 'Bilder auf den Karten: Wahl in der Werkzeugleiste der Startseite wirkt je Design', async ( { page } ) => {
	const id = wp( 'option get page_on_front' ).trim();
	const vorher = wpPhp( `echo get_post( ${ id } )->post_content;` );
	try {
		designSetzen( 'klar-schlicht' );
		await page.goto( BASIS + '/' );
		expect( await sichtbareBilder( page ) ).toBe( 0 );

		await anmelden( page );
		await page.goto( BASIS + `/wp-admin/post.php?post=${ id }&action=edit` );
		const rahmen = page.frameLocator( 'iframe[name="editor-canvas"]' );
		const block = rahmen.locator( '.wp-block-hgp-angebote' ).first();
		await block.waitFor();
		if ( await page.getByRole( 'dialog' ).count() ) {
			await page.keyboard.press( 'Escape' );
		}
		// Ein Klick auf eine Karte wählt den Block aus und öffnet nicht die Angebotsseite im Editor.
		await block.click( { position: { x: 60, y: 60 } } );
		await expect( page.getByText( 'Im Editor ist ein unerwarteter Fehler aufgetreten.' ) ).toHaveCount( 0 );
		const menue = page.getByRole( 'button', { name: 'Bilder auf den Karten' } );
		await menue.click();
		await expect( page.getByRole( 'menuitemradio', { name: 'Wie im Design vorgesehen' } ) ).toHaveAttribute( 'aria-checked', 'true' );
		await page.getByRole( 'menuitemradio', { name: 'Bilder anzeigen' } ).click();
		// Vorschau im Editor folgt der Wahl.
		await expect( block.locator( '.hgp-angebote--mit-bildern .hgp-angebot-karte__bild' ).first() ).toBeVisible();
		await page.getByRole( 'button', { name: 'Speichern', exact: true } ).click();
		await expect( page.getByRole( 'button', { name: 'Speichern', exact: true } ) ).toBeDisabled();

		await page.goto( BASIS + '/' );
		expect( await sichtbareBilder( page ) ).toBeGreaterThan( 0 );

		// Ausblenden wirkt auch in Designs, die sonst Bilder zeigen.
		designSetzen( 'klar' );
		wpPhp( `$p = get_post( ${ id } ); wp_update_post( array( 'ID' => ${ id }, 'post_content' => str_replace( '"bilder":"anzeigen"', '"bilder":"ausblenden"', $p->post_content ) ) );` );
		await page.goto( BASIS + '/' );
		expect( await sichtbareBilder( page ) ).toBe( 0 );
		await expect( page.locator( '.hgp-angebot-karte' ).first() ).toBeVisible();
	} finally {
		wpPhp( `wp_update_post( array( 'ID' => ${ id }, 'post_content' => base64_decode( '${ Buffer.from( vorher ).toString( 'base64' ) }' ) ) );` );
		designSetzen( 'klar' );
	}
} );
