/**
 * „Design → Menü“: Zeilen mit „Nach oben“/„Nach unten“ umordnen, mit „Einrücken“/„Ausrücken“ Unterpunkte bilden.
 *
 * Ohne JavaScript dienen Positions- und Ebenenfelder; mit JavaScript werden sie ausgeblendet und beim Umordnen
 * nachgeführt. Ein Hauptpunkt wandert mit seinen Unterpunkten; Unterpunkte bewegen sich innerhalb ihres
 * Untermenüs. Eingeblendete Einträge kommen ans Ende des Menüs, ausgeblendete hinter die eingeblendeten.
 */
( function () {
	const formular = document.querySelector( '[data-hgt-menue]' );
	const koerper = formular && formular.querySelector( 'tbody' );
	if ( ! koerper ) {
		return;
	}
	const ansagen = ( text ) => {
		if ( window.wp && window.wp.a11y ) {
			window.wp.a11y.speak( text );
		}
	};
	const zeilen = () => Array.from( koerper.querySelectorAll( '[data-hgt-eintrag]' ) );
	const name = ( zeile ) => {
		const feld = zeile.querySelector( '[data-hgt-bezeichnung]' );
		return ( feld ? feld.value : zeile.querySelector( '[data-hgt-bezeichnung-text]' ).textContent ).trim();
	};
	const angezeigt = ( zeile ) => zeile.querySelector( '[data-hgt-anzeigen]' ).checked;
	const ebene = ( zeile ) => ( '1' === zeile.dataset.hgtEbene ? 1 : 0 );
	const ebeneSetzen = ( zeile, wert ) => {
		zeile.dataset.hgtEbene = String( wert );
		const feld = zeile.querySelector( '[data-hgt-ebene-feld]' );
		if ( feld ) {
			feld.value = String( wert );
		}
		const zeichen = zeile.querySelector( '[data-hgt-unterpunkt-zeichen]' );
		if ( zeichen ) {
			zeichen.hidden = 1 !== wert;
		}
		const text = zeile.querySelector( '[data-hgt-ebene-text]' );
		if ( text ) {
			text.textContent = 1 === wert ? ' · Unterpunkt' : '';
		}
	};
	const kannUnterpunktSein = ( zeile ) => ! zeile.hasAttribute( 'data-hgt-ohne-ziel' ) && ! zeile.hasAttribute( 'data-hgt-fest' );

	// Gruppen: ein Hauptpunkt mit den direkt folgenden Unterpunkten; jede andere Zeile allein.
	const gruppen = () => {
		const liste = [];
		zeilen().forEach( ( zeile ) => {
			if ( 1 === ebene( zeile ) && liste.length ) {
				liste[ liste.length - 1 ].push( zeile );
			} else {
				liste.push( [ zeile ] );
			}
		} );
		return liste;
	};
	const hauptpunkt = ( zeile ) => gruppen().find( ( g ) => g.includes( zeile ) )[ 0 ];

	// Ebenen bereinigen und Schaltflächen sowie Positionsfelder nachführen.
	const nummerieren = () => {
		let vorher = null;
		zeilen().forEach( ( zeile ) => {
			const darfEingerueckt = angezeigt( zeile ) && kannUnterpunktSein( zeile ) && vorher && angezeigt( vorher ) && ! vorher.hasAttribute( 'data-hgt-fest' );
			if ( 1 === ebene( zeile ) && ! darfEingerueckt ) {
				ebeneSetzen( zeile, 0 );
			}
			if ( 0 === ebene( zeile ) ) {
				vorher = zeile;
			}
		} );
		const alleGruppen = gruppen();
		zeilen().forEach( ( zeile, index ) => {
			zeile.querySelector( '[data-hgt-position]' ).value = String( index + 1 );
			let hochAus;
			let runterAus;
			if ( 1 === ebene( zeile ) ) {
				hochAus = 1 !== ebene( zeile.previousElementSibling );
				runterAus = ! zeile.nextElementSibling || 1 !== ebene( zeile.nextElementSibling );
			} else {
				const nummer = alleGruppen.findIndex( ( g ) => g[ 0 ] === zeile );
				hochAus = 0 === nummer;
				runterAus = alleGruppen.length - 1 === nummer;
			}
			zeile.querySelector( '[data-hgt-hoch]' ).disabled = hochAus;
			zeile.querySelector( '[data-hgt-runter]' ).disabled = runterAus;
			const ein = zeile.querySelector( '[data-hgt-einruecken]' );
			const aus = zeile.querySelector( '[data-hgt-ausruecken]' );
			if ( ein ) {
				const vorige = 0 === ebene( zeile ) ? alleGruppen[ alleGruppen.findIndex( ( g ) => g[ 0 ] === zeile ) - 1 ] : null;
				ein.disabled = 1 === ebene( zeile ) || ! angezeigt( zeile ) || ! vorige || ! angezeigt( vorige[ 0 ] ) || vorige[ 0 ].hasAttribute( 'data-hgt-fest' );
				aus.disabled = 0 === ebene( zeile );
			}
		} );
	};
	const position = ( zeile ) => zeilen().filter( angezeigt ).indexOf( zeile ) + 1;
	const stand = ( zeile ) => {
		if ( ! angezeigt( zeile ) ) {
			return `„${ name( zeile ) }“ wird nicht im Menü angezeigt.`;
		}
		if ( 1 === ebene( zeile ) ) {
			return `„${ name( zeile ) }“ ist jetzt Unterpunkt von „${ name( hauptpunkt( zeile ) ) }“.`;
		}
		return `„${ name( zeile ) }“ steht jetzt an Position ${ position( zeile ) } im Menü.`;
	};
	// Fokus nach dem Umordnen: dieselbe Schaltfläche oder, falls gesperrt, die nächste nutzbare der Zeile.
	const fokus = ( zeile, knopf ) => {
		if ( ! knopf.disabled ) {
			knopf.focus();
			return;
		}
		const ersatz = Array.from( zeile.querySelectorAll( '[data-hgt-mit-js] button' ) ).find( ( k ) => ! k.disabled );
		( ersatz || zeile.querySelector( '[data-hgt-anzeigen]' ) ).focus();
	};

	formular.querySelectorAll( '[data-hgt-ohne-js]' ).forEach( ( element ) => {
		element.hidden = true;
	} );
	formular.querySelectorAll( '[data-hgt-mit-js]' ).forEach( ( element ) => {
		element.hidden = false;
	} );

	koerper.addEventListener( 'click', ( ereignis ) => {
		const knopf = ereignis.target.closest( '[data-hgt-hoch], [data-hgt-runter], [data-hgt-einruecken], [data-hgt-ausruecken]' );
		if ( ! knopf || knopf.disabled ) {
			return;
		}
		const zeile = knopf.closest( '[data-hgt-eintrag]' );
		if ( knopf.hasAttribute( 'data-hgt-einruecken' ) ) {
			// Eigene Unterpunkte kommen mit: sie gehören danach zum neuen Hauptpunkt.
			ebeneSetzen( zeile, 1 );
		} else if ( knopf.hasAttribute( 'data-hgt-ausruecken' ) ) {
			// Hinter die übrigen Unterpunkte desselben Hauptpunkts, damit diese bleiben, wo sie sind.
			let letzte = zeile;
			while ( letzte.nextElementSibling && 1 === ebene( letzte.nextElementSibling ) ) {
				letzte = letzte.nextElementSibling;
			}
			letzte.after( zeile );
			ebeneSetzen( zeile, 0 );
		} else {
			const hoch = knopf.hasAttribute( 'data-hgt-hoch' );
			if ( 1 === ebene( zeile ) ) {
				const nachbar = hoch ? zeile.previousElementSibling : zeile.nextElementSibling;
				if ( hoch ) {
					nachbar.before( zeile );
				} else {
					nachbar.after( zeile );
				}
			} else {
				const alle = gruppen();
				const nummer = alle.findIndex( ( g ) => g[ 0 ] === zeile );
				const eigene = alle[ nummer ];
				const andere = alle[ hoch ? nummer - 1 : nummer + 1 ];
				if ( hoch ) {
					andere[ 0 ].before( ...eigene );
				} else {
					andere[ andere.length - 1 ].after( ...eigene );
				}
			}
		}
		nummerieren();
		fokus( zeile, knopf );
		ansagen( stand( zeile ) );
	} );

	koerper.addEventListener( 'change', ( ereignis ) => {
		if ( ! ereignis.target.matches( '[data-hgt-anzeigen]' ) ) {
			return;
		}
		const zeile = ereignis.target.closest( '[data-hgt-eintrag]' );
		// Wird ein Hauptpunkt ausgeblendet, werden seine Unterpunkte zu Hauptpunkten (statt still umzuziehen).
		if ( ! angezeigt( zeile ) && 0 === ebene( zeile ) ) {
			let naechste = zeile.nextElementSibling;
			while ( naechste && 1 === ebene( naechste ) ) {
				ebeneSetzen( naechste, 0 );
				naechste = naechste.nextElementSibling;
			}
		}
		const andere = zeilen().filter( ( z ) => z !== zeile );
		const letzteImMenue = andere.filter( angezeigt ).pop();
		ebeneSetzen( zeile, 0 );
		if ( letzteImMenue ) {
			letzteImMenue.after( zeile );
		} else {
			koerper.prepend( zeile );
		}
		nummerieren();
		ereignis.target.focus();
		ansagen( stand( zeile ) );
	} );

	// Geänderte Bezeichnung auch in den Schaltflächen nennen.
	koerper.addEventListener( 'input', ( ereignis ) => {
		if ( ! ereignis.target.matches( '[data-hgt-bezeichnung]' ) ) {
			return;
		}
		const zeile = ereignis.target.closest( '[data-hgt-eintrag]' );
		zeile.querySelectorAll( '[data-hgt-name]' ).forEach( ( element ) => {
			element.textContent = ereignis.target.value;
		} );
	} );

	nummerieren();
} )();
