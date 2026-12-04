/**
 * „Design → Menü“: Zeilen mit „Nach oben“/„Nach unten“ umordnen. Die Positionsfelder (für den Betrieb ohne
 * JavaScript) werden ausgeblendet und beim Umordnen neu nummeriert. Eingeblendete Einträge wandern ans Ende
 * des Menüs, ausgeblendete hinter die eingeblendeten.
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

	const nummerieren = () => {
		zeilen().forEach( ( zeile, index ) => {
			zeile.querySelector( '[data-hgt-position]' ).value = String( index + 1 );
			const alle = zeilen();
			zeile.querySelector( '[data-hgt-hoch]' ).disabled = 0 === index;
			zeile.querySelector( '[data-hgt-runter]' ).disabled = alle.length - 1 === index;
		} );
	};
	const position = ( zeile ) => {
		const imMenue = zeilen().filter( angezeigt );
		return imMenue.indexOf( zeile ) + 1;
	};

	formular.querySelectorAll( '[data-hgt-ohne-js]' ).forEach( ( element ) => {
		element.hidden = true;
	} );
	formular.querySelectorAll( '[data-hgt-mit-js]' ).forEach( ( element ) => {
		element.hidden = false;
	} );

	koerper.addEventListener( 'click', ( ereignis ) => {
		const knopf = ereignis.target.closest( '[data-hgt-hoch], [data-hgt-runter]' );
		if ( ! knopf ) {
			return;
		}
		const zeile = knopf.closest( '[data-hgt-eintrag]' );
		const hoch = knopf.hasAttribute( 'data-hgt-hoch' );
		const nachbar = hoch ? zeile.previousElementSibling : zeile.nextElementSibling;
		if ( ! nachbar ) {
			return;
		}
		if ( hoch ) {
			koerper.insertBefore( zeile, nachbar );
		} else {
			koerper.insertBefore( nachbar, zeile );
		}
		nummerieren();
		// Fokus bleibt auf derselben Schaltfläche; am Rand auf die andere.
		const ziel = knopf.disabled ? zeile.querySelector( hoch ? '[data-hgt-runter]' : '[data-hgt-hoch]' ) : knopf;
		ziel.focus();
		ansagen(
			angezeigt( zeile )
				? `„${ name( zeile ) }“ steht jetzt an Position ${ position( zeile ) } im Menü.`
				: `„${ name( zeile ) }“ verschoben (nicht im Menü).`
		);
	} );

	koerper.addEventListener( 'change', ( ereignis ) => {
		if ( ! ereignis.target.matches( '[data-hgt-anzeigen]' ) ) {
			return;
		}
		const zeile = ereignis.target.closest( '[data-hgt-eintrag]' );
		const andere = zeilen().filter( ( z ) => z !== zeile );
		const letzteImMenue = andere.filter( angezeigt ).pop();
		if ( letzteImMenue ) {
			letzteImMenue.after( zeile );
		} else {
			koerper.prepend( zeile );
		}
		nummerieren();
		ereignis.target.focus();
		ansagen(
			angezeigt( zeile )
				? `„${ name( zeile ) }“ steht jetzt an Position ${ position( zeile ) } im Menü.`
				: `„${ name( zeile ) }“ wird nicht im Menü angezeigt.`
		);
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
