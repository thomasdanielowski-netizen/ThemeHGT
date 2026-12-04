/**
 * „Design & Farben“: Logo für den Einstieg aus der Mediathek wählen, Reglerwerte anzeigen.
 */
( function () {
	document.querySelectorAll( 'input[type="range"][data-hgt-ausgabe]' ).forEach( ( regler ) => {
		const ausgabe = document.getElementById( regler.dataset.hgtAusgabe );
		regler.addEventListener( 'input', () => {
			ausgabe.textContent = regler.value + ' %';
		} );
	} );

	const bereich = document.querySelector( '[data-hgt-logo]' );
	if ( ! bereich ) {
		return;
	}
	const feld = bereich.querySelector( 'input[name="logo_id"]' );
	const vorschau = bereich.querySelector( '[data-hgt-logo-vorschau]' );
	const anzeigen = ( url, alt ) => {
		const img = document.createElement( 'img' );
		img.src = url;
		img.alt = alt || '';
		img.style.display = 'block';
		img.style.maxWidth = '100%';
		img.style.height = 'auto';
		vorschau.replaceChildren( img );
	};
	let rahmen = null;
	bereich.querySelector( '[data-hgt-logo-waehlen]' ).addEventListener( 'click', () => {
		if ( ! window.wp || ! window.wp.media ) {
			return;
		}
		if ( ! rahmen ) {
			rahmen = window.wp.media( { library: { type: 'image' }, multiple: false } );
			rahmen.on( 'select', () => {
				const bild = rahmen.state().get( 'selection' ).first().toJSON();
				feld.value = String( bild.id );
				anzeigen( bild.sizes && bild.sizes.medium ? bild.sizes.medium.url : bild.url, bild.alt );
				bereich.querySelector( 'input[name="logo_an"]' ).checked = true;
			} );
		}
		rahmen.open();
	} );
	const website = bereich.querySelector( '[data-hgt-logo-website]' );
	if ( website ) {
		website.addEventListener( 'click', () => {
			feld.value = website.dataset.hgtLogoWebsite;
			vorschau.replaceChildren();
			vorschau.textContent = website.textContent;
		} );
	}
} )();
