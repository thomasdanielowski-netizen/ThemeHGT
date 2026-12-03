/**
 * Zeigt im Editor dieselben Kontaktdaten und Seitenverweise wie im Frontend.
 * Leere Werte werden als Hinweis angezeigt; im Frontend wird der Block dann ausgeblendet.
 */
( function ( blocks, daten ) {
	if ( ! blocks || ! blocks.registerBlockBindingsSource || ! daten ) {
		return;
	}
	function quelle( name, werte ) {
		blocks.registerBlockBindingsSource( {
			name: name,
			getValues: function ( optionen ) {
				var ergebnis = {};
				Object.keys( optionen.bindings || {} ).forEach( function ( attribut ) {
					var schluessel = ( optionen.bindings[ attribut ].args || {} ).key;
					var wert = werte[ schluessel ];
					ergebnis[ attribut ] = wert ? wert : ( attribut === 'url' ? '' : daten.labels.leer );
				} );
				return ergebnis;
			},
			canUserEditValue: function () {
				return false;
			},
		} );
	}
	quelle( 'hgp/kontakt', daten.kontakt );
	quelle( 'hgp/seiten', daten.seiten );
} )( window.wp && window.wp.blocks, window.hgpBindings );
