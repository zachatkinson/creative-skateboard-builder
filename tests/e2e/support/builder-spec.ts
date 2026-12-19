import { fullBuild } from './builds';
import { editKitSettings } from './kit-settings';
import { expect, Page } from './test';
import { fixture, linkTo, heading } from './builder';

/**
 * Spec (configurator): The review and Risers (D-246). "Add risers" sits under the parts when the build has none, and
 * opens the step though nothing asks for it: the same with the script and without it, each project running it once
 * (ALL-J2-2).
 *
 * @param page The page.
 */
export async function addRisersOpensStep( page: Page ): Promise< void > {
	await page.goto(
		linkTo( {
			...fullBuild( {
				wheels: 'builder-test-wheels-52',
				hardware: 'builder-test-bolts-1',
			} ),
			step: 'review',
		} )
	);
	await page.getByRole( 'link', { name: 'Add risers' } ).click();
	await expect( heading( page ) ).toHaveText(
		'Step 4 of 8: Choose your risers'
	);
	await expect(
		page.getByRole( 'radio', { name: 'No risers' } )
	).toBeVisible();
}

/**
 * Sets one key of the builder kit's settings and keeps the rest, and the first time in a run, notes what the key held
 * under an option, so `settingPutBack()` puts that key alone back. A test that kept and put back the whole settings
 * wrote back whatever another worker had set for a moment in between: guide.spec's Help me choose, off, stayed off
 * for every project after (the no-js and fr-ca runs on a9555f3, D-721).
 *
 * @param option The option that notes what the key held.
 * @param key    The key, in `_cbuild_settings`.
 * @param value  Its value, as PHP.
 */
export function settingKept(
	option: string,
	key: string,
	value: string
): void {
	editKitSettings(
		fixture().kit,
		`if ( false === get_option( '${ option }' ) ) { update_option( '${ option }', array( 'had' => array_key_exists( '${ key }', $d ), 'value' => $d['${ key }'] ?? null ) ); } $d['${ key }'] = ${ value };`
	);
}

/**
 * Puts back the one key of the builder kit's settings that `settingKept()` noted, and nothing else.
 *
 * @param option The option that noted what the key held.
 * @param key    The key, in `_cbuild_settings`.
 */
export function settingPutBack( option: string, key: string ): void {
	editKitSettings(
		fixture().kit,
		`$o = get_option( '${ option }' ); if ( is_array( $o ) ) { if ( true === ( $o['had'] ?? false ) ) { $d['${ key }'] = $o['value']; } else { unset( $d['${ key }'] ); } } delete_option( '${ option }' );`
	);
}
