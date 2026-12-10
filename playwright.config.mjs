import { defineConfig } from '@playwright/test';

export default defineConfig( {
	testDir: './tests/e2e',
	timeout: 90000,
	retries: 0,
	workers: 1,
	fullyParallel: false,
	use: {
		baseURL: process.env.WP_BASE_URL || 'http://localhost:8898',
		launchOptions: {
			executablePath: process.env.CHROME_PATH || '/usr/bin/google-chrome',
			args: [ '--no-sandbox', '--disable-setuid-sandbox' ],
		},
		trace: 'retain-on-failure',
	},
} );
