// Startseite: Barrierefreiheit (axe), Tab-Reihenfolge und sichtbarer Fokus.
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { BASIS } from './hilfen.js';

const ansichten = [
	{ name: 'Desktop', viewport: { width: 1440, height: 900 } },
	{ name: 'Mobil', viewport: { width: 390, height: 844 } },
];

for ( const ansicht of ansichten ) {
	test.describe( ansicht.name, () => {
		test.use( { viewport: ansicht.viewport } );

		test( 'axe ohne Befunde (WCAG 2.2 A/AA)', async ( { page } ) => {
			await page.goto( BASIS + '/' );
			const ergebnis = await new AxeBuilder( { page } )
				.withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] )
				.analyze();
			const befunde = ergebnis.violations.map( ( v ) => `${ v.id } (${ v.impact }): ${ v.nodes.map( ( n ) => n.target.join( ' ' ) ).slice( 0, 4 ).join( ', ' ) }` );
			expect( befunde ).toEqual( [] );
		} );

		test( 'Tab-Reihenfolge folgt der Lesereihenfolge, Fokus ist nie verdeckt', async ( { page } ) => {
			await page.goto( BASIS + '/' );
			const schritte = [];
			for ( let i = 0; i < 40; i++ ) {
				await page.keyboard.press( 'Tab' );
				const info = await page.evaluate( () => {
					const el = document.activeElement;
					if ( ! el || el === document.body ) {
						return null;
					}
					const r = el.getBoundingClientRect();
					const x = r.left + r.width / 2;
					const y = r.top + r.height / 2;
					const oben = document.elementFromPoint( x, y );
					const sichtbar = r.width > 0 && r.height > 0 && !! oben && ( el === oben || el.contains( oben ) || oben.contains( el ) );
					const abschnitt = el.closest( '.hgt-hero, .hgt-ueber, .hgt-cta, main, header, footer' );
					return {
						text: ( el.innerText || el.getAttribute( 'aria-label' ) || el.tagName ).trim().slice( 0, 40 ),
						top: r.top + window.scrollY,
						left: r.left,
						sichtbar,
						bereich: abschnitt ? abschnitt.className.split( ' ' ).find( ( k ) => k.startsWith( 'hgt-' ) ) ?? abschnitt.tagName : '',
						// Angebotskarten zeigen den Fokusrahmen an der ganzen Karte.
						fokusRing: [ el, el.closest( '.hgp-angebot-karte' ) ].some( ( k ) => k && getComputedStyle( k ).outlineStyle !== 'none' ),
					};
				} );
				if ( ! info ) {
					break;
				}
				schritte.push( info );
			}
			expect( schritte.length ).toBeGreaterThan( 5 );
			for ( const s of schritte ) {
				expect.soft( s.sichtbar, `Fokus verdeckt: ${ s.text }` ).toBe( true );
				expect.soft( s.fokusRing, `Kein Fokusrahmen: ${ s.text }` ).toBe( true );
			}
			// Im Hero: Elemente erscheinen in Tab-Reihenfolge von oben nach unten bzw. links nach rechts.
			const hero = schritte.filter( ( s ) => s.bereich === 'hgt-hero' );
			expect( hero.map( ( s ) => s.text ) ).toEqual( [ 'Angebote entdecken', 'Kontakt aufnehmen' ] );
			for ( let i = 1; i < hero.length; i++ ) {
				const davor = hero[ i - 1 ];
				const jetzt = hero[ i ];
				const gleicheZeile = Math.abs( jetzt.top - davor.top ) < 8;
				expect( gleicheZeile ? jetzt.left > davor.left : jetzt.top > davor.top ).toBe( true );
			}
		} );
	} );
}
