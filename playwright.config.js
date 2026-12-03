import { defineConfig } from '@playwright/test';

export default defineConfig( {
	testDir: 'tests/e2e',
	outputDir: 'test-results',
	timeout: 60000,
	workers: 1,
	reporter: [ [ 'list' ] ],
	use: {
		baseURL: process.env.HGT_BASIS ?? 'http://localhost:8071',
		trace: 'off',
		locale: 'de-DE',
	},
} );
