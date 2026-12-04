// Block „Angebote“: Bilder je Block wählbar (anzeigen / ausblenden), in allen Designs gleich; die Wahl ist auch im
// gesperrten Startseiten-Abschnitt über die Werkzeugleiste erreichbar.
import { test, expect } from '@playwright/test';
import { BASIS, anmelden, wp, wpPhp } from './hilfen.js';

test.describe.configure( { mode: 'serial' } );

const DESIGNS = [ 'klar', 'klar-panorama', 'klar-schlicht', 'hell', 'warm' ];

function designSetzen( slug ) {
	const antwort = wpPhp( `
		$r = apply_filters( 'hgt_design_anwenden', null, '${ slug }', \\Hundegesundheit\\Theme\\Globale_Stile::kennung() );
		echo is_wp_error( $r ) ? $r->get_error_message() : 'ok';
	` );
	expect( antwort ).toBe( 'ok' );
}

const sichtbareBilder = ( page ) => page.evaluate( () => [ ...document.querySelectorAll( '.hgp-angebote .hgp-angebot-karte__bild' ) ].filter( ( e ) => 'none' !== getComputedStyle( e ).display && e.getBoundingClientRect().height > 0 ).length );

test( 'Bilder auf den Karten: in allen Designs gleich; Wahl in der Werkzeugleiste der Startseite', async ( { page } ) => {
	const id = wp( 'option get page_on_front' ).trim();
	const vorher = wpPhp( `echo get_post( ${ id } )->post_content;` );
	try {
		// Voreinstellung: jedes Design zeigt die Bilder. Klar Schlicht und Warm setzen das Bild mit Abstand und runden
		// Ecken in die Karte, die übrigen Designs bündig.
		for ( const design of DESIGNS ) {
			designSetzen( design );
			await page.goto( BASIS + '/' );
			expect( await sichtbareBilder( page ), design ).toBeGreaterThan( 0 );
			const form = await page.locator( '.hgp-angebot-karte__bild' ).first().evaluate( ( e ) => {
				const s = getComputedStyle( e );
				return { oben: parseFloat( s.marginTop ), links: parseFloat( s.marginLeft ), ecke: parseFloat( s.borderBottomLeftRadius ) };
			} );
			if ( 'klar-schlicht' === design || 'warm' === design ) {
				expect( form.oben, design ).toBeGreaterThan( 8 );
				expect( form.links, design ).toBe( form.oben );
				expect( form.ecke, design ).toBe( 'warm' === design ? 20 : 8 );
			} else {
				expect( form.oben, design ).toBe( 0 );
			}
		}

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
		await page.getByRole( 'button', { name: 'Bilder auf den Karten' } ).click();
		await expect( page.getByRole( 'menuitemradio' ) ).toHaveText( [ 'Bilder anzeigen', 'Bilder ausblenden' ] );
		await expect( page.getByRole( 'menuitemradio', { name: 'Bilder anzeigen' } ) ).toHaveAttribute( 'aria-checked', 'true' );
		await page.getByRole( 'menuitemradio', { name: 'Bilder ausblenden' } ).click();
		// Vorschau im Editor folgt der Wahl.
		await expect( block.locator( '.hgp-angebot-karte' ).first() ).toBeVisible();
		await expect( block.locator( '.hgp-angebot-karte__bild' ) ).toHaveCount( 0 );
		await page.getByRole( 'button', { name: 'Speichern', exact: true } ).click();
		await expect( page.getByRole( 'button', { name: 'Speichern', exact: true } ) ).toBeDisabled();

		// Ausgeblendet bleibt ausgeblendet – in jedem Design.
		for ( const design of DESIGNS ) {
			designSetzen( design );
			await page.goto( BASIS + '/' );
			expect( await sichtbareBilder( page ), design ).toBe( 0 );
			await expect( page.locator( '.hgp-angebot-karte' ).first() ).toBeVisible();
		}
	} finally {
		wpPhp( `wp_update_post( array( 'ID' => ${ id }, 'post_content' => base64_decode( '${ Buffer.from( vorher ).toString( 'base64' ) }' ) ) );` );
		designSetzen( 'klar' );
	}
} );
