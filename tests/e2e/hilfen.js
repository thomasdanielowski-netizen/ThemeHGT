// Gemeinsame Hilfen für E2E-Tests.
export const BASIS = process.env.HGT_BASIS ?? 'http://localhost:8071';

export async function anmelden( seite, benutzer = 'admin', passwort = 'admin' ) {
	await seite.goto( BASIS + '/wp-login.php' );
	await seite.fill( '#user_login', benutzer );
	await seite.fill( '#user_pass', passwort );
	await seite.click( '#wp-submit' );
	await seite.waitForURL( /wp-admin/ );
}

/**
 * Prüft Blockmarkup mit dem Parser des Editors. Liefert ungültige Blöcke (Name + Pfad).
 */
export async function ungueltigeBloecke( seite, markup ) {
	return seite.evaluate( ( inhalt ) => {
		const fehler = [];
		const pruefen = ( bloecke, pfad ) => {
			bloecke.forEach( ( b, i ) => {
				const hier = `${ pfad }/${ b.name }[${ i }]`;
				if ( b.isValid === false ) {
					fehler.push( { pfad: hier, meldungen: ( b.validationIssues ?? [] ).map( ( m ) => String( m.args?.slice?.( 1 ).join( ' | ' ) ?? m ) ).slice( 0, 3 ) } );
				}
				pruefen( b.innerBlocks ?? [], hier );
			} );
		};
		pruefen( window.wp.blocks.parse( inhalt ), '' );
		return fehler;
	}, markup );
}

import { execSync } from 'node:child_process';
import { existsSync, readFileSync, writeFileSync } from 'node:fs';

// WordPress-Installation passend zur Basis-URL (Port 8071 → wp71, 8068 → wp68).
export const WP_PFAD = process.env.HGT_WP_PFAD ?? ( BASIS.includes( ':8068' ) ? '/home/user/wp-dev/wp68' : '/home/user/wp-dev/wp71' );
const WP_CLI = process.env.HGT_WP_CLI ?? '/home/user/wp-dev/bin/wp';

/** WP-CLI-Befehl in der passenden Installation ausführen. */
export function wp( argumente ) {
	return execSync( `${ WP_CLI } --allow-root --path=${ WP_PFAD } ${ argumente }`, { encoding: 'utf8' } ).trim();
}

/** PHP in WordPress ausführen (über eine temporäre Datei, damit Anführungszeichen kein Problem sind). */
export function wpPhp( code ) {
	const datei = `/tmp/hgt-e2e-${ process.pid }.php`;
	writeFileSync( datei, '<?php ' + code );
	return wp( `eval-file ${ datei }` );
}

/** Protokollierte E-Mails (Entwicklungs-MU-Plugin hgt-mailprotokoll). */
export function mails() {
	const datei = `${ WP_PFAD }/wp-content/hgt-mails.log`;
	if ( ! existsSync( datei ) ) {
		return [];
	}
	return readFileSync( datei, 'utf8' ).split( '\n' ).filter( Boolean ).map( ( z ) => JSON.parse( z ) );
}

export function mailsLeeren() {
	writeFileSync( `${ WP_PFAD }/wp-content/hgt-mails.log`, '' );
}
