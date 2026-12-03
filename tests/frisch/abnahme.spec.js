// Abnahme: ZIPs in frischer Installation, Einrichtung über den Assistenten, Besucheransicht, ohne Plugin, Deinstallation.
//   HGT_BASIS=http://localhost:8171 HGT_WP_PFAD=/home/user/wp-dev/frisch-7.1.5 npx playwright test -c tests/frisch
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { existsSync, readFileSync } from 'node:fs';
import { BASIS, WP_PFAD, anmelden, wp } from '../e2e/hilfen.js';

test.describe.configure( { mode: 'serial' } );

const SEITEN = [ '/', '/angebote/', '/angebote/gesundheitstraining/', '/kurse/', '/ueber-mich/', '/galerie/', '/kontakt/', '/impressum/', '/datenschutz/' ];
const HINWEIS = 'Testbetrieb: Ihre Eingaben werden zu Testzwecken gespeichert, aber nicht per E-Mail versendet. Für eine echte Anfrage nutzen Sie bitte Telefon oder E-Mail.';
const BESTAETIGUNG = 'Testbetrieb: Ihre Eingaben wurden zu Testzwecken gespeichert, aber nicht per E-Mail versendet. Für eine echte Anfrage nutzen Sie bitte Telefon oder E-Mail.';

// PHP-Meldungen aus debug.log. Nicht gezählt: „Deprecated“-Hinweise aus WordPress selbst (z. B. der
// Dashboard-Newsfeed ohne Netzwerkzugang unter PHP 8.3); alles aus Theme und Plugin zählt immer.
function protokoll() {
	const datei = `${ WP_PFAD }/wp-content/debug.log`;
	if ( ! existsSync( datei ) ) {
		return '';
	}
	return readFileSync( datei, 'utf8' ).split( '\n' ).filter( ( z ) => z.trim() && ! ( /PHP Deprecated/.test( z ) && /\/wp-(includes|admin)\//.test( z ) && ! /hundegesundheit/.test( z ) ) ).join( '\n' );
}

function mails() {
	const datei = `${ WP_PFAD }/wp-content/abnahme-mails.log`;
	return existsSync( datei ) ? readFileSync( datei, 'utf8' ).split( '\n' ).filter( Boolean ) : [];
}

async function seitenPruefen( request, { ohnePlugin = false } = {} ) {
	for ( const pfad of SEITEN ) {
		const antwort = await request.get( BASIS + pfad );
		const html = await antwort.text();
		expect( antwort.status(), pfad ).toBe( 200 );
		expect( html, `${ pfad }: leerer Link` ).not.toMatch( /href=""|href="(tel|mailto):"/ );
		if ( ohnePlugin ) {
			expect( html, `${ pfad }: Abschnitt mit Plugin-Daten` ).not.toContain( 'hgt-braucht-praxis' );
		}
	}
}

test( 'Nach der Installation: Beispielinhalte werden angeboten und per Klick angelegt', async ( { page, request } ) => {
	expect( ( await request.get( BASIS + '/' ) ).status() ).toBe( 200 );
	await anmelden( page );
	await page.goto( BASIS + '/wp-admin/plugins.php' );
	const angebot = page.locator( '.hgp-beispiel-angebot' );
	await expect( angebot ).toContainText( 'Willkommen bei Hundegesundheit Praxis' );
	await expect( angebot.getByRole( 'link', { name: /Einrichtung starten/ } ) ).toBeVisible();
	await expect( page.getByText( 'In wenigen Schritten zu Design' ) ).toHaveCount( 0 );
	// Vor dem Klick ist nichts angelegt.
	expect( wp( 'post list --post_type=hgp_angebot --post_status=any --format=count' ) ).toBe( '0' );

	await expect( angebot.getByLabel( 'Beispiel-Startseite als Startseite festlegen' ) ).toBeChecked();
	await angebot.getByRole( 'button', { name: 'Beispielinhalte anlegen' } ).click();
	await expect( page.locator( '.hgp-assistent .notice-success' ) ).toContainText( 'Elemente angelegt', { timeout: 120000 } );
	expect( Number( wp( 'post list --post_type=hgp_angebot --post_status=any --format=count' ) ) ).toBeGreaterThan( 0 );
	expect( wp( 'option get show_on_front' ) ).toBe( 'page' );
	expect( wp( 'option get hgp_beispiele_angebot' ) ).toBe( 'angenommen' );

	// Das Angebot erscheint danach nicht mehr, der Hinweis zur Einrichtung schon.
	await page.goto( BASIS + '/wp-admin/' );
	await expect( page.locator( '.hgp-beispiel-angebot' ) ).toHaveCount( 0 );
	await expect( page.getByRole( 'link', { name: 'Einrichtung starten' } ) ).toBeVisible();
	expect( protokoll() ).toBe( '' );
} );

test( 'Assistent: Design, Name, Kontakt, Testmodus (vorausgewählt)', async ( { page } ) => {
	await anmelden( page );
	await page.goto( BASIS + '/wp-admin/admin.php?page=hgp-einrichtung' );

	await expect( page.locator( '[aria-current="step"]' ) ).toHaveText( 'Design' );
	await page.getByRole( 'radio', { name: /Warm/ } ).check();
	await page.getByRole( 'button', { name: 'Speichern und weiter' } ).click();

	await expect( page.locator( '[aria-current="step"]' ) ).toHaveText( 'Name, Logo und Farben' );
	await page.getByLabel( 'Name der Website' ).fill( 'Praxis Beispiel' );
	await page.getByRole( 'button', { name: 'Speichern und weiter' } ).click();

	await expect( page.locator( '[aria-current="step"]' ) ).toHaveText( 'Kontakt und Arbeitsweise' );
	await expect( page.getByRole( 'radio', { name: /Noch offen/ } ) ).toBeChecked();
	await page.getByLabel( 'Telefon' ).fill( '0123 456789' );
	await page.getByLabel( 'E-Mail-Adresse (öffentlich)' ).fill( 'kontakt@example.org' );
	await page.getByRole( 'button', { name: 'Speichern und weiter' } ).click();

	// Frische Installation: Testmodus ist vorausgewählt.
	await expect( page.locator( '[aria-current="step"]' ) ).toHaveText( 'Anfragen und Testmodus' );
	await expect( page.getByLabel( 'Anfragen nur speichern, nicht per E-Mail versenden' ) ).toBeChecked();
	await page.getByRole( 'button', { name: 'Speichern und weiter' } ).click();

	// Beispielinhalte wurden bereits über das Angebot nach der Aktivierung angelegt.
	await expect( page.locator( '[aria-current="step"]' ) ).toHaveText( 'Beispielinhalte' );
	await expect( page.getByText( 'Alle Beispielinhalte sind vorhanden.' ) ).toBeVisible();
	await page.getByRole( 'button', { name: 'Speichern und weiter' } ).click();

	await expect( page.locator( '[aria-current="step"]' ) ).toHaveText( 'Fertig' );
	expect( wp( 'option get blogname' ) ).toBe( 'Praxis Beispiel' );
	expect( protokoll() ).toBe( '' );
} );

test( 'Besucheransicht: alle Seiten, Design Warm, Testbetrieb im Formular', async ( { page, request } ) => {
	await seitenPruefen( request );

	await page.goto( BASIS + '/' );
	await expect( page.locator( 'header .wp-block-site-title' ).first() ).toHaveText( 'Praxis Beispiel' );
	const schrift = await page.locator( 'h1' ).first().evaluate( ( e ) => getComputedStyle( e ).fontFamily );
	expect( schrift ).toContain( 'Nunito' );
	const axe = await new AxeBuilder( { page } ).withTags( [ 'wcag2a', 'wcag2aa', 'wcag21aa', 'wcag22aa' ] ).analyze();
	expect( axe.violations.map( ( v ) => v.id ) ).toEqual( [] );

	await page.goto( BASIS + '/kontakt/' );
	await expect( page.locator( '.hgp-anfrage' ) ).toContainText( HINWEIS );
	await page.getByLabel( 'Name' ).fill( 'Erika Muster' );
	await page.getByLabel( 'E-Mail-Adresse' ).fill( 'erika@example.org' );
	await page.getByLabel( 'Ihre Nachricht' ).fill( 'Testanfrage aus der Abnahme.' );
	await page.getByRole( 'button', { name: 'Anfrage senden' } ).click();
	await expect( page.locator( '.hgp-anfrage' ) ).toContainText( BESTAETIGUNG );
	expect( mails() ).toEqual( [] );
	expect( wp( 'post list --post_type=hgp_anfrage --post_status=hgp_test --format=count' ) ).toBe( '1' );
	expect( protokoll() ).toBe( '' );
} );

test( 'Ohne Plugin: Seiten bleiben erreichbar, Plugin-Abschnitte verschwinden', async ( { request } ) => {
	wp( 'plugin deactivate hundegesundheit-praxis' );
	try {
		await seitenPruefen( request, { ohnePlugin: true } );
		expect( protokoll() ).toBe( '' );
	} finally {
		wp( 'plugin activate hundegesundheit-praxis' );
	}
} );

test( 'Deinstallation ohne Zustimmung: Inhalte bleiben erhalten', async ( { request } ) => {
	const vorher = wp( 'post list --post_type=hgp_angebot --post_status=any --format=count' );
	expect( Number( vorher ) ).toBeGreaterThan( 0 );
	wp( 'plugin uninstall hundegesundheit-praxis --deactivate' );
	expect( wp( "db query \"SELECT COUNT(*) FROM $(wp db prefix)posts WHERE post_type='hgp_angebot'\" --skip-column-names".replace( '$(wp db prefix)', wp( 'db prefix' ) ) ) ).toBe( vorher );
	expect( wp( 'option get hgp_einstellungen --format=json' ) ).toContain( 'kontakt@example.org' );
	await seitenPruefen( request, { ohnePlugin: true } );
	expect( protokoll() ).toBe( '' );
} );
