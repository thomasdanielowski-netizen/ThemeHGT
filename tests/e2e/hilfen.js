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
