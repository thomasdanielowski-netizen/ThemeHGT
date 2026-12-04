// Designs Hell, Klar, Warm: Barrierefreiheit, Lese-/Tab-Reihenfolge, Editor = Frontend, Design-Seite mit Farbgedächtnis.
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { BASIS, anmelden, wpPhp } from './hilfen.js';

const DESIGNS = [ 'klar', 'klar-panorama', 'klar-schlicht', 'hell', 'warm' ];
const SEITEN = [ '/', '/angebote/', '/ueber-mich/', '/kontakt/', '/galerie/' ];

function designSetzen( slug ) {
	const antwort = wpPhp( `
		$r = apply_filters( 'hgt_design_anwenden', null, '${ slug }', \\Hundegesundheit\\Theme\\Globale_Stile::kennung() );
		echo is_wp_error( $r ) ? $r->get_error_message() : 'ok';
	` );
	expect( antwort ).toBe( 'ok' );
}

test.describe.configure( { mode: 'serial' } );

test.afterAll( () => {
	designSetzen( 'klar' );
	wpPhp( "delete_option( 'hgt_farbgedaechtnis' );" );
} );

// Gestaltungsmerkmale, die in Editor und Frontend gleich sein müssen.
function merkmale( dokument ) {
	const s = ( el, pseudo ) => ( el ? dokument.defaultView.getComputedStyle( el, pseudo ) : null );
	const hero = dokument.querySelector( '.hgt-hero' );
	const h1 = hero?.querySelector( 'h1' );
	const knopf = hero?.querySelector( '.wp-block-button:not(.is-style-outline) .wp-block-button__link' );
	const bild = hero?.querySelector( '.hgt-hero__bild' );
	const text = hero?.querySelector( '.hgt-hero__text' );
	const karte = dokument.querySelector( '.hgp-angebot-karte' );
	return {
		heroFlaeche: s( hero ).backgroundColor,
		h1Schrift: s( h1 ).fontFamily,
		h1Farbe: s( h1 ).color,
		h1Gewicht: s( h1 ).fontWeight,
		knopfFarbe: s( knopf ).backgroundColor,
		knopfRadius: s( knopf ).borderTopLeftRadius,
		spalten: s( hero.querySelector( '.hgt-hero__raster' ) ).gridTemplateColumns.split( ' ' ).length,
		bildRadius: s( bild ).borderTopLeftRadius,
		textZeile: s( text ).gridRowStart,
		textDeckkraft: s( text, '::before' ).opacity,
		karteRadius: karte ? s( karte ).borderTopLeftRadius : null,
	};
}

for ( const design of DESIGNS ) {
	test.describe( `Design ${ design }`, () => {
		test.beforeAll( () => designSetzen( design ) );

		test( 'Seiten ohne axe-Befunde (Desktop und Mobil)', async ( { page } ) => {
			for ( const viewport of [ { width: 1440, height: 900 }, { width: 390, height: 844 } ] ) {
				await page.setViewportSize( viewport );
				for ( const pfad of SEITEN ) {
					await page.goto( BASIS + pfad );
					const axe = await new AxeBuilder( { page } ).withTags( [ 'wcag2a', 'wcag2aa', 'wcag21aa', 'wcag22aa' ] ).analyze();
					expect( axe.violations.map( ( v ) => `${ v.id }: ${ v.nodes[ 0 ]?.target }` ), `${ design } ${ pfad } ${ viewport.width }px` ).toEqual( [] );
				}
			}
		} );

		test( 'Einstieg: Tab-Reihenfolge = DOM-Reihenfolge, Fokus nicht verdeckt', async ( { page } ) => {
			for ( const viewport of [ { width: 1440, height: 900 }, { width: 390, height: 844 } ] ) {
				await page.setViewportSize( viewport );
				await page.goto( BASIS + '/' );
				const erwartet = await page.evaluate( () => [ ...document.querySelectorAll( '.hgt-hero a[href], .hgt-hero button' ) ].map( ( e ) => e.textContent.trim() ) );
				expect( erwartet.length ).toBeGreaterThan( 0 );
				const besucht = [];
				for ( let i = 0; i < 40 && besucht.length < erwartet.length; i++ ) {
					await page.keyboard.press( 'Tab' );
					const info = await page.evaluate( () => {
						const el = document.activeElement;
						if ( ! el?.closest( '.hgt-hero' ) ) {
							return null;
						}
						el.scrollIntoView( { block: 'center' } );
						const r = el.getBoundingClientRect();
						const oben = document.elementFromPoint( r.left + r.width / 2, r.top + r.height / 2 );
						const umriss = getComputedStyle( el ).outlineStyle;
						return { text: el.textContent.trim(), sichtbar: !! oben && ( oben === el || el.contains( oben ) ), umriss };
					} );
					if ( info ) {
						expect( info.sichtbar, `${ info.text } ist verdeckt` ).toBe( true );
						expect( info.umriss ).not.toBe( 'none' );
						besucht.push( info.text );
					}
				}
				expect( besucht ).toEqual( erwartet );

				// Optische Reihenfolge: Überschrift vor Text vor Schaltflächen (von oben nach unten bzw. links nach rechts).
				const lage = await page.evaluate( () => {
					const y = ( s ) => document.querySelector( s ).getBoundingClientRect().top;
					return [ y( '.hgt-hero h1' ), y( '.hgt-hero .hgt-einleitung' ), y( '.hgt-hero .wp-block-buttons' ) ];
				} );
				expect( [ ...lage ].sort( ( a, b ) => a - b ) ).toEqual( lage );
			}
		} );

		test( 'Editor entspricht dem Frontend', async ( { page } ) => {
			await page.setViewportSize( { width: 1440, height: 1000 } );
			await page.goto( BASIS + '/' );
			const frontend = await page.evaluate( `(${ merkmale.toString() })(document)` );

			await anmelden( page );
			const id = wpPhp( "echo (int) get_option( 'page_on_front' );" );
			await page.goto( `${ BASIS }/wp-admin/post.php?post=${ id }&action=edit` );
			await page.waitForSelector( 'iframe[name="editor-canvas"]', { timeout: 60000 } );
			await page.evaluate( () => {
				window.wp?.data?.dispatch( 'core/preferences' )?.set( 'core/edit-post', 'welcomeGuide', false );
				window.wp?.data?.dispatch( 'core/preferences' )?.set( 'core', 'welcomeGuide', false );
			} );
			const rahmen = page.frame( { name: 'editor-canvas' } );
			await rahmen.waitForSelector( '.hgt-hero h1' );
			await page.waitForTimeout( 1500 );
			const editor = await rahmen.evaluate( `(${ merkmale.toString() })(document)` );
			expect( editor ).toEqual( frontend );
		} );
	} );
}

test( 'Klar Panorama: Karte überlappt das Foto, transparenter Text nie', async ( { page } ) => {
	designSetzen( 'klar-panorama' );
	const textkarte = ( variante ) => wpPhp( `
		$d = \\Hundegesundheit\\Theme\\Globale_Stile::daten();
		\\Hundegesundheit\\Theme\\Textkarte::eintragen( $d, '${ variante }' );
		$r = \\Hundegesundheit\\Theme\\Globale_Stile::speichern( $d, \\Hundegesundheit\\Theme\\Globale_Stile::kennung() );
		echo is_wp_error( $r ) ? $r->get_error_message() : 'ok';
	` );
	const messen = () => page.evaluate( () => {
		const b = document.querySelector( '.hgt-hero__bild' ).getBoundingClientRect();
		const t = document.querySelector( '.hgt-hero__text' ).getBoundingClientRect();
		return { bildBreite: b.width, fenster: document.documentElement.clientWidth, ueberlappt: t.top < b.bottom - 1 && t.bottom > b.top + 1 };
	} );
	try {
		for ( const viewport of [ { width: 1440, height: 900 }, { width: 390, height: 844 } ] ) {
			await page.setViewportSize( viewport );
			await page.goto( BASIS + '/' );
			const w = await messen();
			expect( w.bildBreite, 'Foto über die volle Breite' ).toBeGreaterThanOrEqual( w.fenster - 1 );
			expect( w.ueberlappt, 'weiße Karte überlappt das Foto' ).toBe( true );
		}
		expect( textkarte( 'transparent' ) ).toBe( 'ok' );
		for ( const viewport of [ { width: 1440, height: 900 }, { width: 390, height: 844 } ] ) {
			await page.setViewportSize( viewport );
			await page.goto( BASIS + '/' );
			expect( ( await messen() ).ueberlappt, `Text liegt bei ${ viewport.width }px auf dem Foto` ).toBe( false );
		}
	} finally {
		designSetzen( 'klar' );
	}
} );

test( 'Textkarte „Im Bild“: Text liegt im Foto, Fokus sichtbar, ohne axe-Befunde – in allen Designs', async ( { page } ) => {
	const textkarte = ( variante ) => wpPhp( `
		$d = \\Hundegesundheit\\Theme\\Globale_Stile::daten();
		\\Hundegesundheit\\Theme\\Textkarte::eintragen( $d, '${ variante }' );
		$r = \\Hundegesundheit\\Theme\\Globale_Stile::speichern( $d, \\Hundegesundheit\\Theme\\Globale_Stile::kennung() );
		echo is_wp_error( $r ) ? $r->get_error_message() : 'ok';
	` );
	try {
		for ( const design of DESIGNS ) {
			designSetzen( design );
			expect( textkarte( 'im-bild' ) ).toBe( 'ok' );
			for ( const viewport of [ { width: 1440, height: 900 }, { width: 390, height: 844 } ] ) {
				await page.setViewportSize( viewport );
				await page.goto( BASIS + '/' );
				const lage = await page.evaluate( () => {
					const bild = document.querySelector( '.hgt-hero__bild' );
					if ( 'none' === getComputedStyle( bild ).display ) {
						// Design ohne Foto im Einstieg: Text liegt auf der Fläche, nicht im Foto.
						return { innen: true, h1: getComputedStyle( document.querySelector( '.hgt-hero__text h1' ) ).color };
					}
					const b = bild.getBoundingClientRect();
					const t = document.querySelector( '.hgt-hero__text' ).getBoundingClientRect();
					const h1 = getComputedStyle( document.querySelector( '.hgt-hero__text h1' ) ).color;
					return { innen: t.top >= b.top - 1 && t.bottom <= b.bottom + 1 && t.left >= b.left - 1 && t.right <= b.right + 1, h1 };
				} );
				expect( lage.innen, `${ design } ${ viewport.width }px: Text liegt im Foto` ).toBe( true );
				expect( lage.h1, `${ design }: weiße Überschrift` ).toBe( 'rgb(255, 255, 255)' );

				// Fokus auf der ersten Schaltfläche im Foto: heller Rahmen (Kontrast zum dunklen Feld).
				await page.locator( '.hgt-hero__text .wp-block-button__link' ).first().focus();
				const rahmen = await page.evaluate( () => getComputedStyle( document.activeElement ).outlineColor );
				expect( rahmen, `${ design }: Fokusrahmen` ).toBe( 'rgb(255, 255, 255)' );

				const axe = await new AxeBuilder( { page } ).include( '.hgt-hero' ).withTags( [ 'wcag2a', 'wcag2aa', 'wcag21aa', 'wcag22aa' ] ).analyze();
				expect( axe.violations.map( ( v ) => v.id ), `${ design } ${ viewport.width }px` ).toEqual( [] );
			}
		}
	} finally {
		designSetzen( 'klar' );
	}
} );

test( 'Klar Schlicht: kein Foto, Karte links wie im Beispiel, Angebotskarten mit Bild wie in allen Designs, Kopf ohne Schaltfläche', async ( { page } ) => {
	designSetzen( 'klar-schlicht' );
	try {
		// Maße aus dem Beispielbild (1197 px breit): Karte 75 px vom Rand, 120 px unter dem Kopf, 538 px breit, 30 px Abstand unten.
		await page.setViewportSize( { width: 1197, height: 900 } );
		await page.goto( BASIS + '/' );
		const m = await page.evaluate( () => {
			const h = document.querySelector( '.hgt-hero' ).getBoundingClientRect();
			const k = document.querySelector( '.hgt-hero__text' ).getBoundingClientRect();
			return {
				links: k.left, oben: k.top - h.top, breite: k.width, unten: h.bottom - k.bottom,
				bild: getComputedStyle( document.querySelector( '.hgt-hero__bild' ) ).display,
				aktion: getComputedStyle( document.querySelector( '.hgt-kopfzeile__aktion' ) ).display,
			};
		} );
		expect( Math.abs( m.links - 75 ) ).toBeLessThanOrEqual( 3 );
		expect( Math.abs( m.oben - 120 ) ).toBeLessThanOrEqual( 3 );
		expect( Math.abs( m.breite - 538 ) ).toBeLessThanOrEqual( 6 );
		expect( Math.abs( m.unten - 30 ) ).toBeLessThanOrEqual( 3 );
		expect( m.bild ).toBe( 'none' );
		expect( m.aktion ).toBe( 'none' );

		await page.goto( BASIS + '/angebote/' );
		const bilder = await page.evaluate( () => [ ...document.querySelectorAll( '.hgp-angebot-karte__bild' ) ].filter( ( e ) => 'none' !== getComputedStyle( e ).display ).length );
		// Kartenbilder hängen nicht vom Design ab (nur von der Einstellung im Block).
		expect( bilder ).toBeGreaterThan( 0 );
	} finally {
		designSetzen( 'klar' );
	}
} );

test( 'Klar Schlicht: Fußbereich einzeilig, andere Designs mit Spalten', async ( { page } ) => {
	try {
		designSetzen( 'klar-schlicht' );
		await page.setViewportSize( { width: 1197, height: 900 } );
		await page.goto( BASIS + '/' );
		const f = await page.evaluate( () => {
			const sichtbar = ( s ) => { const e = document.querySelector( s ); return !! e && 'none' !== getComputedStyle( e ).display; };
			const oben = ( s ) => document.querySelector( s ).getBoundingClientRect().top;
			return {
				spalten: sichtbar( '.hgt-fuss-raster' ),
				zeile: sichtbar( '.hgt-fuss-zeile-links' ),
				gleicheZeile: Math.abs( oben( '.hgt-fuss-unten > p' ) - oben( '.hgt-fuss-anmeldung' ) ) < 16,
				anmeldung: document.querySelector( '.hgt-fuss-anmeldung a' ).getAttribute( 'href' ),
				links: [ ...document.querySelectorAll( '.hgt-fuss-zeile-links a' ) ].map( ( a ) => a.textContent.trim() ),
			};
		} );
		expect( f.spalten ).toBe( false );
		expect( f.zeile ).toBe( true );
		expect( f.gleicheZeile, 'Urheberhinweis und Links in einer Zeile' ).toBe( true );
		expect( f.anmeldung ).toContain( 'wp-login.php' );
		expect( f.links ).toEqual( expect.arrayContaining( [ 'Impressum', 'Datenschutz', 'Anmeldung für das Praxisteam' ] ) );
		const axe = await new AxeBuilder( { page } ).include( '.hgt-fussbereich' ).withTags( [ 'wcag2a', 'wcag2aa', 'wcag22aa' ] ).analyze();
		expect( axe.violations.map( ( v ) => v.id ) ).toEqual( [] );

		designSetzen( 'klar' );
		await page.goto( BASIS + '/' );
		const k = await page.evaluate( () => [ getComputedStyle( document.querySelector( '.hgt-fuss-raster' ) ).display, getComputedStyle( document.querySelector( '.hgt-fuss-zeile-links' ) ).display ] );
		expect( k ).toEqual( [ 'grid', 'none' ] );
	} finally {
		designSetzen( 'klar' );
	}
} );

test( 'Design & Farben: Foto als Hintergrund, eigene Kartenfarben und Deckkraft', async ( { page } ) => {
	designSetzen( 'klar-schlicht' );
	try {
		await anmelden( page );
		await page.goto( BASIS + '/wp-admin/themes.php?page=hgt-design' );
		await page.check( 'input[name="hintergrund"][value="foto"]' );
		await page.check( 'input[name="variante"][value="farbig"]' );
		await page.fill( '#hgt-textkarte-farbe', '#ffffff' );
		await page.fill( '#hgt-textkarte-schrift', '#1b2a30' );
		await page.fill( '#hgt-textkarte-deckkraft', '60' );
		await page.click( '#submit' );
		await expect( page.locator( '.notice-success' ) ).toBeVisible();
		await expect( page.locator( 'input[name="hintergrund"][value="foto"]' ) ).toBeChecked();
		await expect( page.locator( '#hgt-textkarte-deckkraft' ) ).toHaveValue( '60' );
		await expect( page.locator( '#hgt-kontraste' ) ).toContainText( 'ungünstigste Fall' );

		for ( const viewport of [ { width: 1440, height: 900 }, { width: 390, height: 844 } ] ) {
			await page.setViewportSize( viewport );
			await page.goto( BASIS + '/' );
			const m = await page.evaluate( () => {
				const h = document.querySelector( '.hgt-hero' ).getBoundingClientRect();
				const b = document.querySelector( '.hgt-hero__bild' ).getBoundingClientRect();
				const t = document.querySelector( '.hgt-hero__text' );
				return {
					deckt: Math.abs( b.top - h.top ) < 1 && Math.abs( b.height - h.height ) < 1 && Math.abs( b.width - h.width ) < 1,
					karte: getComputedStyle( t, '::before' ).backgroundColor,
					schrift: getComputedStyle( t.querySelector( 'h1' ) ).color,
				};
			} );
			expect( m.deckt, `${ viewport.width }px: Foto füllt den Einstieg` ).toBe( true );
			expect( m.karte ).toMatch( /0\.6\)$/ );
			expect( m.schrift ).toBe( 'rgb(27, 42, 48)' );
		}

		// Ganz durchsichtig auf dem Foto: die Prüfung warnt.
		await page.setViewportSize( { width: 1440, height: 900 } );
		await page.goto( BASIS + '/wp-admin/themes.php?page=hgt-design' );
		await page.fill( '#hgt-textkarte-deckkraft', '0' );
		await page.click( '#submit' );
		await expect( page.locator( '#hgt-kontraste' ) ).toContainText( 'zu wenig Kontrast' );
		const axe = await new AxeBuilder( { page } ).include( '.hgt-design-formular' ).withTags( [ 'wcag2a', 'wcag2aa' ] ).analyze();
		expect( axe.violations.map( ( v ) => v.id ) ).toEqual( [] );
	} finally {
		designSetzen( 'klar' );
	}
} );

test( 'Design & Farben: Logo im Einstieg mit Position und Größe, bleibt beim Designwechsel', async ( { page } ) => {
	designSetzen( 'klar-schlicht' );
	// Ausgangslage ohne Logo.
	wpPhp( "$d = Hundegesundheit\\Theme\\Globale_Stile::daten(); Hundegesundheit\\Theme\\Einstieg_Logo::eintragen( $d, false, 0, 0, 0, 0, 0 ); Hundegesundheit\\Theme\\Globale_Stile::speichern( $d, Hundegesundheit\\Theme\\Globale_Stile::kennung() );" );
	const bild = wpPhp( "echo (int) get_posts( array( 'post_type' => 'attachment', 'post_mime_type' => 'image', 'posts_per_page' => 1, 'fields' => 'ids', 'orderby' => 'ID', 'order' => 'ASC' ) )[0];" );
	const logo = () => page.evaluate( () => {
		const nach = getComputedStyle( document.querySelector( '.hgt-hero' ), '::after' );
		return { bild: nach.backgroundImage, groesse: nach.backgroundSize, lage: nach.backgroundPosition, ebene: nach.zIndex, karte: getComputedStyle( document.querySelector( '.hgt-hero__text' ) ).zIndex };
	} );
	try {
		await anmelden( page );
		await page.goto( BASIS + '/wp-admin/themes.php?page=hgt-design' );
		await page.check( 'input[name="logo_an"]' );
		const bildUrl = wpPhp( `echo wp_get_attachment_image_url( ${ bild }, 'full' );` );
		await page.locator( 'input[name="logo_id"]' ).evaluate( ( e, [ id, url ] ) => {
			e.value = id;
			e.dataset.hgtLogoUrl = url;
		}, [ bild, bildUrl ] );
		await page.locator( '#hgt-logo-x' ).fill( '85' );
		await page.locator( '#hgt-logo-y' ).fill( '30' );
		await expect( page.locator( '#hgt-logo-x-wert' ) ).toHaveText( '85 %' );

		// Live-Vorschau: zeigt die Werte vor dem Speichern, ohne Werkzeugleiste.
		const rahmen = page.frameLocator( '.hgt-vorschau__rahmen iframe' );
		await rahmen.locator( '.hgt-hero' ).waitFor();
		await page.locator( '#hgt-logo-y' ).fill( '31' );
		await page.locator( '#hgt-logo-y' ).fill( '30' );
		const vorschau = () => rahmen.locator( '.hgt-hero' ).evaluate( ( e ) => {
			const s = getComputedStyle( e, '::after' );
			return { bild: s.backgroundImage, lage: s.backgroundPosition, leiste: !! document.getElementById( 'wpadminbar' ) };
		} );
		let v = await vorschau();
		expect( v.bild ).toMatch( /^url\(/ );
		expect( v.lage ).toBe( '85% 30%' );
		expect( v.leiste ).toBe( false );
		await page.click( '[data-hgt-ansicht="mobil"]' );
		await expect( page.locator( '[data-hgt-ansicht="mobil"]' ) ).toHaveAttribute( 'aria-pressed', 'true' );
		await expect( page.locator( '.hgt-vorschau__rahmen' ) ).toHaveAttribute( 'data-hgt-ansicht-aktiv', 'mobil' );
		await page.uncheck( 'input[name="logo_an"]' );
		expect( ( await vorschau() ).bild ).toBe( 'none' );
		await page.check( 'input[name="logo_an"]' );
		await page.fill( '#hgt-logo-breite', '300' );
		await page.fill( '#hgt-logo-mobil-breite', '100' );
		await page.locator( '#hgt-logo-mobil-x' ).fill( '50' );
		await page.locator( '#hgt-logo-mobil-y' ).fill( '5' );

		// Vorschau in der Handy-Ansicht nutzt die Handy-Werte; Ansicht „Ihr Bildschirm“ hat die Fensterbreite.
		expect( await rahmen.locator( '.hgt-hero' ).evaluate( ( e ) => getComputedStyle( e, '::after' ).backgroundPosition ) ).toBe( '50% 5%' );
		await page.click( '[data-hgt-ansicht="bildschirm"]' );
		const breite = await page.evaluate( () => [ document.documentElement.clientWidth, parseInt( document.querySelector( '.hgt-vorschau__rahmen iframe' ).style.width, 10 ) ] );
		expect( breite[ 1 ] ).toBe( Math.max( 900, breite[ 0 ] ) );
		expect( await rahmen.locator( '.hgt-hero' ).evaluate( ( e ) => getComputedStyle( e, '::after' ).backgroundPosition ) ).toBe( '85% 30%' );
		await page.click( '#submit' );
		await expect( page.locator( '.notice-success' ) ).toBeVisible();
		await expect( page.locator( 'input[name="logo_an"]' ) ).toBeChecked();

		await page.setViewportSize( { width: 1440, height: 900 } );
		await page.goto( BASIS + '/' );
		let l = await logo();
		expect( l.bild ).toMatch( /^url\(/ );
		expect( l.groesse ).toBe( 'min(100%, 300px) auto' );
		expect( l.lage ).toBe( '85% 30%' );
		expect( Number( l.karte ) ).toBeGreaterThan( Number( l.ebene ) );
		const axe = await new AxeBuilder( { page } ).include( '.hgt-hero' ).withTags( [ 'wcag2a', 'wcag2aa' ] ).analyze();
		expect( axe.violations.map( ( v ) => v.id ) ).toEqual( [] );

		await page.setViewportSize( { width: 390, height: 844 } );
		await page.goto( BASIS + '/' );
		const handy = await logo();
		expect( handy.groesse ).toBe( 'min(100%, 100px) auto' );
		expect( handy.lage ).toBe( '50% 5%' );

		// Designwechsel: Logo bleibt.
		designSetzen( 'warm' );
		await page.setViewportSize( { width: 1440, height: 900 } );
		await page.goto( BASIS + '/' );
		expect( ( await logo() ).bild ).toMatch( /^url\(/ );

		// Ausschalten.
		await page.goto( BASIS + '/wp-admin/themes.php?page=hgt-design' );
		await page.uncheck( 'input[name="logo_an"]' );
		await page.click( '#submit' );
		await page.goto( BASIS + '/' );
		expect( ( await logo() ).bild ).toBe( 'none' );
	} finally {
		designSetzen( 'klar' );
	}
} );

test( 'Logo mittig im Kreis: bei jeder Fensterbreite im Kreismittelpunkt, auch in der Vorschau', async ( { page } ) => {
	designSetzen( 'klar-schlicht' );
	const bild = wpPhp( "echo (int) get_posts( array( 'post_type' => 'attachment', 'post_mime_type' => 'image', 'posts_per_page' => 1, 'fields' => 'ids', 'orderby' => 'ID', 'order' => 'ASC' ) )[0];" );
	// Logo-Box und Kreis (Formeln aus Klar Schlicht: Mitte 62 % / clamp(9rem, 25.2vw, 19rem), Radius clamp(9rem, 18.4vw, 17rem)).
	const messen = ( dokument ) => {
		const h = dokument.querySelector( '.hgt-hero' );
		const breite = h.getBoundingClientRect().width;
		const a = dokument.defaultView.getComputedStyle( h, '::after' );
		const vw = dokument.documentElement.clientWidth / 100;
		const zwischen = ( u, v, o ) => Math.min( Math.max( u, v ), o );
		const radius = zwischen( 144, 18.4 * vw, 272 );
		return {
			logo: [ Math.round( parseFloat( a.left ) + parseFloat( a.width ) / 2 ), Math.round( parseFloat( a.top ) + parseFloat( a.height ) / 2 ) ],
			kreis: [ Math.round( 0.62 * breite ), Math.round( zwischen( 144, 25.2 * vw, 304 ) ) ],
			anteil: Math.round( ( parseFloat( a.width ) / ( 2 * radius ) ) * 100 ),
		};
	};
	try {
		await anmelden( page );
		await page.setViewportSize( { width: 1440, height: 900 } );
		await page.goto( BASIS + '/wp-admin/themes.php?page=hgt-design' );
		await page.check( 'input[name="logo_an"]' );
		const bildUrl = wpPhp( `echo wp_get_attachment_image_url( ${ bild }, 'full' );` );
		await page.locator( 'input[name="logo_id"]' ).evaluate( ( e, [ id, url ] ) => {
			e.value = id;
			e.dataset.hgtLogoUrl = url;
		}, [ bild, bildUrl ] );
		await page.check( 'input[name="logo_modus"][value="kreis"]' );
		await page.locator( '#hgt-logo-kreis-anteil' ).fill( '60' );

		// Vorschau vor dem Speichern.
		const rahmen = page.frameLocator( '.hgt-vorschau__rahmen iframe' );
		await rahmen.locator( '.hgt-hero' ).waitFor();
		await page.locator( '#hgt-logo-kreis-anteil' ).dispatchEvent( 'input' );
		const v = await rahmen.locator( 'body' ).evaluate( ( b, fn ) => new Function( 'd', `return (${ fn })(d)` )( b.ownerDocument ), messen.toString() );
		expect( v.logo ).toEqual( v.kreis );
		expect( v.anteil ).toBe( 60 );

		await page.click( '#submit' );
		await expect( page.locator( '.notice-success' ) ).toBeVisible();
		await expect( page.locator( 'input[name="logo_modus"][value="kreis"]' ) ).toBeChecked();

		for ( const breite of [ 1100, 1440, 1920, 2560 ] ) {
			await page.setViewportSize( { width: breite, height: 1000 } );
			await page.goto( BASIS + '/' );
			const m = await page.evaluate( ( fn ) => new Function( 'd', `return (${ fn })(d)` )( document ), messen.toString() );
			expect( m.logo, `${ breite } px` ).toEqual( m.kreis );
			expect( m.anteil, `${ breite } px` ).toBe( 60 );
		}
	} finally {
		wpPhp( "$d = Hundegesundheit\\Theme\\Globale_Stile::daten(); Hundegesundheit\\Theme\\Einstieg_Logo::eintragen( $d, false, 0, 0, 0, 0, 0 ); Hundegesundheit\\Theme\\Globale_Stile::speichern( $d, Hundegesundheit\\Theme\\Globale_Stile::kennung() );" );
		designSetzen( 'klar' );
	}
} );

test( 'Design & Farben: Wechsel mit Farbgedächtnis', async ( { page } ) => {
	designSetzen( 'klar' );
	wpPhp( "delete_option( 'hgt_farbgedaechtnis' );" );
	await anmelden( page );

	// Eigene Hauptfarbe für Klar.
	await page.goto( BASIS + '/wp-admin/themes.php?page=hgt-design' );
	await page.fill( '#hgt-farbe-primaer', '#0f5560' );
	await page.click( '#submit' );
	await expect( page.locator( '.notice-success' ) ).toBeVisible();

	// Wechsel zu Warm: Vorlagenfarben von Warm, Klar-Farben gemerkt.
	await page.check( 'input[name="design"][value="warm"]' );
	await page.click( '#submit' );
	await expect( page.locator( '.notice-success' ) ).toContainText( 'Warm' );
	await expect( page.locator( '#hgt-farbe-primaer' ) ).toHaveValue( '#5b6e4f' );
	await expect( page.locator( '#hgt-design-klar' ) ).toContainText( 'Gespeichert: 1 angepasste Farbe' );

	// Zurück zu Klar ohne Haken: Vorlage, Wiederherstellen wird angeboten.
	await page.check( 'input[name="design"][value="klar"]' );
	await page.uncheck( 'input[name="gespeicherte_farben"]' );
	await page.click( '#submit' );
	await expect( page.locator( '#hgt-farbe-primaer' ) ).toHaveValue( '#1d6a72' );
	await page.getByRole( 'button', { name: 'Gespeicherte Farben wiederherstellen' } ).click();
	await expect( page.locator( '#hgt-farbe-primaer' ) ).toHaveValue( '#0f5560' );
	await expect( page.getByRole( 'button', { name: 'Gespeicherte Farben wiederherstellen' } ) ).toHaveCount( 0 );

	// Im Frontend wirksam.
	await page.goto( BASIS + '/' );
	const knopf = await page.locator( '.hgt-hero .wp-block-button__link' ).first().evaluate( ( e ) => getComputedStyle( e ).backgroundColor );
	expect( knopf ).toBe( 'rgb(15, 85, 96)' );

	// Vorlagenfarben wiederherstellen.
	await page.goto( BASIS + '/wp-admin/themes.php?page=hgt-design' );
	await page.getByRole( 'button', { name: 'Vorlagenfarben wiederherstellen' } ).click();
	await expect( page.locator( '#hgt-farbe-primaer' ) ).toHaveValue( '#1d6a72' );

	const axe = await new AxeBuilder( { page } ).include( '.hgt-design-formular' ).withTags( [ 'wcag2a', 'wcag2aa' ] ).analyze();
	expect( axe.violations.map( ( v ) => v.id ) ).toEqual( [] );
} );
