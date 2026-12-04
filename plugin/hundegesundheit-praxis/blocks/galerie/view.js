/**
 * Galerie: Filter nach Bildkategorien und große Bildansicht.
 *
 * Ohne dieses Skript bleibt jedes Bild ein Link auf die Originaldatei und alle Bilder sind sichtbar.
 * Bedienung der großen Ansicht: Pfeiltasten, Pos1/Ende, Esc, Wischen, Klick auf den Hintergrund.
 * Kein automatisches Weiterschalten. Beim Schließen kehrt der Fokus zum geöffneten Bild zurück.
 */
const ruhig = window.matchMedia( '(prefers-reduced-motion: reduce)' );

document.querySelectorAll( '[data-hgp-galerie]' ).forEach( ( galerie ) => {
	const texte = JSON.parse( galerie.dataset.hgpTexte || '{}' );
	const eintraege = Array.from( galerie.querySelectorAll( '.hgp-galerie__eintrag' ) );
	const dialog = galerie.querySelector( '.hgp-lightbox' );
	const bild = dialog.querySelector( '[data-hgp-bild]' );
	const unterschrift = dialog.querySelector( '[data-hgp-unterschrift]' );
	const zaehler = dialog.querySelector( '[data-hgp-zaehler]' );
	let aktuell = 0;
	let ausloeser = null;

	const sichtbar = () => eintraege.filter( ( e ) => ! e.hidden );
	const format = ( vorlage, ...werte ) => werte.reduce( ( t, w, i ) => t.replace( `%${ i + 1 }$d`, w ).replace( '%d', w ), vorlage || '' );

	// Filter
	const filter = galerie.querySelector( '.hgp-galerie__filter' );
	const status = galerie.querySelector( '[data-hgp-status]' );
	if ( filter ) {
		filter.hidden = false;
		filter.addEventListener( 'click', ( ereignis ) => {
			const knopf = ereignis.target.closest( 'button[data-hgp-kategorie]' );
			if ( ! knopf ) {
				return;
			}
			const kategorie = knopf.dataset.hgpKategorie;
			filter.querySelectorAll( 'button' ).forEach( ( b ) => b.setAttribute( 'aria-pressed', String( b === knopf ) ) );
			eintraege.forEach( ( e ) => {
				e.hidden = !! kategorie && ! ( e.dataset.hgpKategorien || '' ).split( ' ' ).includes( kategorie );
			} );
			if ( status ) {
				status.textContent = format( texte.status, sichtbar().length );
			}
		} );
	}

	function laden( index ) {
		const liste = sichtbar();
		if ( ! liste.length ) {
			return;
		}
		aktuell = ( index + liste.length ) % liste.length;
		const link = liste[ aktuell ].querySelector( 'a' );
		const vorschau = link.querySelector( 'img' );
		bild.removeAttribute( 'src' );
		bild.srcset = link.dataset.hgpSrcset || '';
		bild.sizes = '100vw';
		bild.src = link.href;
		if ( link.dataset.hgpBreite ) {
			bild.width = link.dataset.hgpBreite;
			bild.height = link.dataset.hgpHoehe;
		}
		bild.alt = vorschau ? vorschau.alt : '';
		const text = liste[ aktuell ].querySelector( 'figcaption' );
		unterschrift.textContent = text ? text.textContent : '';
		unterschrift.hidden = ! text;
		zaehler.textContent = format( texte.zaehler, aktuell + 1, liste.length );
		dialog.querySelectorAll( '.hgp-lightbox__zurueck, .hgp-lightbox__weiter' ).forEach( ( k ) => {
			k.hidden = liste.length < 2;
		} );
		// Nachbarbilder vorladen.
		[ -1, 1 ].forEach( ( r ) => {
			const nachbar = liste[ ( aktuell + r + liste.length ) % liste.length ]?.querySelector( 'a' );
			if ( nachbar ) {
				const vor = new Image();
				vor.srcset = nachbar.dataset.hgpSrcset || '';
				vor.sizes = '100vw';
				vor.src = nachbar.href;
			}
		} );
	}

	function oeffnen( index, link ) {
		ausloeser = link;
		laden( index );
		dialog.showModal();
		dialog.querySelector( '.hgp-lightbox__schliessen' ).focus();
	}

	function schliessen() {
		if ( dialog.open ) {
			dialog.close();
		}
	}

	dialog.addEventListener( 'close', () => {
		bild.removeAttribute( 'src' );
		if ( ausloeser ) {
			ausloeser.focus();
		}
	} );

	galerie.querySelector( '.hgp-galerie__liste' ).addEventListener( 'click', ( ereignis ) => {
		const link = ereignis.target.closest( 'a.hgp-galerie__link' );
		if ( ! link || ereignis.ctrlKey || ereignis.metaKey || ereignis.shiftKey || ereignis.button !== 0 ) {
			return;
		}
		ereignis.preventDefault();
		oeffnen( sichtbar().indexOf( link.closest( '.hgp-galerie__eintrag' ) ), link );
	} );

	dialog.addEventListener( 'click', ( ereignis ) => {
		const aktion = ereignis.target.closest( '[data-hgp-aktion]' )?.dataset.hgpAktion;
		if ( 'zurueck' === aktion ) {
			laden( aktuell - 1 );
		} else if ( 'weiter' === aktion ) {
			laden( aktuell + 1 );
		} else if ( 'schliessen' === aktion ) {
			schliessen();
		} else if ( ! ereignis.target.closest( '.hgp-lightbox__img, .hgp-lightbox__unterschrift, .hgp-lightbox__zaehler, button' ) ) {
			// Klick auf den Hintergrund
			schliessen();
		}
	} );

	dialog.addEventListener( 'keydown', ( ereignis ) => {
		const tasten = { ArrowLeft: -1, ArrowRight: 1 };
		if ( ereignis.key in tasten ) {
			ereignis.preventDefault();
			laden( aktuell + tasten[ ereignis.key ] );
		} else if ( 'Home' === ereignis.key ) {
			ereignis.preventDefault();
			laden( 0 );
		} else if ( 'End' === ereignis.key ) {
			ereignis.preventDefault();
			laden( sichtbar().length - 1 );
		}
	} );

	// Wischen (Touch, Stift, Maus): waagerecht mindestens 50 px.
	let startX = null;
	let startY = null;
	const figur = dialog.querySelector( '.hgp-lightbox__figur' );
	figur.addEventListener( 'pointerdown', ( e ) => {
		startX = e.clientX;
		startY = e.clientY;
	} );
	figur.addEventListener( 'pointerup', ( e ) => {
		if ( null === startX ) {
			return;
		}
		const dx = e.clientX - startX;
		const dy = e.clientY - startY;
		startX = null;
		if ( Math.abs( dx ) > 50 && Math.abs( dx ) > Math.abs( dy ) ) {
			laden( aktuell + ( dx < 0 ? 1 : -1 ) );
		}
	} );
	figur.addEventListener( 'pointercancel', () => {
		startX = null;
	} );

	dialog.classList.toggle( 'ist-ruhig', ruhig.matches );
} );
