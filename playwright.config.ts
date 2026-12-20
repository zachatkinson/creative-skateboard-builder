import { defineConfig, devices } from '@playwright/test';
import { SITE, sites } from './tests/e2e/support/site';
import { answerLocalhost } from './tests/e2e/support/loopback';
import { firefoxHome } from './tests/e2e/support/firefox-home';

// The test's own reads of the site (page.request, request.newContext()) find localhost as the browser does, without
// the system's resolver, which on a loaded Mac answered it after 5 s (#226, D-1600). Every worker loads this file.
answerLocalhost();

/**
 * Three engines at desktop and phone widths, then JavaScript off, fr_CA, right to left and the visual snapshots
 * (docs/AUDIT.md: Browser tests). CI runs every project; `visual` runs only in the Playwright Linux container
 * (`bash tools/visual.sh`, in CI and locally alike), so its baselines stay stable. Locally
 * `npx playwright test --project=chromium-desktop` is enough.
 *
 * fr-ca and rtl send a header the mu-plugin in tests/e2e/mu-plugins/cbuild-e2e-locale.php reads to switch the site's locale for
 * that request alone, so the same specs run in each.
 *
 * Firefox on macOS gets a scratch home of its own lane and worker (tests/e2e/support/firefox-home.ts, D-1527), which
 * the global teardown removes when the run ends (D-2723).
 */
const firefoxLaunchOptions =
	process.platform === 'darwin'
		? {
				env: {
					...process.env,
					CFFIXED_USER_HOME: firefoxHome(
						process.cwd(),
						process.env.CBUILD_PORT || '8898',
						process.env.TEST_PARALLEL_INDEX ?? 'runner'
					),
				},
			}
		: {};

// The shopper's pages, which a tablet's projects run.
const tablet =
	/\/(builder-(without-script|entry|steps|thumbnails|swaps)|shelf-(long|deck-cards|answers)|cart|focus|smoke)\.spec\.ts$/;
const visual = /visual\.spec\.ts$/;

export default defineConfig( {
	testDir: './tests/e2e',
	globalSetup: './tests/e2e/support/global-setup.ts',
	// The lane's Firefox scratch homes, and their macOS ACLs, go when the run ends (D-2723).
	globalTeardown: './tests/e2e/support/global-teardown.ts',
	timeout: 60_000,
	// Never retried: a test that fails once and passes on a second go is flaky, and is fixed or quarantined with an
	// issue the same day (docs/AUDIT.md: Testing).
	retries: 0,
	// One worker a site: each worker's tests reach its own site (tests/e2e/support/site.ts), as they share its state
	// (D-258). One site, and so one worker, but where a CI shard starts more and lists them in CBUILD_E2E_SITES
	// (tools/e2e-sites.sh, D-3766). A spec file stays in one worker, so its serial groups keep their order.
	workers: sites().length,
	reporter: [ [ 'list' ] ],
	outputDir: 'test-results',
	snapshotPathTemplate:
		'{testDir}/__snapshots__/{testFilePath}/{projectName}/{arg}{ext}',
	use: {
		baseURL: SITE,
		screenshot: 'only-on-failure',
		trace: 'retain-on-failure',
	},
	projects: [
		{
			name: 'chromium-desktop',
			testIgnore: visual,
			use: { ...devices[ 'Desktop Chrome' ] },
		},
		{
			name: 'chromium-phone',
			testIgnore: visual,
			use: { ...devices[ 'Pixel 7' ] },
		},
		{
			name: 'webkit-desktop',
			testIgnore: visual,
			use: { ...devices[ 'Desktop Safari' ] },
		},
		{
			name: 'webkit-phone',
			testIgnore: visual,
			use: { ...devices[ 'iPhone 14' ] },
		},
		{
			name: 'firefox-desktop',
			testIgnore: visual,
			use: {
				...devices[ 'Desktop Firefox' ],
				launchOptions: firefoxLaunchOptions,
			},
		},
		{
			name: 'firefox-phone',
			testIgnore: visual,
			use: {
				...devices[ 'Desktop Firefox' ],
				viewport: { width: 412, height: 915 },
				launchOptions: firefoxLaunchOptions,
			},
		},
		// A tablet held upright, 768 to 1023 px (SPEC-CONFIGURATOR: Tablet), on each engine, for the shopper's pages
		// (the spec reviewer's M10 S-a, D-288). The admin's screens are tested at desktop and phone widths.
		{
			name: 'chromium-tablet',
			testMatch: tablet,
			use: {
				...devices[ 'Desktop Chrome' ],
				viewport: { width: 820, height: 1180 },
				hasTouch: true,
			},
		},
		{
			name: 'webkit-tablet',
			testMatch: tablet,
			use: { ...devices[ 'iPad Mini' ] },
		},
		{
			name: 'firefox-tablet',
			testMatch: tablet,
			use: {
				...devices[ 'Desktop Firefox' ],
				viewport: { width: 1000, height: 1280 },
				launchOptions: firefoxLaunchOptions,
			},
		},
		{
			name: 'no-js',
			testIgnore: visual,
			use: { ...devices[ 'Desktop Chrome' ], javaScriptEnabled: false },
		},
		{
			name: 'fr-ca',
			testIgnore: visual,
			use: {
				...devices[ 'Desktop Chrome' ],
				locale: 'fr-CA',
				extraHTTPHeaders: { 'x-cbuild-e2e-locale': 'fr_CA' },
			},
		},
		{
			name: 'rtl',
			testIgnore: visual,
			use: {
				...devices[ 'Desktop Chrome' ],
				locale: 'he-IL',
				extraHTTPHeaders: { 'x-cbuild-e2e-locale': 'he_IL' },
			},
		},
		// Only inside tools/visual.sh's Linux container, which sets CBUILD_VISUAL: the baselines are its fonts' and
		// its Chromium's, so a run on a Mac or on the bare runner would compare against pictures it cannot make (D-162).
		...( '1' === process.env.CBUILD_VISUAL
			? [
					{
						name: 'visual',
						testMatch: visual,
						use: { ...devices[ 'Desktop Chrome' ] },
					},
				]
			: [] ),
	],
} );
