/**
 * „Design & Farben“: Logo für den Einstieg aus der Mediathek wählen, Reglerwerte anzeigen und
 * Live-Vorschau des Einstiegs (eingebettete Startseite, Werte werden als CSS-Variablen gesetzt).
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
	const an = bereich.querySelector( 'input[name="logo_an"]' );
	const vorschauBild = bereich.querySelector( '[data-hgt-logo-vorschau]' );
	const rahmenVorschau = bereich.querySelector( '.hgt-vorschau__rahmen' );
	const iframe = rahmenVorschau ? rahmenVorschau.querySelector( 'iframe' ) : null;

	// Logo-Werte in der eingebetteten Startseite setzen (gleiche Variablen wie im Theme).
	const aktualisieren = () => {
		const dokument = iframe && iframe.contentDocument;
		if ( ! dokument || ! dokument.body ) {
			return;
		}
		const wert = ( name ) => bereich.querySelector( `[name="${ name }"]` ).value;
		const url = feld.dataset.hgtLogoUrl || '';
		const variablen = {
			'--wp--custom--layout--hero--logo-bild': an.checked && url ? `url("${ encodeURI( url ).replace( /["()]/g, ( z ) => "%" + z.charCodeAt( 0 ).toString( 16 ) ) }")` : 'none',
			'--wp--custom--layout--hero--logo-x': wert( 'logo_x' ) + '%',
			'--wp--custom--layout--hero--logo-y': wert( 'logo_y' ) + '%',
			'--wp--custom--layout--hero--logo-breite': wert( 'logo_breite' ) + 'px',
			'--wp--custom--layout--hero--logo-breite-mobil': wert( 'logo_breite_mobil' ) + 'px',
		};
		[ dokument.documentElement, dokument.body ].forEach( ( element ) => {
			Object.entries( variablen ).forEach( ( [ name, inhalt ] ) => element.style.setProperty( name, inhalt ) );
		} );
	};

	if ( iframe ) {
		// Die Vorschau ist nur zum Ansehen: Inhalt nicht bedienbar und nicht fokussierbar.
		const stilllegen = () => {
			if ( iframe.contentDocument && iframe.contentDocument.body ) {
				iframe.contentDocument.body.inert = true;
			}
		};
		iframe.addEventListener( 'load', stilllegen );
		iframe.addEventListener( 'load', aktualisieren );
		stilllegen();
		bereich.addEventListener( 'input', aktualisieren );
		bereich.addEventListener( 'change', aktualisieren );
		bereich.querySelectorAll( '[data-hgt-ansicht]' ).forEach( ( knopf ) => {
			knopf.addEventListener( 'click', () => {
				rahmenVorschau.dataset.hgtAnsichtAktiv = knopf.dataset.hgtAnsicht;
				bereich.querySelectorAll( '[data-hgt-ansicht]' ).forEach( ( k ) => k.setAttribute( 'aria-pressed', String( k === knopf ) ) );
			} );
		} );
	}

	const anzeigen = ( url, alt ) => {
		const img = document.createElement( 'img' );
		img.src = url;
		img.alt = alt || '';
		img.style.display = 'block';
		img.style.maxWidth = '100%';
		img.style.height = 'auto';
		vorschauBild.replaceChildren( img );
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
				feld.dataset.hgtLogoUrl = bild.url;
				anzeigen( bild.sizes && bild.sizes.medium ? bild.sizes.medium.url : bild.url, bild.alt );
				an.checked = true;
				aktualisieren();
			} );
		}
		rahmen.open();
	} );

	const website = bereich.querySelector( '[data-hgt-logo-website]' );
	if ( website ) {
		website.addEventListener( 'click', () => {
			feld.value = website.dataset.hgtLogoWebsite;
			feld.dataset.hgtLogoUrl = website.dataset.hgtLogoWebsiteUrl || '';
			anzeigen( feld.dataset.hgtLogoUrl, '' );
			aktualisieren();
		} );
	}
} )();
