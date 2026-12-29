/**
 * What the builder's browser specs share: the fixture's pages and parts, links to a build, the steps' headings and
 * picks, and the kit's and the customer's set-up. builder.spec.ts held all of it beside its 200 tests; split by job into
 * the builder-*.spec.ts files (the 1.11.0 audit's ALL-J-12, D-3439), each takes what it needs from here.
 */
import { builderFixture, partId } from './fixture';
import { kitSettings } from './kit-settings';
import { signedIn } from './login';
import { phpIndexed } from './php';
import { STATE, answerDrawn } from './state';
import {
	test,
	expect,
	answered,
	builderReady,
	inLocale,
	Page,
	type Locator,
} from './test';
import { randomUUID } from 'node:crypto';

export const fixture = builderFixture;

/** A part's ID by its SKU (support/fixture.ts). */
export const id = partId;

/**
 * The builder page's address with a build in it, written as the spec fixes it.
 *
 * @param build The build's parameters, by name under `cbuild`.
 * @param base  The kit's page: the builder's test kit's, unless another is given.
 */
export const linkTo = (
	build: Record< string, string | number >,
	base = fixture().page
): string => {
	const url = new URL( base );
	for ( const [ key, value ] of Object.entries( build ) ) {
		url.searchParams.set( `cbuild[${ key }]`, String( value ) );
	}
	return url.toString();
};

/**
 * The step's heading.
 *
 * @param page The page.
 */
export const heading = ( page: Page ) =>
	page.getByRole( 'heading', { level: 2, name: /^Step \d+ of \d+:/ } );

/**
 * Sends a step's form with its Next button, and waits for the step the server answers with.
 *
 * @param page The page.
 * @param name The button's name, such as "Next: Trucks".
 */
export async function next( page: Page, name: string ) {
	await answered( page, () => page.getByRole( 'button', { name } ).click() );
}

/**
 * Whether the test's project runs the builder's script.
 */
export const scripted = (): boolean =>
	false !== test.info().project.use.javaScriptEnabled;

/**
 * Pick by a card's radio, and with the script on wait for the pick's own answer drawn, so a Next pressed after it
 * meets the step the answer drew: pressed as the answer landed, the bar grew under a slow runner's click and the click
 * missed (#319, D-3206). Each caller gets the wait (the 1.11.0 audit's ALL-J2-1, D-3432). A test that holds the
 * pick's answer on purpose, for Next to overtake, checks the radio itself.
 *
 * @param page  The page.
 * @param radio The card's radio.
 */
export async function pickAnswered(
	page: Page,
	radio: Locator
): Promise< void > {
	if ( ! scripted() ) {
		await radio.check();
		return;
	}
	await answerDrawn( page, () => radio.check() );
}

/**
 * Pick a part on the step shown, by its card's radio. Nothing is picked for the shopper (D-213), so a walk to the
 * review picks each part.
 *
 * @param page The page.
 * @param name The part's product name.
 */
export async function choose( page: Page, name: string ) {
	await pickAnswered(
		page,
		page.getByRole( 'radio', { name: `Choose ${ name }` } )
	);
}

/**
 * Press a width on the deck step, as a shopper does before the decks are listed (D-241), and wait for its decks.
 *
 * @param page  The page.
 * @param width The width as its button says it, such as 8.25″.
 */
export async function ride( page: Page, width: string ) {
	const button = page.locator( '.cbuild-width__option', {
		has: page.locator( '.cbuild-chip__text', {
			// French writes the decimal comma: 8,25″.
			hasText: new RegExp( `^${ width.replace( '.', '[.,]' ) }$` ),
		} ),
	} );
	// Once one is chosen the widths fold behind the line that says it, with Change.
	const chosen = page.locator( '.cbuild-width__chosen' );
	if ( await chosen.isVisible() ) {
		await chosen.click();
	}
	// A width that clears the deck brings the build back to the start, which a page opened past it does not hold, so the
	// store sends the form and the page loads (D-4002, D-4032). The marks below are then the new page's before its
	// store is ready, and a pick in that gap was put back as it hydrated (CI run 51058633745; D-4061): the press waits
	// for its view drawn in place, or for the page it loads to be ready.
	if ( scripted() ) {
		await answerDrawn( page, () => button.click() );
		await builderReady( page );
	} else {
		await button.click();
	}
	await expect( button ).toHaveAttribute( 'aria-pressed', 'true' );
	// The store folds the question at the press (D-356) and keeps its mark until the answer is in. Without JavaScript
	// the page is the server's, with neither the mark nor aria-busy.
	await expect( page.locator( '.cbuild[data-folded]' ) ).toHaveCount( 0 );
	await expect( page.locator( '.cbuild' ) ).not.toHaveAttribute(
		'aria-busy',
		'true'
	);
}

/**
 * The deck step as it opens, with or without JavaScript: the width question alone, no count of decks and no frame round
 * none, then a width pressed and its one deck counted (spec: The deck's width first). One body for both specs that
 * hold it, so the two cannot drift.
 *
 * @param page    The page.
 * @param project The Playwright project, whose language the width is written in.
 */
export async function widthFirst( page: Page, project: string ) {
	await page.goto( fixture().page );
	await expect( page.locator( '.cbuild-width' ) ).toBeVisible();
	await expect( page.locator( '.cbuild-step__fieldset' ) ).toBeHidden();
	await expect( page.locator( '.cbuild-step__count:visible' ) ).toHaveCount(
		0
	);

	await ride( page, inLocale( project, '8.25″' ) );
	await expect( page.locator( '.cbuild-step__fieldset' ) ).toBeVisible();
	// "Showing 1 of 1", in any language.
	await expect(
		page.locator( '.cbuild-step__count:visible' ).first()
	).toHaveText( /1\D+1/ );
}

/**
 * Pick a deck, pressing its width first where the step lists another (D-241).
 *
 * @param page  The page.
 * @param width The deck's width as its name ends: 8.0, 8.25 or 8.5.
 */
export async function pickDeck( page: Page, width: '8.0' | '8.25' | '8.5' ) {
	const radio = page.getByRole( 'radio', {
		name: `Choose Builder test deck ${ width }`,
	} );
	if ( ! ( await radio.isVisible() ) ) {
		await ride( page, `${ '8.0' === width ? '8' : width }″` );
	}
	await pickAnswered( page, radio );
}

/**
 * The build in the page's address, as the server wrote it.
 *
 * @param page The page.
 */
export const build = ( page: Page ): string[] =>
	[ ...new URL( page.url() ).searchParams.keys() ].filter( ( key ) =>
		key.startsWith( 'cbuild[' )
	);

/**
 * Wait for the first deck's pick to be answered, for a test that reads the page the answer drew. A Next pressed
 * before the answer moved it and let go after is the store's to recover (#251), which its own test holds; a test that
 * reads something else waits for the pick's answer drawn before Next (#319, D-3206).
 *
 * @param page The page.
 */
export async function settled( page: Page ): Promise< void > {
	await expect
		.poll( () => build( page ) )
		.toEqual( [ 'cbuild[deck]', 'cbuild[step]', 'cbuild[_width]' ] );
}

/**
 * Whether a request is the state route's.
 *
 * @param url The request's address.
 */
export const isRoute = ( url: URL | string ): boolean =>
	STATE.test( String( url ) );

/**
 * Marks the page, so that a test can tell whether it was loaded again.
 *
 * @param page The page.
 */
export async function mark( page: Page ) {
	await page.evaluate( () => {
		( window as unknown as { cbuildStayed: boolean } ).cbuildStayed = true;
	} );
}

/**
 * Whether the page marked is the one still shown.
 *
 * @param page The page.
 */
export const stayed = ( page: Page ): Promise< boolean > =>
	page.evaluate(
		() =>
			( window as unknown as { cbuildStayed?: boolean } ).cbuildStayed ===
			true
	);

/**
 * Presses a button and waits for the step whose heading it leads to, with JavaScript or without: the store moves the
 * builder without loading the page, and the form loads the next one.
 *
 * @param page   The page.
 * @param name   The button's name, or a pattern where it differs with JavaScript and without.
 * @param titled The heading the step it leads to has.
 */
export async function moveTo(
	page: Page,
	name: string | RegExp,
	titled: RegExp
) {
	// A press while the last step still crosses over is taken (#178, D-566), so the press is not held for it.
	await page.getByRole( 'button', { name, exact: true } ).click();
	await expect( heading( page ) ).toHaveText( titled );
	await expect( page.locator( '.cbuild' ) ).not.toHaveAttribute(
		'aria-busy',
		'true'
	);
}

/**
 * Runs PHP in the browser site, the plugin loaded, with `$cbuild_index`, which saves a part and indexes it again as
 * the fixture does.
 *
 * @param code The PHP.
 */
export function runPhp( code: string ): void {
	// php.ts's own, written once there (TJS-30).
	phpIndexed( code );
}

/**
 * The kit's Ready-build picks on cards and Ratings on cards (D-409), each set as said, or its key taken out with null,
 * as a kit saved before 1.3.0 has it. The kit's other settings are kept.
 *
 * @param picks   Whether a card says the ready builds that pick its part.
 * @param ratings Whether a card shows its part's rating.
 */
export function cardSwitches(
	picks: boolean | null,
	ratings: boolean | null
): void {
	kitSettings( fixture().kit, { picks, ratings } );
}

/**
 * The saved builds customer of a worker: one each where workers run side by side on one site (#308, D-2800). Setting
 * a customer's password signs out every other browser signed in as them, since WordPress's auth cookie holds a piece
 * of the password's hash (`wp_validate_auth_cookie()`), and one worker's builds, cleared and saved by name, were
 * another's to find or lose.
 *
 * @param index The worker's place among those running at once: the running test's by default.
 * @return The customer's login.
 */
export function saver( index = test.info().parallelIndex ): string {
	return `e2e-saver-${ index }`;
}

/**
 * Makes the page's browser the saved builds test's own customer, this worker's (saver()), made on the first run, with
 * a password set for this run alone: no other test signs in as them, so their cart is theirs (#145).
 *
 * @param page The page.
 * @param then PHP of the test's own to run in the same call once the customer is there, as each call costs a WP-CLI
 *             start (D-3762).
 */
export async function customer( page: Page, then = '' ): Promise< void > {
	const index = test.info().parallelIndex;
	const user = saver( index );
	const pass = randomUUID();
	runPhp(
		`$u = get_user_by( 'login', '${ user }' ); if ( ! $u ) { wp_insert_user( array( 'user_login' => '${ user }', 'user_email' => 'shopper+${
			400 + index
		}@example.com', 'user_pass' => '${ pass }', 'role' => 'customer' ) ); } else { wp_set_password( '${ pass }', $u->ID ); } ${ then }`
	);
	expect(
		await signedIn( page, user, pass ),
		'the customer is signed in'
	).toContain( '/my-account/' );
}

/**
 * The PHP that sets a part's own specs to these, or takes them off with null, as the Part specs panel would save them,
 * for runPhp() to run with other code in one call (D-3762).
 *
 * @param sku    The part's SKU.
 * @param values The specs to set.
 */
export function specsCode(
	sku: string,
	values: Record< string, string | null >
): string {
	return `$p = wc_get_product( ${ id( sku ) } ); $s = (array) $p->get_meta( '_cbuild_specs', true ); foreach ( json_decode( '${ JSON.stringify(
		values
	) }', true ) as $k => $v ) { if ( null === $v ) { unset( $s[ $k ] ); } else { $s[ $k ] = $v; } } $p->update_meta_data( '_cbuild_specs', $s ); $cbuild_index( $p );`;
}

/**
 * A part's own specs set to these, or taken off with null, as the Part specs panel would save them.
 *
 * @param sku    The part's SKU.
 * @param values The specs to set.
 */
export function setSpecs(
	sku: string,
	values: Record< string, string | null >
): void {
	runPhp( specsCode( sku, values ) );
}

/**
 * The start's Start from Street, the ready build most specs begin from: one locator, where 13 specs each wrote it
 * (the 1.14.0 audit's TJS-30).
 *
 * @param page The page.
 */
export function startFromStreet( page: Page ): Locator {
	return page
		.locator( '.cbuild-presets' )
		.getByRole( 'button', { name: 'Start from Street' } );
}
