// Anfrageformular: ohne JavaScript, schnelles Ausfüllen, Doppelübermittlung, veralteter Cache,
// Fehlerpfad, Testmodus, Verwaltung und Zugriffsschutz.
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { BASIS, anmelden, wp, wpPhp, mails, mailsLeeren } from './hilfen.js';

test.describe.configure( { mode: 'serial' } );

const TEST_HINWEIS = 'Testbetrieb: Ihre Eingaben werden zu Testzwecken gespeichert, aber nicht per E-Mail versendet. Für eine echte Anfrage nutzen Sie bitte Telefon oder E-Mail.';
const TEST_BESTAETIGUNG = 'Testbetrieb: Ihre Eingaben wurden zu Testzwecken gespeichert, aber nicht per E-Mail versendet. Für eine echte Anfrage nutzen Sie bitte Telefon oder E-Mail.';

function anfragen( status = 'any' ) {
	return JSON.parse(
		wpPhp( `echo wp_json_encode( array_map( fn( $p ) => array( 'status' => $p->post_status, 'name' => get_post_meta( $p->ID, '_hgp_name', true ), 'nachricht' => $p->post_content ), get_posts( array( 'post_type' => 'hgp_anfrage', 'post_status' => ${ status === 'any' ? "array( 'hgp_offen', 'hgp_erledigt', 'hgp_spamverdacht', 'hgp_test' )" : `'${ status }'` }, 'posts_per_page' => -1 ) ) ) );` )
	);
}

function eindeutig( text ) {
	return `${ text } ${ Date.now() }-${ Math.round( Math.random() * 1e6 ) }`;
}

test.beforeAll( () => {
	wpPhp( "foreach ( get_posts( array( 'post_type' => 'hgp_anfrage', 'post_status' => array( 'hgp_offen', 'hgp_erledigt', 'hgp_spamverdacht', 'hgp_test' ), 'posts_per_page' => -1, 'fields' => 'ids' ) ) as $i ) { wp_delete_post( $i, true ); } global $wpdb; $wpdb->query( \"DELETE FROM {$wpdb->options} WHERE option_name LIKE 'hgp\\_sperre\\_%' OR option_name LIKE '\\_transient%hgp\\_rate\\_%'\" ); $e = get_option( 'hgp_einstellungen' ); $e['testmodus'] = false; update_option( 'hgp_einstellungen', $e ); delete_option( 'hgt_test_mailfehler' );" );
	mailsLeeren();
} );

// Alle Testanfragen kommen von derselben Adresse: Ratenbegrenzung vor jedem Test zurücksetzen
// (die Begrenzung selbst prüft PHPUnit).
test.beforeEach( () => {
	wpPhp( "global $wpdb; $wpdb->query( \"DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient%hgp\\_rate\\_%'\" );" );
} );

test.describe( 'ohne JavaScript', () => {
	test.use( { javaScriptEnabled: false } );

	test( 'Absenden funktioniert, Bestätigung ohne personenbezogene Daten in der URL', async ( { page } ) => {
		const nachricht = eindeutig( 'Ohne JS gesendet' );
		await page.goto( BASIS + '/kontakt/' );
		await page.getByLabel( 'Name' ).fill( 'Ohne Skript' );
		await page.getByLabel( 'E-Mail-Adresse' ).fill( 'ohne-js@example.org' );
		await page.getByLabel( 'Worum geht es?' ).selectOption( { label: 'Ernährungsberatung' } );
		await page.getByLabel( 'Ihre Nachricht' ).fill( nachricht );
		await page.getByRole( 'button', { name: 'Anfrage senden' } ).click();
		await expect( page ).toHaveURL( /\?anfrage=danke#anfrage$/ );
		expect( page.url() ).not.toContain( 'ohne-js' );
		await expect( page.locator( '.hgp-formular-bestaetigung' ) ).toContainText( 'Vielen Dank' );

		const gespeichert = anfragen().filter( ( a ) => a.nachricht === nachricht );
		expect( gespeichert ).toHaveLength( 1 );
		expect( gespeichert[ 0 ].status ).toBe( 'hgp_offen' );
		const mail = mails().find( ( m ) => m.text.includes( nachricht ) );
		expect( mail.betreff ).toContain( 'Ernährungsberatung' );
	} );

	test( 'Fehler: HTTP 422, Werte bleiben erhalten, kein Cache', async ( { page } ) => {
		const antwort = await page.request.post( BASIS + '/kontakt/', {
			form: { hgp_anfrage: '1', hgp_name: 'Fehler Test', hgp_email: 'keine-adresse', hgp_bezug: 'allgemein', hgp_nachricht: '' },
		} );
		expect( antwort.status() ).toBe( 422 );
		expect( antwort.headers()[ 'cache-control' ] ).toContain( 'no-store' );
		const html = await antwort.text();
		expect( html ).toContain( 'Die Anfrage wurde noch nicht gesendet.' );
		expect( html ).toContain( 'value="Fehler Test"' );
		expect( html ).toContain( 'value="keine-adresse"' );
		expect( html ).toContain( 'aria-invalid="true"' );
	} );
} );

test( 'Mit JavaScript: sofortiges Ausfüllen (wie Autofill) wird regulär angenommen', async ( { page } ) => {
	const nachricht = eindeutig( 'Autofill' );
	await page.goto( BASIS + '/kontakt/' );
	// Alle Felder in einem Zug setzen und sofort absenden – ohne Wartezeit.
	await page.evaluate( ( n ) => {
		const f = document.querySelector( '[data-hgp-formular]' );
		f.hgp_name.value = 'Schnelle Person';
		f.hgp_email.value = 'schnell@example.org';
		f.hgp_telefon.value = '0123 4567';
		f.hgp_nachricht.value = n;
		f.requestSubmit();
	}, nachricht );
	await expect( page ).toHaveURL( /anfrage=danke/ );
	const gespeichert = anfragen().filter( ( a ) => a.nachricht === nachricht );
	expect( gespeichert.map( ( a ) => a.status ) ).toEqual( [ 'hgp_offen' ] );
	expect( mails().filter( ( m ) => m.text.includes( nachricht ) ) ).toHaveLength( 1 );
} );

test( 'Doppelklick und parallele Übermittlungen ergeben genau eine Anfrage und eine E-Mail', async ( { page } ) => {
	const nachricht = eindeutig( 'Doppelt' );
	await page.goto( BASIS + '/kontakt/' );
	await page.getByLabel( 'Name' ).fill( 'Doppel Klick' );
	await page.getByLabel( 'E-Mail-Adresse' ).fill( 'doppel@example.org' );
	await page.getByLabel( 'Ihre Nachricht' ).fill( nachricht );
	await page.getByRole( 'button', { name: 'Anfrage senden' } ).dblclick();
	await expect( page ).toHaveURL( /anfrage=danke/ );

	// Zwei gleichzeitige POSTs mit identischen Daten (z. B. Netzwerk-Wiederholung).
	const daten = { hgp_anfrage: '1', hgp_name: 'Parallel', hgp_email: 'parallel@example.org', hgp_bezug: 'allgemein', hgp_nachricht: nachricht + ' parallel' };
	const antworten = await Promise.all( [ 1, 2, 3 ].map( () => page.request.post( BASIS + '/kontakt/', { form: daten, maxRedirects: 0 } ) ) );
	expect( antworten.map( ( a ) => a.status() ) ).toEqual( [ 303, 303, 303 ] );

	expect( anfragen().filter( ( a ) => a.nachricht === nachricht ) ).toHaveLength( 1 );
	expect( anfragen().filter( ( a ) => a.nachricht === nachricht + ' parallel' ) ).toHaveLength( 1 );
	expect( mails().filter( ( m ) => m.text.includes( nachricht ) ) ).toHaveLength( 2 );
} );

test( 'Formular aus einem veralteten Seiten-Cache sendet erfolgreich (auch nach neuen Schlüsseln)', async ( { page } ) => {
	const schnappschuss = await ( await page.request.get( BASIS + '/kontakt/' ) ).text();
	// Neue Sicherheitsschlüssel: Alle Nonces und Sitzungen von früher werden ungültig.
	wp( 'config shuffle-salts --quiet' );
	await page.route( BASIS + '/kontakt/', ( route ) => ( route.request().method() === 'GET' ? route.fulfill( { body: schnappschuss, contentType: 'text/html' } ) : route.continue() ) );
	const nachricht = eindeutig( 'Aus dem Cache' );
	await page.goto( BASIS + '/kontakt/' );
	await page.getByLabel( 'Name' ).fill( 'Cache Test' );
	await page.getByLabel( 'E-Mail-Adresse' ).fill( 'cache@example.org' );
	await page.getByLabel( 'Ihre Nachricht' ).fill( nachricht );
	await page.getByRole( 'button', { name: 'Anfrage senden' } ).click();
	await expect( page ).toHaveURL( /anfrage=danke/ );
	expect( anfragen().filter( ( a ) => a.nachricht === nachricht ) ).toHaveLength( 1 );
} );

test( 'Fehlerliste erhält den Fokus und ist barrierefrei', async ( { page } ) => {
	await page.goto( BASIS + '/kontakt/' );
	await page.evaluate( () => document.querySelectorAll( '[required]' ).forEach( ( e ) => e.removeAttribute( 'required' ) ) );
	await page.getByRole( 'button', { name: 'Anfrage senden' } ).click();
	await expect( page.locator( '.hgp-fehlerliste' ) ).toBeFocused();
	await expect( page.locator( '.hgp-fehlerliste li' ) ).toHaveCount( 3 );
	await page.locator( '.hgp-fehlerliste a' ).first().click();
	await expect( page.getByLabel( 'Name' ) ).toBeFocused();
	const axe = await new AxeBuilder( { page } ).withTags( [ 'wcag2a', 'wcag2aa', 'wcag21aa', 'wcag22aa' ] ).analyze();
	expect( axe.violations.map( ( v ) => v.id ) ).toEqual( [] );
} );

test( 'Testmodus: Hinweis und Bestätigung mit exaktem Text, keine E-Mail', async ( { page } ) => {
	wpPhp( "$e = get_option( 'hgp_einstellungen' ); $e['testmodus'] = true; update_option( 'hgp_einstellungen', $e );" );
	try {
		const vorher = mails().length;
		await page.goto( BASIS + '/kontakt/' );
		await expect( page.locator( '.hgp-testhinweis' ) ).toHaveText( TEST_HINWEIS );
		await expect( page.locator( '.hgp-testhinweis a' ) ).toHaveCount( 2 );
		const axe = await new AxeBuilder( { page } ).withTags( [ 'wcag2a', 'wcag2aa', 'wcag21aa', 'wcag22aa' ] ).analyze();
		expect( axe.violations.map( ( v ) => v.id ) ).toEqual( [] );

		const nachricht = eindeutig( 'Im Testmodus' );
		await page.getByLabel( 'Name' ).fill( 'Test Person' );
		await page.getByLabel( 'E-Mail-Adresse' ).fill( 'test@example.org' );
		await page.getByLabel( 'Ihre Nachricht' ).fill( nachricht );
		await page.getByRole( 'button', { name: 'Anfrage senden' } ).click();
		await expect( page.locator( '.hgp-formular-bestaetigung p' ).first() ).toHaveText( TEST_BESTAETIGUNG );
		expect( anfragen().filter( ( a ) => a.nachricht === nachricht ).map( ( a ) => a.status ) ).toEqual( [ 'hgp_test' ] );
		expect( mails().length ).toBe( vorher );
	} finally {
		wpPhp( "$e = get_option( 'hgp_einstellungen' ); $e['testmodus'] = false; update_option( 'hgp_einstellungen', $e );" );
	}
} );

test( 'Versandfehler: Anfrage bleibt erhalten, Hinweis und „Erneut senden“', async ( { page } ) => {
	wp( 'option update hgt_test_mailfehler 1' );
	const nachricht = eindeutig( 'Mailfehler' );
	try {
		await page.request.post( BASIS + '/kontakt/', { form: { hgp_anfrage: '1', hgp_name: 'Mail Fehler', hgp_email: 'fehler@example.org', hgp_bezug: 'allgemein', hgp_nachricht: nachricht } } );
	} finally {
		wp( 'option delete hgt_test_mailfehler' );
	}
	await anmelden( page );
	await page.goto( BASIS + '/wp-admin/admin.php?page=hgp-anfragen' );
	await expect( page.locator( '.notice-error' ) ).toContainText( 'nicht per E-Mail zugestellt' );
	await page.locator( '.notice-error a' ).click();
	await page.locator( '.row-title', { hasText: 'Mail Fehler' } ).click();
	await expect( page.getByText( 'Simulierter Versandfehler' ) ).toBeVisible();
	await page.getByRole( 'link', { name: 'Erneut senden' } ).click();
	await expect( page.locator( '.notice-success' ) ).toContainText( 'Erfolgreich gesendet: 1' );
	expect( mails().filter( ( m ) => m.text.includes( nachricht ) ) ).toHaveLength( 1 );
} );

test( 'Verwaltung: ansehen, erledigen, wieder öffnen', async ( { page } ) => {
	await anmelden( page );
	await page.goto( BASIS + '/wp-admin/admin.php?page=hgp-anfragen' );
	await expect( page.locator( '#adminmenu .awaiting-mod' ).first() ).toBeVisible();
	await page.locator( '.row-title', { hasText: 'Ohne Skript' } ).click();
	await expect( page.getByRole( 'heading', { name: 'Anfrage von Ohne Skript' } ) ).toBeVisible();
	await expect( page.getByRole( 'link', { name: 'Per E-Mail antworten' } ) ).toHaveAttribute( 'href', /^mailto:ohne-js@example\.org/ );
	await page.getByRole( 'link', { name: 'Als erledigt markieren' } ).click();
	await expect( page.locator( '.notice-success' ) ).toContainText( 'Als erledigt markiert: 1' );
	await page.goto( BASIS + '/wp-admin/admin.php?page=hgp-anfragen&status=hgp_erledigt' );
	await expect( page.locator( '.row-title', { hasText: 'Ohne Skript' } ) ).toBeVisible();

	// Sammelaktion: wieder öffnen.
	await page.locator( 'input[name="anfragen[]"]' ).first().check();
	await page.locator( '#hgp-sammelaktion' ).selectOption( 'oeffnen' );
	await page.locator( '#hgp-uebernehmen-top' ).click();
	await expect( page.locator( '.notice-success' ) ).toContainText( 'Wieder geöffnet: 1' );
} );

test( 'Zugriffsschutz: keine öffentliche URL, REST-Route oder Suche; nur berechtigte Rollen', async ( { page, browser } ) => {
	const id = wpPhp( "echo get_posts( array( 'post_type' => 'hgp_anfrage', 'post_status' => array( 'hgp_offen', 'hgp_erledigt' ), 'posts_per_page' => 1, 'fields' => 'ids' ) )[0];" );
	expect( ( await page.request.get( `${ BASIS }/wp-json/wp/v2/hgp_anfrage` ) ).status() ).toBe( 404 );
	expect( ( await page.request.get( `${ BASIS }/?post_type=hgp_anfrage&p=${ id }` ) ).status() ).toBe( 404 );
	const suche = await ( await page.request.get( `${ BASIS }/?s=Skript` ) ).text();
	expect( suche ).not.toContain( 'Ohne Skript' );
	const feed = await ( await page.request.get( `${ BASIS }/feed/?post_type=hgp_anfrage` ) ).text();
	expect( feed ).not.toContain( 'Ohne Skript' );

	for ( const [ benutzer, rolle, erlaubt ] of [ [ 'e2e-abo', 'subscriber', false ], [ 'e2e-team', 'hgp_praxisteam', true ] ] ) {
		wp( `user delete ${ benutzer } --yes --quiet 2>/dev/null || true` );
		wp( `user create ${ benutzer } ${ benutzer }@example.org --role=${ rolle } --user_pass=passwort --quiet` );
		const kontext = await browser.newContext();
		const seite = await kontext.newPage();
		await seite.goto( BASIS + '/wp-login.php' );
		await seite.fill( '#user_login', benutzer );
		await seite.fill( '#user_pass', 'passwort' );
		await seite.click( '#wp-submit' );
		await seite.waitForLoadState();
		await seite.goto( BASIS + '/wp-admin/admin.php?page=hgp-anfragen' );
		if ( erlaubt ) {
			await expect( seite.getByRole( 'heading', { name: 'Anfragen', level: 1 } ) ).toBeVisible();
			await seite.goto( BASIS + '/wp-admin/admin.php?page=hgp-praxis' );
			await expect( seite.getByRole( 'heading', { name: 'Praxis – Einstellungen' } ) ).toHaveCount( 0 );
		} else {
			await expect( seite.getByRole( 'heading', { name: 'Anfragen', level: 1 } ) ).toHaveCount( 0 );
		}
		await kontext.close();
		wp( `user delete ${ benutzer } --yes --quiet` );
	}
} );
