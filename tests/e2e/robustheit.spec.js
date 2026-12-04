// Robustheit je Design: Umbruch bei 320 px (entspricht 400 % Zoom bei 1280 px), lange Titel, fehlende Bilder.
import { test, expect } from '@playwright/test';
import { BASIS, wpPhp } from './hilfen.js';

const SEITEN = [ '/', '/angebote/', '/angebote/gesundheitstraining/', '/kurse/', '/kurse/fit-im-alltag-bewegungskurs/', '/ueber-mich/', '/galerie/', '/kontakt/', '/impressum/', '/gibt-es-nicht/' ];
const LANG = 'Hundegesundheitsernährungsberatungsgespräch für besonders bewegungsfreudige Seniorenhunde mit Gelenkbeschwerden';

function design( slug ) {
	expect( wpPhp( `$r = apply_filters( 'hgt_design_anwenden', null, '${ slug }', \\Hundegesundheit\\Theme\\Globale_Stile::kennung() ); echo is_wp_error( $r ) ? $r->get_error_message() : 'ok';` ) ).toBe( 'ok' );
}

test.describe.configure( { mode: 'serial' } );

let angebot = 0;
test.beforeAll( () => {
	// Angebot mit sehr langem Titel und ohne Bild.
	angebot = Number( wpPhp( `echo wp_insert_post( array( 'post_type' => 'hgp_angebot', 'post_status' => 'publish', 'post_title' => '${ LANG }', 'post_name' => 'robustheit-test', 'menu_order' => -1 ) );` ) );
} );

test.afterAll( () => {
	wpPhp( `wp_delete_post( ${ angebot }, true );` );
	design( 'klar' );
} );

for ( const slug of [ 'klar', 'klar-panorama', 'klar-schlicht', 'hell', 'warm' ] ) {
	test( `${ slug }: kein waagerechtes Scrollen bei 320 px, lange Titel und fehlende Bilder sauber`, async ( { page } ) => {
		design( slug );
		await page.setViewportSize( { width: 320, height: 640 } );
		for ( const pfad of [ ...SEITEN, '/angebote/robustheit-test/' ] ) {
			await page.goto( BASIS + pfad );
			const breite = await page.evaluate( () => document.documentElement.scrollWidth );
			expect( breite, `${ slug } ${ pfad }` ).toBeLessThanOrEqual( 320 );
			// Kein Bild ohne Quelle, kein sichtbar abgeschnittener Text in Überschriften.
			// (Der Bildplatz der großen Bildansicht im geschlossenen Dialog wird erst beim Öffnen gefüllt.)
			const leer = await page.evaluate( () => [ ...document.querySelectorAll( 'img' ) ].filter( ( i ) => ! i.getAttribute( 'src' ) && ! i.closest( 'dialog:not([open])' ) ).length );
			expect( leer, `${ slug } ${ pfad }: leeres Bild` ).toBe( 0 );
			const ueberlauf = await page.evaluate( () => [ ...document.querySelectorAll( 'h1, h2, h3' ) ].filter( ( h ) => h.scrollWidth > h.clientWidth + 1 ).map( ( h ) => h.textContent.trim().slice( 0, 40 ) ) );
			expect( ueberlauf, `${ slug } ${ pfad }` ).toEqual( [] );
		}
	} );
}
