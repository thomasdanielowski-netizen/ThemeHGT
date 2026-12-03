/**
 * Einrichtung: Logo aus der Mediathek wählen (ohne jQuery-Abhängigkeit im eigenen Code).
 */
( function () {
	const bereich = document.querySelector( '[data-hgp-logo]' );
	if ( ! bereich || ! window.wp || ! window.wp.media ) {
		return;
	}
	const feld = bereich.querySelector( 'input[name="logo"]' );
	const vorschau = bereich.querySelector( '[data-hgp-logo-vorschau]' );
	const entfernen = bereich.querySelector( '[data-hgp-logo-entfernen]' );
	let rahmen = null;

	bereich.querySelector( '[data-hgp-logo-waehlen]' ).addEventListener( 'click', () => {
		if ( ! rahmen ) {
			rahmen = window.wp.media( { library: { type: 'image' }, multiple: false } );
			rahmen.on( 'select', () => {
				const bild = rahmen.state().get( 'selection' ).first().toJSON();
				feld.value = String( bild.id );
				const img = document.createElement( 'img' );
				img.src = ( bild.sizes && bild.sizes.medium ? bild.sizes.medium.url : bild.url );
				img.alt = bild.alt || '';
				vorschau.replaceChildren( img );
				entfernen.hidden = false;
			} );
		}
		rahmen.open();
	} );

	entfernen.addEventListener( 'click', () => {
		feld.value = '0';
		vorschau.replaceChildren();
		entfernen.hidden = true;
	} );
} )();
