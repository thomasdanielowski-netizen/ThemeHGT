// Theme ohne Plugin: gespeicherte Seiten und Vorlagen zeigen keine Fehler, keine leeren
// Kontakt-Schaltflächen und keine Abschnitte, die Plugin-Daten bräuchten.
import { test, expect } from '@playwright/test';
import { BASIS, wp, WP_PFAD } from './hilfen.js';
import { readFileSync, writeFileSync, existsSync } from 'node:fs';

test.describe.configure( { mode: 'serial' } );

const SEITEN = [ '/', '/ueber-mich/', '/galerie/', '/kontakt/', '/impressum/', '/datenschutz/', '/?s=hund', '/gibtsnicht/' ];

test( 'Alle Seiten ohne aktives Plugin', async ( { page } ) => {
	const log = `${ WP_PFAD }/wp-content/debug.log`;
	const vorher = existsSync( log ) ? readFileSync( log, 'utf8' ).length : 0;
	wp( 'plugin deactivate hundegesundheit-praxis --quiet' );
	try {
		for ( const pfad of SEITEN ) {
			const antwort = await page.goto( BASIS + pfad );
			expect( antwort.status(), pfad ).toBe( pfad === '/gibtsnicht/' ? 404 : 200 );
			const html = await page.content();
			expect( html, pfad ).not.toMatch( /href=""|href="(tel|mailto):"|<a[^>]*>\s*<\/a>/ );
			expect( html, pfad ).not.toContain( 'hgt-braucht-praxis' );
			expect( html, pfad ).not.toMatch( /wp:hgp\/|Fatal error|Warning:|Notice:/ );
			// Keine Anfrage-Schaltfläche ohne Ziel, keine Navigation zur Angebotsübersicht.
			expect( await page.locator( 'a', { hasText: 'Anfrage stellen' } ).count(), pfad ).toBe( 0 );
			expect( await page.locator( 'nav a', { hasText: 'Angebote' } ).count(), pfad ).toBe( 0 );
		}
		// Kontaktseite: Einleitung bleibt, Formular- und Kontaktbereich entfallen samt Überschrift.
		await page.goto( BASIS + '/kontakt/' );
		await expect( page.getByRole( 'heading', { level: 1 } ) ).toBeVisible();
		await expect( page.getByRole( 'heading', { name: 'Anfrage stellen' } ) ).toHaveCount( 0 );
		await expect( page.getByRole( 'heading', { name: 'Direkter Kontakt' } ) ).toHaveCount( 0 );
	} finally {
		wp( 'plugin activate hundegesundheit-praxis --quiet' );
	}
	const neu = existsSync( log ) ? readFileSync( log, 'utf8' ).slice( vorher ) : '';
	expect( neu.split( '\n' ).filter( ( z ) => /PHP (Warning|Notice|Fatal|Deprecated)/.test( z ) && ! z.includes( 'wp-includes/widgets.php' ) ) ).toEqual( [] );
} );
