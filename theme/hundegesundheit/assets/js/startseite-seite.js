/**
 * „Design → Startseite“: Abschnitte mit „Nach oben“/„Nach unten“ umordnen. Die Positionsfelder (für den Betrieb
 * ohne JavaScript) werden ausgeblendet und beim Umordnen neu nummeriert.
 */
( function () {
	const formular = document.querySelector( '[data-hgt-startseite]' );
	const koerper = formular && formular.querySelector( 'tbody' );
	if ( ! koerper ) {
		return;
	}
	const zeilen = () => Array.from( koerper.querySelectorAll( '[data-hgt-abschnitt]' ) );
	const name = ( zeile ) => zeile.querySelector( '[data-hgt-name-text]' ).textContent.trim();

	const nummerieren = () => {
		const alle = zeilen();
		alle.forEach( ( zeile, index ) => {
			zeile.querySelector( '[data-hgt-position]' ).value = String( index + 1 );
			zeile.querySelector( '[data-hgt-nummer]' ).textContent = String( index + 1 );
			zeile.querySelector( '[data-hgt-hoch]' ).disabled = 0 === index;
			zeile.querySelector( '[data-hgt-runter]' ).disabled = alle.length - 1 === index;
		} );
	};

	formular.querySelectorAll( '[data-hgt-ohne-js]' ).forEach( ( element ) => {
		element.hidden = true;
	} );
	formular.querySelectorAll( '[data-hgt-mit-js]' ).forEach( ( element ) => {
		element.hidden = false;
	} );

	koerper.addEventListener( 'click', ( ereignis ) => {
		const knopf = ereignis.target.closest( '[data-hgt-hoch], [data-hgt-runter]' );
		if ( ! knopf || knopf.disabled ) {
			return;
		}
		const zeile = knopf.closest( '[data-hgt-abschnitt]' );
		const hoch = knopf.hasAttribute( 'data-hgt-hoch' );
		if ( hoch ) {
			zeile.previousElementSibling.before( zeile );
		} else {
			zeile.nextElementSibling.after( zeile );
		}
		nummerieren();
		( knopf.disabled ? zeile.querySelector( hoch ? '[data-hgt-runter]' : '[data-hgt-hoch]' ) : knopf ).focus();
		if ( window.wp && window.wp.a11y ) {
			window.wp.a11y.speak( `„${ name( zeile ) }“ steht jetzt an Position ${ zeilen().indexOf( zeile ) + 1 }.` );
		}
	} );

	nummerieren();
} )();
