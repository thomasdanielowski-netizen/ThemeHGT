// Prüft die Farbpaletten aller Designs (theme.json und styles/*.json) auf ausreichenden Kontrast
// für die Farbpaare, die das Theme tatsächlich verwendet. Aufruf: npm run kontraste
import { readFileSync, readdirSync } from 'node:fs';

const basis = new URL( '../theme/hundegesundheit/', import.meta.url ).pathname;

// [Vordergrund, Hintergrund, Mindestkontrast, Verwendung]
const PAARE = [
	[ 'text', 'hintergrund', 4.5, 'Fließtext' ],
	[ 'ueberschrift', 'hintergrund', 4.5, 'Überschriften' ],
	[ 'text-gedaempft', 'hintergrund', 4.5, 'gedämpfter Text' ],
	[ 'text', 'flaeche', 4.5, 'Text auf Abschnittsfläche' ],
	[ 'text-gedaempft', 'flaeche', 4.5, 'gedämpfter Text auf Abschnittsfläche' ],
	[ 'text-gedaempft', 'karte', 4.5, 'Kartentext' ],
	[ 'ueberschrift', 'karte', 4.5, 'Kartentitel' ],
	[ 'ueberschrift', 'flaeche-akzent', 4.5, 'Überschrift auf Akzentfläche' ],
	[ 'flaeche-kontrast', 'flaeche-akzent', 4.5, 'Dachzeile/Umriss auf Akzentfläche' ],
	[ 'text-kontrast', 'flaeche-kontrast', 4.5, 'Text auf Kontrastfläche' ],
	[ 'primaer', 'hintergrund', 4.5, 'Links und Dachzeilen' ],
	[ 'primaer', 'flaeche', 4.5, 'Links auf Abschnittsfläche' ],
	[ 'primaer', 'karte', 4.5, 'Links auf Karten' ],
	[ 'primaer-hover', 'textkarte', 4.5, 'Dachzeile auf farbiger Textkarte' ],
	[ 'ueberschrift', 'textkarte', 4.5, 'Überschrift auf farbiger Textkarte' ],
	[ 'text', 'textkarte', 4.5, 'Text auf farbiger Textkarte' ],
	[ 'schaltflaeche-text', 'primaer', 4.5, 'Schrift auf Schaltflächen' ],
	[ 'schaltflaeche-text', 'primaer-hover', 4.5, 'Schaltflächen bei Berührung' ],
	[ 'kopf-text', 'kopf-hintergrund', 4.5, 'Kopfbereich' ],
	[ 'primaer', 'kopf-hintergrund', 4.5, 'Seitenname im Kopfbereich' ],
	[ 'fuss-text', 'fuss-hintergrund', 4.5, 'Fußbereich' ],
	[ 'fokus', 'hintergrund', 3, 'Fokusrahmen' ],
	[ 'fokus', 'flaeche-akzent', 3, 'Fokusrahmen auf Akzentfläche' ],
	[ 'warnung', 'hintergrund', 4.5, 'Fehlermeldungen' ],
	[ 'akzent', 'hintergrund', 3, 'Akzentlinien, Haken' ],
	[ 'text-gedaempft', 'hintergrund', 3, 'Rahmen von Formularfeldern' ],
	[ 'text-gedaempft', 'kopf-hintergrund', 4.5, 'Untertitel im Kopfbereich' ],
];

function leuchtdichte( hex ) {
	const h = hex.replace( '#', '' );
	const kanal = ( i ) => {
		const c = parseInt( h.slice( i, i + 2 ), 16 ) / 255;
		return c <= 0.04045 ? c / 12.92 : ( ( c + 0.055 ) / 1.055 ) ** 2.4;
	};
	return 0.2126 * kanal( 0 ) + 0.7152 * kanal( 2 ) + 0.0722 * kanal( 4 );
}
const kontrast = ( a, b ) => {
	const [ x, y ] = [ leuchtdichte( a ), leuchtdichte( b ) ].sort( ( m, n ) => n - m );
	return ( x + 0.05 ) / ( y + 0.05 );
};

const dateien = [ [ 'Klar (theme.json)', 'theme.json' ], ...readdirSync( basis + 'styles' ).filter( ( d ) => d.endsWith( '.json' ) ).map( ( d ) => [ d, 'styles/' + d ] ) ];
const standard = JSON.parse( readFileSync( basis + 'theme.json', 'utf8' ) ).settings.color.palette;
let fehler = 0;
for ( const [ name, pfad ] of dateien ) {
	const json = JSON.parse( readFileSync( basis + pfad, 'utf8' ) );
	const palette = json.settings?.color?.palette ?? standard;
	const farbe = Object.fromEntries( palette.map( ( p ) => [ p.slug, p.color ] ) );
	const zeilen = [];
	for ( const [ vorne, hinten, minimum, wozu ] of PAARE ) {
		if ( ! farbe[ vorne ] || ! farbe[ hinten ] ) {
			zeilen.push( `  ✘ fehlt: ${ vorne } / ${ hinten }` );
			fehler++;
			continue;
		}
		const k = kontrast( farbe[ vorne ], farbe[ hinten ] );
		if ( k < minimum ) {
			zeilen.push( `  ✘ ${ wozu }: ${ vorne } auf ${ hinten } = ${ k.toFixed( 2 ) } (mindestens ${ minimum })` );
			fehler++;
		}
	}
	console.log( `${ name }: ${ zeilen.length ? 'Probleme' : 'alle Paare in Ordnung' }` );
	zeilen.forEach( ( z ) => console.log( z ) );
}
process.exit( fehler ? 1 : 0 );
