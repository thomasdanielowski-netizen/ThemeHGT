// Ladeverhalten: JavaScript nur bei Bedarf, eigenes CSS im Budget, keine Layoutverschiebung durch die Galerie.
import { test, expect } from '@playwright/test';
import { BASIS } from './hilfen.js';

const NUR_NAVIGATION = /script-modules\/(interactivity|block-library\/navigation)\//;

test( 'Seiten ohne Galerie und Formular laden nur die Navigationsmodule', async ( { page } ) => {
	for ( const pfad of [ '/angebote/', '/angebote/gesundheitstraining/', '/kurse/', '/ueber-mich/', '/impressum/' ] ) {
		const skripte = [];
		page.on( 'request', ( r ) => r.resourceType() === 'script' && skripte.push( r.url() ) );
		await page.goto( BASIS + pfad, { waitUntil: 'networkidle' } );
		page.removeAllListeners( 'request' );
		expect( skripte.filter( ( u ) => ! NUR_NAVIGATION.test( u ) ), pfad ).toEqual( [] );
		expect( await page.evaluate( () => !! window.jQuery ), `${ pfad }: kein jQuery` ).toBe( false );
	}
} );

test( 'Eigenes CSS (Theme und Plugin) höchstens 60 KB', async ( { page } ) => {
	let groesse = 0;
	page.on( 'response', async ( r ) => {
		if ( r.request().resourceType() === 'stylesheet' && /hundegesundheit/.test( r.url() ) ) {
			groesse += ( await r.body() ).length;
		}
	} );
	await page.goto( BASIS + '/', { waitUntil: 'networkidle' } );
	expect( groesse ).toBeGreaterThan( 0 );
	expect( groesse ).toBeLessThanOrEqual( 60 * 1024 );
} );

test( 'Galerie: Filter blendet ohne Layoutverschiebung ein', async ( { page } ) => {
	await page.setViewportSize( { width: 412, height: 823 } );
	await page.addInitScript( () => {
		window.hgtCls = 0;
		new PerformanceObserver( ( liste ) => {
			for ( const e of liste.getEntries() ) {
				if ( ! e.hadRecentInput ) {
					window.hgtCls += e.value;
				}
			}
		} ).observe( { type: 'layout-shift', buffered: true } );
	} );
	await page.goto( BASIS + '/galerie/', { waitUntil: 'networkidle' } );
	await expect( page.locator( '.hgp-galerie__filter' ) ).toBeVisible();
	expect( await page.evaluate( () => window.hgtCls ) ).toBeLessThan( 0.05 );
} );
