// Abnahmetest auf einer frischen Installation (tools/frische-installation.sh).
import { defineConfig } from '@playwright/test';

export default defineConfig( {
	testDir: '.',
	outputDir: '../../test-results/frisch',
	timeout: 180000,
	workers: 1,
	reporter: [ [ 'list' ] ],
	use: { trace: 'off', locale: 'de-DE' },
} );
