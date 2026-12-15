/**
 * Lighthouse CI on the builder page in wp-env, median of five on the mobile profile (docs/AUDIT.md: Performance; D-344).
 * tools/lhci.sh points it at the shop fixture's builder page, a blank start with its presets and the first step's
 * parts; run alone, it reads the front page. It runs it with minified assets and the shop open, as a shop serves
 * the page (D-032), twice (D-165): on Twenty Twenty-Five, whose own web font moves the page as it arrives, with layout
 * shift a warning; then on Kadence, which uses the system's fonts, with every limit an error, so the gate measures
 * what the builder adds. A third run, on Kadence, opens a build link at its review, with the deck, trucks and wheels
 * drawn as layers (milestone 7's plan: "Lighthouse on the builder page with layers"). A fourth, on Kadence, opens a
 * kit that shows the 3D view first, with every limit an error (PERF-2, D-2038). The theme is asked for by the e2e theme
 * mu-plugin's cookie.
 */
// npm run lhci (tools/lhci.sh) always sets it, to the fixture's builder page on the lane's site: the port's default is
// tools/ports.sh's alone (the 1.11.0 audit's ALL-I-7, D-3353).
const url = process.env.CBUILD_LHCI_URL || '';
const theme = process.env.CBUILD_LHCI_THEME || '';
const shift = 'warn' === process.env.CBUILD_LHCI_SHIFT ? 'warn' : 'error';
// A build link's page says noindex on purpose (D-147), so its SEO score is not asserted.
const seo = 'off' !== process.env.CBUILD_LHCI_SEO;
const name = process.env.CBUILD_LHCI_NAME || theme;

module.exports = {
	ci: {
		collect: {
			url: [ url ],
			// Five, not three (D-344): with three, one slow server answer set the median (#75).
			numberOfRuns: 5,
			settings: {
				preset: 'perf',
				onlyCategories: [ 'performance', 'seo' ],
				chromeFlags: '--no-sandbox --headless=new',
				...( theme
					? {
							extraHeaders: {
								Cookie: `cbuild_e2e_theme=${ theme }`,
							},
						}
					: {} ),
			},
		},
		assert: {
			assertions: {
				'largest-contentful-paint': [
					'error',
					{ maxNumericValue: 2500, aggregationMethod: 'median' },
				],
				'cumulative-layout-shift': [
					shift,
					{ maxNumericValue: 0.1, aggregationMethod: 'median' },
				],
				'total-blocking-time': [
					'error',
					{ maxNumericValue: 200, aggregationMethod: 'median' },
				],
				...( seo
					? {
							'categories:seo': [
								'error',
								{ minScore: 0.9, aggregationMethod: 'median' },
							],
						}
					: {} ),
			},
		},
		upload: {
			target: 'filesystem',
			outputDir: name ? `tmp/lhci/${ name }` : 'tmp/lhci',
		},
	},
};
