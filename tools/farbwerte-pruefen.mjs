// Prüft, dass feste Farbwerte (Hex, rgb(), hsl()) nur in theme.json und styles/*.json vorkommen.
// Aufruf: npm run farben
import { readdirSync, readFileSync, statSync } from 'node:fs';
import { join, relative, sep } from 'node:path';

const wurzel = new URL( '..', import.meta.url ).pathname;
const bereiche = [ 'theme/hundegesundheit', 'plugin/hundegesundheit-praxis' ];
const endungen = /\.(css|php|html|js|mjs|json|svg)$/;
const erlaubt = ( pfad ) =>
	pfad === 'theme/hundegesundheit/theme.json' ||
	/^theme\/hundegesundheit\/styles\/[^/]+\.json$/.test( pfad ) ||
	pfad.startsWith( 'plugin/hundegesundheit-praxis/demo/bilder/' ) ||
	pfad.endsWith( '.asset.php' );
// Hex nur außerhalb von URLs/IDs: #abc, #aabbcc, #aabbccdd als eigenständiges Token.
const muster = /(?<![\w&/%-])#(?:[0-9a-fA-F]{3,4}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})(?![\w-])|\b(?:rgba?|hsla?)\(\s*\d/g;

function dateien( verzeichnis ) {
	return readdirSync( verzeichnis ).flatMap( ( name ) => {
		const pfad = join( verzeichnis, name );
		if ( name === 'node_modules' || name === 'vendor' ) {
			return [];
		}
		return statSync( pfad ).isDirectory() ? dateien( pfad ) : [ pfad ];
	} );
}

const funde = [];
for ( const bereich of bereiche ) {
	for ( const datei of dateien( join( wurzel, bereich ) ) ) {
		const rel = relative( wurzel, datei ).split( sep ).join( '/' );
		if ( ! endungen.test( rel ) || erlaubt( rel ) ) {
			continue;
		}
		readFileSync( datei, 'utf8' ).split( '\n' ).forEach( ( zeile, i ) => {
			// HTML-Entitäten (&#8211;) und Anker (href="#…") sind keine Farben.
			const bereinigt = zeile.replace( /&#x?[0-9a-fA-F]+;/g, '' ).replace( /(href|id|for|aria-[a-z]+)=["'][^"']*["']/g, '' );
			for ( const treffer of bereinigt.matchAll( muster ) ) {
				funde.push( `${ rel }:${ i + 1 }: ${ treffer[ 0 ] }` );
			}
		} );
	}
}

if ( funde.length ) {
	console.error( 'Feste Farbwerte außerhalb von theme.json/styles/*.json:\n' + funde.join( '\n' ) );
	process.exit( 1 );
}
console.log( 'Keine festen Farbwerte außerhalb von theme.json und styles/*.json.' );
