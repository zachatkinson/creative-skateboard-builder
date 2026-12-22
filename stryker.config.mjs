/**
 * StrykerJS on the plugin's TypeScript, 98 % (docs/AUDIT.md: Mutation testing; D-730): the admin's script (D-086), and the
 * builder's store from milestone 6. tools/mutate-js.sh runs it when assets/src has a file to mutate.
 *
 * @type {import('@stryker-mutator/api/core').PartialStrykerOptions}
 */
export default {
	mutate: [ 'assets/src/**/*.ts', '!assets/src/**/*.d.ts' ],
	testRunner: 'vitest',
	vitest: { configFile: 'vitest.config.mts' },
	reporters: [ 'clear-text', 'progress', 'html' ],
	htmlReporter: { fileName: 'tmp/stryker/index.html' },
	// Read and written only with --incremental (tools/mutate-js.sh, D-465), and kept out of git with tmp/.
	incrementalFile: 'tmp/stryker/incremental.json',
	tempDirName: '.stryker-tmp',
	// What the tests never read is not copied into the sandbox: Composer's packages alone are most of the tree, and
	// PHP_CodeSniffer's HTML fixtures in them drew a warning each (issue #31).
	ignorePatterns: [
		'vendor',
		'tmp',
		'docs/*',
		// But the hooks' reference, which tests/js/motion-names-doc.test.ts reads (D-2434).
		'!docs/HOOKS.md',
		'build',
		'languages',
		'test-results',
		'tools/integration/vendor',
		'tests/Unit',
		'tests/Integration',
		'tests/Benchmark',
		// The fixtures but the presses, which tests/js/press-contract.test.ts reads (S5-2, D-1207, D-1208).
		'tests/Fixtures/*',
		'!tests/Fixtures/presses',
		// And the art's styles, which tests/js/graphic-place.test.ts reads with the server's tests (COH-T-4, D-3106, D-3164).
		'!tests/Fixtures/art-styles.json',
		'tests/Support',
		// The browser tests but their lock, which tests/js/e2e-lock.test.ts imports and runs (D-422, D-426).
		'tests/e2e/*',
		'!tests/e2e/support',
		'tests/e2e/support/*',
		'!tests/e2e/support/lock.ts',
		// And their command line, which tests/js/e2e-cli.test.ts imports (D-575), with the lock it takes.
		'!tests/e2e/support/cli.ts',
		// And the run's sites, which the command line reads and tests/js/e2e-site.test.ts imports (D-3766).
		'!tests/e2e/support/site.ts',
		// And the quiet lock a timed test holds alone, which tests/js/e2e-quiet.test.ts imports (D-3788).
		'!tests/e2e/support/quiet.ts',
		// And the net's rules, which tests/js/e2e-net.test.ts imports (D-4018).
		'!tests/e2e/support/net.ts',
		// And a page read as text, which tests/js/e2e-html.test.ts imports (D-3765, D-3786).
		'!tests/e2e/support/html.ts',
		// And the coverage fixture with its two helpers, which tests/js/e2e-coverage.test.ts imports (W5-cov, D-1241).
		'!tests/e2e/support/coverage.ts',
		'!tests/e2e/support/reached.ts',
		'!tests/e2e/support/source-map.ts',
		// And the lookup of localhost, which tests/js/e2e-loopback.test.ts imports (#226, D-1600).
		'!tests/e2e/support/loopback.ts',
		// And the runner's speed, which tests/js/e2e-runner-speed.test.ts imports (#268, D-2489).
		'!tests/e2e/support/runner-speed.ts',
		// And Firefox's scratch homes, which tests/js/e2e-firefox-home.test.ts imports (D-2720, D-2747).
		'!tests/e2e/support/firefox-home.ts',
		// And the note of the page a failed test was last served, which tests/js/e2e-served.test.ts imports (#292, D-2790).
		'!tests/e2e/support/served.ts',
		// And contrast as the browser tests measure it, with the specs whose copies tests/js/e2e-contrast.test.ts
		// keeps out (ALL-J-3, D-3434).
		'!tests/e2e/support/contrast.ts',
		'!tests/e2e/*.spec.ts',
	],
	thresholds: { high: 100, low: 98, break: 98 },
	coverageAnalysis: 'perTest',
};
