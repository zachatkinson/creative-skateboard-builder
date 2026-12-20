/**
 * The builder's store specs' shared hook and a helper that holds a pick's answer.
 */
import { test, Page } from './test';
import { fixture, ride, mark } from './builder';

/**
 * Pick a deck as `pickDeck` does, its width pressed first where the deck is not listed, for a test that holds the
 * pick's answer on purpose: nothing is waited for past the check.
 *
 * @param page  The page.
 * @param width The deck's width as its name ends.
 */
export async function pickDeckHeld(
	page: Page,
	width: '8.0' | '8.25' | '8.5'
) {
	const radio = page.getByRole( 'radio', {
		name: `Choose Builder test deck ${ width }`,
	} );
	if ( ! ( await radio.isVisible() ) ) {
		await ride( page, `${ '8.0' === width ? '8' : width }″` );
	}
	await radio.check();
}

/** Each test opens the builder's page, its store on, and skips the no-JavaScript project. */
export function beforeEachStoreTest() {
	test.beforeEach( async ( { page }, info ) => {
		test.skip(
			info.project.name === 'no-js',
			'The store needs JavaScript; the tests above run without it.'
		);
		await page.goto( fixture().page );
		await page.waitForLoadState( 'load' );
		await mark( page );
	} );
}
