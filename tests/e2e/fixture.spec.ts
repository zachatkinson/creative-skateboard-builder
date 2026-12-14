/**
 * The shop's fixture is a reset (the 1.10.0 audit's ALL-M-2, D-3003): what a stopped run leaves on a lane's site is
 * gone once the fixture has run again, as it runs before every run (support/global-setup.ts). A run that is stopped,
 * as verify.sh stops one at its first failure (D-567), skips every `afterAll` and `finally`: a kit's switch stayed
 * off, a part with a fixed SKU stopped the next run, and CI's fresh sites showed none of it.
 *
 * No page is opened: the site is dirtied and read by WP-CLI (fixtures/reset-check.php). Read once, in one project,
 * since the site is the same for all of them.
 */
import { locked, wp } from './support/cli';
import { expect, test } from './support/test';

const CHECK =
	'eval-file wp-content/plugins/creative-skateboard-builder/tests/e2e/fixtures/reset-check.php';

const read = (): Record< string, unknown > =>
	JSON.parse( wp( `${ CHECK } read` ).split( '\n' ).pop() ?? '' );

test( 'the fixture takes off what a stopped run left on its kits, its parts and the options', ( {}, info ) => {
	test.skip(
		'chromium-desktop' !== info.project.name,
		'The site is one for every project: read in chromium-desktop.'
	);
	// The fixture's own run is a minute's work on a loaded machine.
	test.setTimeout( 300_000 );
	const fresh = {
		builder: [
			'_cbuild_slots',
			'_cbuild_rules',
			'_cbuild_presets',
			'_cbuild_assembly',
		],
		three: true,
		fee: '15',
		shop: false,
		notes: [],
		accent: false,
		sku: false,
		left: 0,
		pack: false,
		unlisted: '',
		smoke: '',
		parts: [ 'Smoke test deck', '60', 'publish', '30' ],
	};
	// Whatever the read finds, the fixture runs again, so a failure here leaves the site as the tests expect it.
	try {
		wp( `${ CHECK } dirty` );
		// Read before, so the read is shown to see each thing left. The notes are those two at least: a test
		// before this one may have left its own, which the fixture takes off as well.
		expect( read() ).toEqual( {
			builder: [ ...fresh.builder, '_cbuild_layout', '_cbuild_settings' ],
			three: false,
			fee: '99',
			shop: true,
			notes: expect.arrayContaining( [
				'e2e_swaps_for_cbuild',
				'e2e_theme_mods_for_cbuild',
			] ),
			accent: true,
			sku: true,
			left: 1,
			pack: true,
			unlisted: 'yes',
			smoke: { deck_width: '9.0000' },
			parts: [ 'Smoke test deck renamed', '61', 'draft', '31' ],
		} );
	} finally {
		// As the global setup runs it.
		locked( 'bash tools/e2e-site.sh' );
	}
	expect( read() ).toEqual( fresh );
} );
