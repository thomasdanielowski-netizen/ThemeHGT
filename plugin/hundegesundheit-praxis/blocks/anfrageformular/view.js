/**
 * Verbesserungen für das Anfrageformular (das Formular funktioniert auch ohne dieses Skript):
 * - Nach dem Absenden wird die Schaltfläche gesperrt – ein Doppelklick sendet nicht zweimal.
 * - Fehlerliste bzw. Bestätigung erhalten den Fokus, damit Screenreader sie sofort vorlesen.
 * Es gibt bewusst keine Zeitmessung: schnelles Ausfüllen und Autofill sind normal.
 */
const formulare = document.querySelectorAll( '[data-hgp-formular]' );

formulare.forEach( ( formular ) => {
	const knopf = formular.querySelector( 'button[type="submit"]' );
	const text = knopf ? knopf.textContent : '';

	formular.addEventListener( 'submit', ( ereignis ) => {
		if ( formular.dataset.hgpGesendet ) {
			ereignis.preventDefault();
			return;
		}
		formular.dataset.hgpGesendet = '1';
		if ( knopf ) {
			knopf.setAttribute( 'aria-disabled', 'true' );
			knopf.textContent = knopf.dataset.hgpSendend || text;
		}
	} );

	// Zurück-Navigation aus dem Verlauf: Formular wieder freigeben.
	window.addEventListener( 'pageshow', () => {
		delete formular.dataset.hgpGesendet;
		if ( knopf ) {
			knopf.removeAttribute( 'aria-disabled' );
			knopf.textContent = text;
		}
	} );
} );

const meldung = document.querySelector( '.hgp-fehlerliste, .hgp-formular-bestaetigung' );
if ( meldung ) {
	meldung.focus();
}
