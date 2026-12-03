// Gültigkeit des Blockmarkups: Muster des Themes und Beispielseiten müssen im Editor ohne
// „Unerwarteter oder ungültiger Inhalt“ laden.
import { test, expect } from '@playwright/test';
import { BASIS, anmelden, ungueltigeBloecke } from './hilfen.js';

test( 'Muster und Beispielseiten sind gültiges Blockmarkup', async ( { page } ) => {
	test.setTimeout( 120000 );
	await anmelden( page );
	await page.goto( BASIS + '/wp-admin/post-new.php?post_type=page' );
	await page.waitForFunction( () => window.wp?.blocks?.getBlockTypes?.().length > 50 && window.wp.data.select( 'core/block-editor' ) );

	const muster = await page.evaluate( async () => {
		const liste = await window.wp.apiFetch( { path: '/wp/v2/block-patterns/patterns' } );
		return liste.filter( ( m ) => m.name.startsWith( 'hundegesundheit/' ) ).map( ( m ) => ( { name: m.name, inhalt: m.content } ) );
	} );
	const seiten = await page.evaluate( async () => {
		const liste = await window.wp.apiFetch( { path: '/wp/v2/pages?per_page=50&context=edit&status=publish,draft' } );
		return liste.map( ( s ) => ( { name: 'Seite ' + s.slug, inhalt: s.content.raw } ) );
	} );
	expect( muster.length ).toBeGreaterThan( 5 );

	const befunde = {};
	for ( const eintrag of [ ...muster, ...seiten ] ) {
		const fehler = await ungueltigeBloecke( page, eintrag.inhalt );
		if ( fehler.length ) {
			befunde[ eintrag.name ] = fehler;
		}
	}
	expect( befunde ).toEqual( {} );
} );
