/**
 * Playwright configuration for end-to-end tests.
 *
 * Runs against the Docker site (`make up`), as the admin user.
 * Start it with `make test.e2e`.
 */
import { defineConfig, devices } from '@playwright/test';

const baseURL = process.env.WP_BASE_URL || 'http://localhost:8000';

export default defineConfig( {
	testDir: 'tests/e2e',
	snapshotPathTemplate: '{testDir}/__screenshots__/{testFilePath}/{arg}{ext}',
	// The classic-theme run writes beside the block-theme run's results, so
	// a failure of either keeps its trace until the next `make test.e2e`.
	outputDir:
		process.env.E2E_THEME === 'classic'
			? 'test-results/classic'
			: 'test-results',
	// The tests share one WordPress site, so they run one at a time.
	fullyParallel: false,
	workers: 1,
	forbidOnly: !! process.env.CI,
	retries: 0,
	reporter: [
		[ 'list' ],
		[ 'html', { open: 'never', outputFolder: 'playwright-report' } ],
	],
	use: {
		baseURL,
		trace: 'retain-on-failure',
		screenshot: 'only-on-failure',
	},
	expect: {
		// Waits for a render (a preview, a diagram, math) get 15 s instead
		// of 5 s: on a loaded machine Mermaid alone can take longer. This
		// only changes how long a wait lasts; no assertion changes and
		// nothing is retried (P4a round 2 ruling).
		timeout: 15000,
		toHaveScreenshot: { maxDiffPixelRatio: 0.01 },
	},
	projects: [
		{
			name: 'setup',
			testMatch: /auth\.setup\.js/,
		},
		{
			name: 'chromium',
			// The classic-theme spec runs only when the classic fixture theme
			// is active (`make test.e2e` sets E2E_THEME=classic for that run).
			testIgnore:
				process.env.E2E_THEME === 'classic'
					? []
					: [ '**/classic-theme.spec.js' ],
			use: {
				...devices[ 'Desktop Chrome' ],
				storageState: 'test-results/.auth/admin.json',
			},
			dependencies: [ 'setup' ],
		},
	],
} );
