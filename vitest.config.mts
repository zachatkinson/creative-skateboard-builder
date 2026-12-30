/**
 * Vitest for the plugin's TypeScript (tests/js), in jsdom (docs/STANDARDS.md: Testing): the admin's script (D-086),
 * and the builder's store and block from milestone 6. The WordPress packages they import are WordPress's at runtime;
 * in tests each is a double in tests/js/support.
 */
import { fileURLToPath } from 'node:url';
import { defineConfig } from 'vitest/config';

export default defineConfig( {
	resolve: {
		alias: Object.fromEntries(
			Object.entries( {
				'@wordpress/interactivity': 'interactivity',
				'@wordpress/blocks': 'editor',
				'@wordpress/element': 'editor',
				'@wordpress/block-editor': 'editor',
				'@wordpress/components': 'editor',
				'@wordpress/url': 'editor',
				'@wordpress/i18n': 'editor',
				'@wordpress/server-side-render': 'server-side-render',
				'@wordpress/api-fetch': 'api-fetch',
			} ).map( ( [ name, file ] ) => [
				name,
				fileURLToPath(
					new URL(
						`./tests/js/support/${ file }.ts`,
						import.meta.url
					)
				),
			] )
		),
	},
	test: {
		include: [ 'tests/js/**/*.test.ts' ],
		environment: 'jsdom',
		// The builder's stylesheet compiled once a run, outside every test's clock, for the tests that read it (D-2795).
		globalSetup: [ './tests/js/support/builder-css-setup.ts' ],
		// Files and tests in a new order each run, so a test that leans on another's leftovers fails at once
		// (#220, D-1204). Vitest prints the order's seed at the top of the run ("Running tests with seed"), and
		// `npm run test:js -- --sequence.seed=<seed>` runs that order again. StrykerJS keeps the written order, so
		// a mutant is killed or not by its own tests alone.
		sequence: { shuffle: undefined === process.env.STRYKER_MUTATOR_WORKER },
		// Each test's spies, stubbed globals and environment variables are put back after it, whether it passed or
		// not, so a failed assertion cannot leave one for the next test the shuffle runs (ALL-L4-1, D-3451).
		restoreMocks: true,
		unstubGlobals: true,
		unstubEnvs: true,
		// A test that ends with no expect() fails, so none passes by asserting nothing (the 1.15.0 audit's T-6,
		// D-4268).
		expect: { requireAssertions: true },
	},
} );
