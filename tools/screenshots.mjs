// Screenshots Desktop/Mobil/Editor nach artefakte/.
//
//   npm run screenshots                       – Startseite auf WP 7.1 (Port 8071)
//   npm run screenshots -- --basis=http://localhost:8068 --pfade=/,/kontakt/ --editor=0
//   npm run screenshots -- --ansichten=desktop,tablet,mobil --praefix=warm
//
import { chromium } from 'playwright';
import { mkdirSync } from 'node:fs';
import { resolve } from 'node:path';

const argumente = Object.fromEntries(
	process.argv.slice( 2 ).map( ( a ) => {
		const text = a.replace( /^--/, '' );
		const stelle = text.indexOf( '=' );
		return stelle < 0 ? [ text, '1' ] : [ text.slice( 0, stelle ), text.slice( stelle + 1 ) ];
	} )
);
const basis = argumente.basis ?? 'http://localhost:8071';
const pfade = ( argumente.pfade ?? '/' ).split( ',' );
const ziel = resolve( argumente.ziel ?? 'artefakte' );
const skalierung = Number( argumente.skalierung ?? 2 );
const mitEditor = argumente.editor !== '0';
const praefix = argumente.praefix ?? 'klar';

const alleAnsichten = [
	{ name: 'desktop', width: 1440, height: 900 },
	{ name: 'tablet', width: 820, height: 1180, mobil: true },
	{ name: 'mobil', width: 390, height: 844, mobil: true },
];
// --ansichten=desktop,tablet,mobil (Standard: desktop,mobil)
const gewuenscht = ( argumente.ansichten ?? 'desktop,mobil' ).split( ',' );
const ansichten = alleAnsichten.filter( ( a ) => gewuenscht.includes( a.name ) );

mkdirSync( ziel, { recursive: true } );
const browser = await chromium.launch();

function dateiname( pfad, ansicht ) {
	const teil = pfad === '/' ? 'start' : pfad.replace( /^\/|\/$/g, '' ).replace( /[\/?=&]+/g, '-' ).replace( /^-|-$/g, '' );
	return `${ ziel }/${ praefix }-${ teil }-${ ansicht }.png`;
}

for ( const ansicht of ansichten ) {
	const kontext = await browser.newContext( {
		viewport: { width: ansicht.width, height: ansicht.height },
		deviceScaleFactor: skalierung,
		isMobile: !! ansicht.mobil,
		hasTouch: !! ansicht.mobil,
		reducedMotion: 'reduce',
	} );
	const seite = await kontext.newPage();
	for ( const pfad of pfade ) {
		await seite.goto( basis + pfad, { waitUntil: 'networkidle' } );
		// Lazy-Bilder laden lassen.
		await seite.evaluate( async () => {
			for ( let y = 0; y < document.body.scrollHeight; y += 600 ) {
				window.scrollTo( 0, y );
				await new Promise( ( r ) => setTimeout( r, 60 ) );
			}
			window.scrollTo( 0, 0 );
		} );
		await seite.waitForLoadState( 'networkidle' );
		const datei = dateiname( pfad, ansicht.name );
		await seite.screenshot( { path: datei, fullPage: true } );
		console.log( datei );
	}
	await kontext.close();
}

if ( mitEditor ) {
	const kontext = await browser.newContext( { viewport: { width: 1440, height: 1000 }, deviceScaleFactor: skalierung } );
	const seite = await kontext.newPage();
	await seite.goto( basis + '/wp-login.php' );
	await seite.fill( '#user_login', argumente.benutzer ?? 'admin' );
	await seite.fill( '#user_pass', argumente.passwort ?? 'admin' );
	await seite.click( '#wp-submit' );
	await seite.waitForURL( /wp-admin/ );
	const id = await seite.evaluate( async ( b ) => {
		const antwort = await fetch( b + '/wp-json/wp/v2/settings', { headers: { 'X-WP-Nonce': window.wpApiSettings?.nonce ?? '' } } );
		const daten = antwort.ok ? await antwort.json() : {};
		return daten.page_on_front ?? 0;
	}, basis );
	const editorId = Number( argumente.seite ?? id );
	if ( editorId ) {
		await seite.goto( `${ basis }/wp-admin/post.php?post=${ editorId }&action=edit` );
		await seite.waitForSelector( 'iframe[name="editor-canvas"]', { timeout: 60000 } );
		// Willkommensdialog schließen.
		await seite.evaluate( () => {
			window.wp?.data?.dispatch( 'core/preferences' )?.set( 'core/edit-post', 'welcomeGuide', false );
			window.wp?.data?.dispatch( 'core/preferences' )?.set( 'core', 'welcomeGuide', false );
		} );
		await seite.keyboard.press( 'Escape' );
		const rahmen = seite.frameLocator( 'iframe[name="editor-canvas"]' );
		await rahmen.locator( '.is-root-container' ).waitFor();
		await seite.waitForTimeout( 2500 );
		const datei = `${ ziel }/${ praefix }-start-editor.png`;
		await seite.screenshot( { path: datei } );
		console.log( datei );
	}
	await kontext.close();
}

await browser.close();
