// Alle Seitentypen: Erreichbarkeit, axe (WCAG 2.2 A/AA), keine leeren Links, keine Konsolenfehler.
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { BASIS } from './hilfen.js';

export const SEITEN = [ '/', '/ueber-mich/', '/galerie/', '/kontakt/', '/impressum/', '/datenschutz/', '/angebote/', '/angebote/gesundheitstraining/', '/kurse/', '/kurse/fit-im-alltag-bewegungskurs/', '/category/bewegung/', '/?s=hund', '/?s=gibtesnicht', '/gibtsnicht/' ];

for ( const viewport of [ { width: 1440, height: 900 }, { width: 390, height: 844 } ] ) {
	test.describe( `${ viewport.width }px`, () => {
		test.use( { viewport } );
		for ( const pfad of SEITEN ) {
			test( `${ pfad }`, async ( { page } ) => {
				const fehler = [];
				page.on( 'pageerror', ( e ) => fehler.push( e.message ) );
				// Die Fehlerseite liefert absichtlich 404 – diese Meldung gehört nicht zu den Fehlern.
				page.on( 'console', ( m ) => m.type() === 'error' && ! ( pfad === '/gibtsnicht/' && m.text().includes( '404' ) ) && fehler.push( m.text() ) );
				const antwort = await page.goto( BASIS + pfad );
				expect( antwort.status() ).toBe( pfad === '/gibtsnicht/' ? 404 : 200 );

				const html = await page.content();
				expect( html ).not.toMatch( /href=""|href="(tel|mailto):"/ );
				expect( html ).not.toMatch( /(Fatal error|Warning:|Notice:|Deprecated:)/ );

				const axe = await new AxeBuilder( { page } ).withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] ).analyze();
				expect( axe.violations.map( ( v ) => `${ v.id }: ${ v.nodes.map( ( n ) => n.target.join( ' ' ) ).slice( 0, 3 ).join( ', ' ) }` ) ).toEqual( [] );

				// Keine waagerechte Scrollleiste.
				expect( await page.evaluate( () => document.documentElement.scrollWidth <= window.innerWidth + 1 ) ).toBe( true );
				expect( fehler ).toEqual( [] );
			} );
		}
	} );
}
