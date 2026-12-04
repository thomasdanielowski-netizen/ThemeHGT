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
		const kodiert = encodeURI( url ).replace( /["()]/g, ( z ) => '%' + z.charCodeAt( 0 ).toString( 16 ) );
		const variablen = {
			'--wp--custom--layout--hero--logo-bild': an.checked && url ? `url("${ kodiert }")` : 'none',
			'--wp--custom--layout--hero--logo-x': wert( 'logo_x' ) + '%',
			'--wp--custom--layout--hero--logo-y': wert( 'logo_y' ) + '%',
			'--wp--custom--layout--hero--logo-breite': wert( 'logo_breite' ) + 'px',
			'--wp--custom--layout--hero--logo-x-mobil': wert( 'logo_x_mobil' ) + '%',
			'--wp--custom--layout--hero--logo-y-mobil': wert( 'logo_y_mobil' ) + '%',
			'--wp--custom--layout--hero--logo-breite-mobil': wert( 'logo_breite_mobil' ) + 'px',
		};
		// Desktop: frei im Inhaltsbereich oder mittig im Kreis des Designs (gleiche Formeln wie im Theme).
		const modus = bereich.querySelector( 'input[name="logo_modus"]:checked' );
		const k = ( n ) => `var(--wp--custom--layout--hero--kreis-${ n })`;
		if ( modus && 'kreis' === modus.value ) {
			const f = ( Math.max( 20, Math.min( 100, Number( wert( 'logo_kreis_anteil' ) ) ) ) / 100 ).toFixed( 2 );
			Object.assign( variablen, {
				'--wp--custom--layout--hero--logo-oben': `calc(${ k( 'y' ) } - ${ k( 'radius' ) } * ${ f })`,
				'--wp--custom--layout--hero--logo-links': `calc(${ k( 'x' ) } - ${ k( 'radius' ) } * ${ f })`,
				'--wp--custom--layout--hero--logo-unten': 'auto',
				'--wp--custom--layout--hero--logo-rechts': 'auto',
				'--wp--custom--layout--hero--logo-box-breite': `calc(${ k( 'radius' ) } * 2 * ${ f })`,
				'--wp--custom--layout--hero--logo-box-hoehe': `calc(${ k( 'radius' ) } * 2 * ${ f })`,
				'--wp--custom--layout--hero--logo-lage': 'center',
				'--wp--custom--layout--hero--logo-groesse': 'contain',
			} );
		} else {
			Object.assign( variablen, {
				'--wp--custom--layout--hero--logo-oben': 'var(--wp--preset--spacing--40)',
				'--wp--custom--layout--hero--logo-links': 'var(--hgt-rand)',
				'--wp--custom--layout--hero--logo-unten': 'var(--wp--preset--spacing--40)',
				'--wp--custom--layout--hero--logo-rechts': 'var(--hgt-rand)',
				'--wp--custom--layout--hero--logo-box-breite': 'auto',
				'--wp--custom--layout--hero--logo-box-hoehe': 'auto',
				'--wp--custom--layout--hero--logo-lage': `${ wert( 'logo_x' ) }% ${ wert( 'logo_y' ) }%`,
				'--wp--custom--layout--hero--logo-groesse': `min(100%, ${ wert( 'logo_breite' ) }px) auto`,
			} );
		}
		[ dokument.documentElement, dokument.body ].forEach( ( element ) => {
			Object.entries( variablen ).forEach( ( [ name, inhalt ] ) => element.style.setProperty( name, inhalt ) );
		} );
	};

	// Ansichten: die eigene Fensterbreite (wie auf der Website), Laptop und Handy.
	const ansichten = {
		bildschirm: () => [ Math.max( 900, document.documentElement.clientWidth ), Math.min( 1000, Math.max( 600, window.innerHeight ) ) ],
		laptop: () => [ 1280, 800 ],
		mobil: () => [ 390, 760 ],
	};
	const groesseSetzen = () => {
		if ( ! iframe ) {
			return;
		}
		const [ breite, hoehe ] = ansichten[ rahmenVorschau.dataset.hgtAnsichtAktiv || 'bildschirm' ]();
		const platz = Math.min( 720, bereich.clientWidth || 720 );
		const faktor = Math.min( 1, platz / breite, 'mobil' === rahmenVorschau.dataset.hgtAnsichtAktiv ? 0.8 : 1 );
		Object.assign( iframe.style, { width: breite + 'px', height: hoehe + 'px', transform: `scale(${ faktor })` } );
		Object.assign( rahmenVorschau.style, { width: Math.round( breite * faktor ) + 'px', height: Math.round( hoehe * faktor ) + 'px' } );
	};
	const breiteAnzeige = bereich.querySelector( '[data-hgt-bildschirm-breite]' );
	const breiteZeigen = () => {
		if ( breiteAnzeige ) {
			breiteAnzeige.textContent = `(${ Math.max( 900, document.documentElement.clientWidth ) } px)`;
		}
	};

	if ( iframe ) {
		// Die Vorschau ist nur zum Ansehen: Inhalt nicht bedienbar, nicht fokussierbar, ohne Bildlaufleiste.
		const stilllegen = () => {
			const dokument = iframe.contentDocument;
			if ( dokument && dokument.body ) {
				dokument.body.inert = true;
				dokument.documentElement.style.overflow = 'hidden';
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
				groesseSetzen();
			} );
		} );
		window.addEventListener( 'resize', () => {
			breiteZeigen();
			groesseSetzen();
		} );
		breiteZeigen();
		groesseSetzen();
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
