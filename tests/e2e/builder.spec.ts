import { axe } from './support/axe';
import {
	type VariableDeck,
	deleteVariableDeck,
	fullBuild,
	idOf,
	makeVariableDeck,
} from './support/builds';
import { addedToCart } from './support/cart';
import { uncovered } from './support/covers';
import { BUILDER_KIT_PAGE } from './support/fixture';
import { now as pageNow } from './support/held';
import { editKitSettings } from './support/kit-settings';
import { withLook } from './support/look';
import * as runnerSpeed from './support/runner-speed';
import {
	shiftsOf,
	movedSaid,
	recordShifts,
	shiftTotal,
} from './support/shifts';
import { answerDrawn, holdState } from './support/state';
import {
	test,
	expect,
	answered,
	emojiDone,
	inLocale,
	Page,
	type Locator,
	SITE,
} from './support/test';
import {
	fixture,
	id,
	linkTo,
	heading,
	next,
	choose,
	ride,
	pickDeck,
	build,
	settled,
	isRoute,
	mark,
	stayed,
	moveTo,
	runPhp,
	setSpecs,
} from './support/builder';

/** A variable deck of two widths of one look, for a picked deck moved to a new width (#81). */
const LOOK_DECK: VariableDeck = {
	sku: 'builder-test-deck-look',
	name: 'Builder test look deck',
	widths: {
		'8.0': {
			deck_width: '8.0000',
			deck_length: '31.5000',
			hole_pattern: 'new_school',
		},
		'8.5': {
			deck_width: '8.5000',
			deck_length: '32.0000',
			hole_pattern: 'new_school',
		},
	},
};

/**
 * Pick a deck as `pickDeck` does, for a test that holds the pick's answer on purpose: nothing is waited for past the
 * check.
 *
 * @param page  The page.
 * @param width The deck's width as its name ends.
 */
async function pickDeckHeld( page: Page, width: '8.0' | '8.25' | '8.5' ) {
	await page
		.getByRole( 'radio', { name: `Choose Builder test deck ${ width }` } )
		.check();
}

/**
 * Spec (configurator): The review and Risers (D-246). "Add risers" sits under the parts when the build has none, and
 * opens the step though nothing asks for it: the same with the script and without it, each project running it once
 * (ALL-J2-2).
 *
 * @param page The page.
 */
async function addRisersOpensStep( page: Page ): Promise< void > {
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
function settingKept( option: string, key: string, value: string ): void {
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
function settingPutBack( option: string, key: string ): void {
	editKitSettings(
		fixture().kit,
		`$o = get_option( '${ option }' ); if ( is_array( $o ) ) { if ( true === ( $o['had'] ?? false ) ) { $d['${ key }'] = $o['value']; } else { unset( $d['${ key }'] ); } } delete_option( '${ option }' );`
	);
}

/**
 * A part of the test kit made for one test, in a slot's category, or deleted with its SKU.
 *
 * @param sku   Its SKU.
 * @param slot  The slot whose category it is in, or '' to delete it.
 * @param price Its price.
 * @param own   Its specs.
 */
function tempPart(
	sku: string,
	slot: string,
	price = '5',
	own: Record< string, string > = {}
): void {
	if ( '' === slot ) {
		runPhp(
			`$i = wc_get_product_id_by_sku( '${ sku }' ); if ( $i ) { wc_get_product( $i )->delete( true ); }`
		);
		return;
	}
	runPhp(
		`$p = new WC_Product_Simple( wc_get_product_id_by_sku( '${ sku }' ) ); $p->set_name( '${ sku.replace(
			/-/g,
			' '
		) }' ); $p->set_sku( '${ sku }' ); $p->set_regular_price( '${ price }' ); $p->set_status( 'publish' ); $p->set_category_ids( array( get_term_by( 'slug', 'builder-test-${ slot }', 'product_cat' )->term_id ) ); $p->update_meta_data( '_cbuild_specs', json_decode( '${ JSON.stringify(
			own
		) }', true ) ); $cbuild_index( $p );`
	);
}

/**
 * Milestone 6, without JavaScript (spec: The builder, Without JavaScript and Ways in): each step is a GET form whose
 * picks travel in the address, the change panel and the review are steps of their own, and Add to cart posts to
 * WooCommerce's own handler. Every way in lands where the spec says. These run in the no-js project; with
 * JavaScript, the store takes each move through the state route without loading the page (D-148), tested after them.
 */

test.describe( 'The builder without JavaScript', () => {
	test.beforeEach( ( {}, info ) => {
		test.skip(
			info.project.name !== 'no-js',
			'With JavaScript, the store moves the builder: the tests after these.'
		);
	} );

	// #100, F15: without the script nothing is dimmed, Next sends the form, and the server answers as it always has.
	test( 'Next with no pick is not dimmed, sends the form, and the server answers with its error summary', async ( {
		page,
	} ) => {
		await page.goto( fixture().page );
		const button = page
			.locator( '.cbuild' )
			.getByRole( 'button', { name: 'Next: Trucks' } )
			.filter( { visible: true } );
		await expect( button ).not.toHaveAttribute( 'aria-disabled' );
		await next( page, 'Next: Trucks' );
		const summary = page.locator( '.cbuild-errors' );
		await expect( summary ).toBeVisible();
		await expect(
			summary.getByRole( 'link', {
				name: 'Deck: nothing is chosen yet. Choose a part.',
			} )
		).toBeVisible();
		await expect( page ).toHaveTitle( /^Error: Step 1 of 7: Deck - / );
		await expect( page.locator( '.cbuild-bar__missing' ) ).toHaveText( '' );
	} );

	// Milestone 6's audit 29: the assembly switch was a link into a state. It is a button in a GET form, so a crawler
	// never follows it (spec: SEO and sharing), and the review stays where it was. It is on the review (D-271).
	// Spec (configurator): The review and Risers (D-246). "Add risers" sits under the parts when the build has none,
	// and opens the step though nothing asks for it.
	test( 'Add risers at the review opens the risers step for a build that has none', ( {
		page,
	} ) => addRisersOpensStep( page ) );

	test( 'switches assembly with a button in a form, on the review', async ( {
		page,
	} ) => {
		await page.goto(
			linkTo( {
				...fullBuild( {
					wheels: 'builder-test-wheels-52',
					hardware: 'builder-test-bolts-1',
				} ),
				step: 'review',
			} )
		);
		await expect( heading( page ) ).toHaveText(
			'Step 7 of 7: Check your build'
		);
		const assembly = page.locator( '.cbuild-review__assembly' );
		await expect( assembly.locator( 'a' ) ).toHaveCount( 0 );
		const before = ( await assembly.textContent() ) ?? '';
		await assembly.getByRole( 'button' ).click();
		await expect( heading( page ) ).toHaveText(
			'Step 7 of 7: Check your build'
		);
		expect(
			new URL( page.url() ).searchParams.has( 'cbuild[assembly]' )
		).toBe( true );
		await expect( assembly ).not.toHaveText( before );
	} );

	test( 'goes from a blank page to the cart, one GET form a step', async ( {
		page,
	} ) => {
		await page.goto( fixture().page );
		await expect( heading( page ) ).toHaveText(
			'Step 1 of 7: Choose your deck'
		);
		await expect(
			page.getByText( 'Start with a width.', { exact: false } )
		).toBeVisible();
		const decks = page.getByRole( 'radio', {
			name: /^Choose Builder test deck/,
		} );
		// The width first (D-241): no deck is listed until one is pressed, a button of the step's GET form.
		await expect( page.locator( '.cbuild-width__option' ) ).toHaveCount(
			3
		);
		await expect( decks ).toHaveCount( 0 );
		await ride( page, '8″' );
		await expect( heading( page ) ).toHaveText(
			'Step 1 of 7: Choose your deck'
		);
		await expect( decks ).toHaveCount( 1 );
		await expect( decks.and( page.locator( ':checked' ) ) ).toHaveCount(
			0
		);
		await expect(
			page.getByRole( 'radio', { name: 'Choose Builder test deck 8.0' } )
		).toBeEnabled();

		await page
			.getByRole( 'radio', { name: 'Choose Builder test deck 8.0' } )
			.check();
		await next( page, 'Next: Trucks' );
		await expect( heading( page ) ).toHaveText(
			'Step 2 of 7: Choose your trucks'
		);
		// The kit's own setting decides assembly until the shopper changes it, so the address leaves it out. The
		// browser writes what the form sent, the step it was on among it (D-150).
		expect( build( page ) ).toEqual( [
			'cbuild[_on]',
			'cbuild[_width]',
			'cbuild[deck]',
			'cbuild[step]',
		] );
		const trucks = page.getByRole( 'radio', {
			name: 'Choose Builder test trucks 139',
		} );
		// Nothing is picked for the shopper (D-213): the trucks that fit are labelled, not chosen.
		await expect( trucks ).not.toBeChecked();
		await expect(
			page.getByText( 'Recommended for your 8″ deck' )
		).toBeVisible();
		await trucks.check();

		await next( page, 'Next: Wheels' );
		await expect( heading( page ) ).toHaveText(
			'Step 3 of 7: Choose your wheels'
		);
		// Sold out, the part is folded under "Show N sold out" (spec: Only what fits, then the sold-out fold).
		await page.locator( '.cbuild-sold-out summary' ).click();
		await expect(
			page.getByRole( 'radio', {
				name: 'Choose Builder test wheels 56',
			} ),
			'Sold out, so it cannot be picked.'
		).toBeDisabled();
		await page
			.getByRole( 'radio', { name: 'Choose Builder test wheels 58' } )
			.check();
		await next( page, 'Next: Bearings' );
		await expect(
			heading( page ),
			'58 mm wheels want a riser under these trucks, so the risers step appears.'
		).toHaveText( 'Step 4 of 8: Choose your risers' );
		const riser = page.getByRole( 'radio', {
			name: 'Choose Builder test risers 1/4',
		} );
		await expect(
			riser,
			'A riser is recommended, and not picked for the shopper.'
		).not.toBeChecked();
		await expect(
			page.getByRole( 'radio', { name: 'No risers' } )
		).toBeChecked();
		await riser.check();

		await next( page, 'Next: Bearings' );
		await expect( heading( page ) ).toHaveText(
			'Step 5 of 8: Choose your bearings'
		);
		await page
			.getByRole( 'radio', { name: 'Choose Builder test bearings' } )
			.check();
		await next( page, 'Next: Hardware' );
		await page
			.getByRole( 'radio', { name: 'Choose Builder test bolts 1.25' } )
			.check();
		await next( page, 'Next: Grip tape' );
		await page
			.getByRole( 'radio', { name: 'Choose Builder test grip' } )
			.check();
		await next( page, 'Next: Review' );
		await expect( heading( page ) ).toHaveText(
			'Step 8 of 8: Check your build'
		);

		const review = page.locator( '.cbuild-review' );
		await expect(
			review.getByText( 'Builder test deck 8.0' )
		).toBeVisible();
		await expect( review.getByText( 'Two business days' ) ).toBeVisible();
		await expect(
			review.getByText( 'An assembled board comes back as parts.' )
		).toBeVisible();
		await expect(
			review.getByRole( 'link', { name: 'Change trucks' } )
		).toHaveAttribute( 'rel', 'nofollow' );

		// The footer's Add to cart: the review's own gives way to it at every width (P11; spec: The layout, Footer).
		await answered( page, () =>
			page
				.locator( '.cbuild' )
				.getByRole( 'button', { name: 'Add to cart' } )
				.click()
		);
		const cart = await (
			await page.request.get( '/wp-json/wc/store/v1/cart' )
		).json();
		const names = cart.items.map( ( item: { name: string } ) => item.name );
		// Every line, once, and nothing else (ALL-J2-5): a line twice or one more passed arrayContaining.
		expect( [ ...names ].sort() ).toEqual(
			[
				'Builder test kit',
				'Builder test deck 8.0',
				'Builder test trucks 139',
				'Builder test wheels 58',
				'Builder test risers 1/4',
				'Builder test bolts 1.25',
				'Builder test bearings',
				'Builder test grip',
			].sort()
		);
	} );

	test( 'a wider deck opens the change panel as a step, with Use these and Undo as buttons', async ( {
		page,
	} ) => {
		await page.goto(
			linkTo( {
				deck: id( 'builder-test-deck-8-0' ),
				trucks: id( 'builder-test-trucks-139' ),
				step: 'deck',
			} )
		);
		await pickDeck( page, '8.5' );
		await next( page, 'Next: Trucks' );

		const panel = page.locator( '.cbuild-changes' );
		await expect(
			panel.getByRole( 'heading', {
				name: 'This change affects parts you chose',
			} )
		).toBeVisible();
		await expect(
			panel.getByText( 'Trucks: Builder test trucks 139 no longer fits.' )
		).toBeVisible();
		await expect(
			panel.getByText( 'Closest fit: Builder test trucks 149' )
		).toBeVisible();
		await expect( page.locator( '.cbuild-step' ) ).toBeHidden();
		await expect( panel.getByRole( 'link' ) ).toHaveCount( 0 );

		await answered( page, () =>
			panel.getByRole( 'button', { name: 'Use these' } ).click()
		);
		await expect( heading( page ) ).toHaveText(
			'Step 2 of 7: Choose your trucks'
		);
		await expect(
			page.getByRole( 'radio', {
				name: 'Choose Builder test trucks 149',
			} )
		).toBeChecked();
		expect( new URL( page.url() ).searchParams.get( 'cbuild[deck]' ) ).toBe(
			String( id( 'builder-test-deck-8-5' ) )
		);

		await page.goBack();
		await answered( page, () =>
			page
				.locator( '.cbuild-changes' )
				.getByRole( 'button', { name: 'Undo' } )
				.click()
		);
		await expect( heading( page ) ).toHaveText(
			'Step 1 of 7: Choose your deck'
		);
		await expect(
			page.getByRole( 'radio', { name: 'Choose Builder test deck 8.0' } )
		).toBeChecked();
	} );

	// Spec: The deck's width first. The step opens on its question alone: no count of decks, and no frame round none.
	test( 'opens the deck step on the width question alone, with no count until a width is picked', async ( {
		page,
	}, info ) => {
		await expect( page.locator( '.cbuild-width' ) ).toBeVisible();
		await expect( page.locator( '.cbuild-step__fieldset' ) ).toBeHidden();
		await expect(
			page.locator( '.cbuild-step__count:visible' )
		).toHaveCount( 0 );

		await ride( page, inLocale( info.project.name, '8.25″' ) );
		await expect( page.locator( '.cbuild-step__fieldset' ) ).toBeVisible();
		// "Showing 1 of 1", in any language.
		await expect(
			page.locator( '.cbuild-step__count:visible' ).first()
		).toHaveText( /1\D+1/ );
	} );

	test( 'a width pressed lists only its decks and stays on the step, and another width lists its own (D-241)', async ( {
		page,
	} ) => {
		await page.goto( fixture().page );
		const decks = page.getByRole( 'radio', {
			name: /^Choose Builder test deck/,
		} );
		await answered( page, () => ride( page, '8.25″' ) );
		await expect( heading( page ) ).toHaveText(
			'Step 1 of 7: Choose your deck'
		);
		await expect( decks ).toHaveCount( 1 );
		await expect(
			page.getByRole( 'radio', { name: 'Choose Builder test deck 8.25' } )
		).toBeVisible();

		await answered( page, () => ride( page, '8.5″' ) );
		await expect( decks ).toHaveCount( 1 );
		await expect(
			page.getByRole( 'radio', { name: 'Choose Builder test deck 8.5' } )
		).toBeVisible();
		await expect(
			page.locator( '.cbuild-width__option[aria-pressed="true"]' )
		).toHaveCount( 1 );
	} );

	test( "a deck's width stays on the deck step and Next leaves no filter behind", async ( {
		page,
	} ) => {
		await page.goto( fixture().page );
		await answered( page, () => ride( page, '8″' ) );
		await page
			.getByRole( 'radio', { name: 'Choose Builder test deck 8.0' } )
			.check();
		await next( page, 'Next: Trucks' );
		await expect( heading( page ) ).toHaveText(
			'Step 2 of 7: Choose your trucks'
		);
		await expect(
			page.getByRole( 'radio', {
				name: 'Choose Builder test trucks 139',
			} ),
			'nothing is picked for the shopper (D-213)'
		).not.toBeChecked();
		await expect(
			page.locator( 'input[type="hidden"][name="cbuild[_size]"]' ),
			"the trucks' step does not carry the deck's width on"
		).toHaveCount( 0 );
		await expect(
			page
				.getByRole( 'group', { name: 'Axle width' } )
				.getByRole( 'button', { pressed: true } )
		).toHaveCount( 0 );
	} );

	// Its reason is the hidden-parts test's, which reads "Needs ½″ risers…" (ALL-J2-3); this one, the disclosure.
	test( 'parts that do not fit are named under a disclosure, each a link', async ( {
		page,
	} ) => {
		await page.goto( linkTo( { deck: id( 'builder-test-deck-8-5' ) } ) );
		const hidden = page.locator( '.cbuild-hidden' );
		await expect( hidden ).toBeVisible();
		await expect( hidden.locator( 'summary' ) ).toContainText( 'hidden' );
		await hidden.locator( 'summary' ).click();
		await expect( hidden.getByRole( 'link' ).first() ).toBeVisible();
	} );

	test( 'a preset tile starts its build at the review, and one with a sold-out part has no tile, opens by its link, names it and keeps it from the cart', async ( {
		page,
	} ) => {
		await page.goto( fixture().page );
		const tiles = page.locator( '.cbuild-presets' );
		await expect(
			tiles.getByRole( 'heading', { name: 'Start from a ready build' } )
		).toBeVisible();
		// #104 (R1): Cruiser's wheels are sold out, so its tile is left out; the Catalogue check lists it.
		await expect(
			tiles.getByRole( 'button', { name: 'Start from Cruiser' } )
		).toHaveCount( 0 );
		await expect(
			tiles.getByText(
				'Wheels: Builder test wheels 56 is sold out. Choose another part.'
			)
		).toHaveCount( 0 );

		await answered( page, () =>
			tiles.getByRole( 'button', { name: 'Start from Street' } ).click()
		);
		await expect( heading( page ) ).toHaveText(
			'Step 7 of 7: Check your build'
		);
		await expect( page.locator( '.cbuild-errors' ) ).toBeHidden();
		const review = page.locator( '.cbuild-review' );
		// The line's sentence: its Remove assembly button is beside it.
		await expect(
			review.locator( '.cbuild-review__assembly > p' )
		).toHaveText( 'Assembly: $15.00' );
		await expect( review.locator( '.cbuild-review__total' ) ).toHaveText(
			'Total: $182.00'
		);
		// All before Add to cart, in the page's order (spec: Review and add to cart). Save build, from 0.8.0, comes
		// after it for a signed-in customer, and is not what this order is about.
		expect(
			await review.evaluate( ( section ) =>
				[
					...section.querySelectorAll(
						'.cbuild-review__total, button[type="submit"].cbuild-button--primary'
					),
				].map( ( node ) => node.className )
			)
		).toEqual( [
			'cbuild-review__total',
			'cbuild-button cbuild-button--primary',
		] );
		await expect(
			page
				.locator( '.cbuild' )
				.getByRole( 'button', { name: 'Add to cart' } )
		).toBeEnabled();
		expect(
			new URL( page.url() ).searchParams.get( 'cbuild[preset]' )
		).toBe( '0' );
		await expect( page.locator( '.cbuild-presets' ) ).toBeHidden();

		// F6: a link with cbuild[preset] still opens it.
		await page.goto(
			linkTo( {
				...fullBuild( {
					deck: 'builder-test-deck-8-5',
					trucks: 'builder-test-trucks-149',
					wheels: 'builder-test-wheels-56',
					hardware: 'builder-test-bolts-1',
				} ),
				step: 'review',
				preset: 1,
			} )
		);
		await expect( heading( page ) ).toHaveText(
			'Step 7 of 7: Check your build'
		);
		await expect( page.locator( '.cbuild-errors' ) ).toContainText(
			'Wheels: Builder test wheels 56 is sold out. Choose another part.'
		);
		await expect(
			page
				.locator( '.cbuild' )
				.getByRole( 'button', { name: 'Add to cart' } )
		).toBeDisabled();
	} );

	test( "the review holds the build's link to copy, and no button that would do nothing", async ( {
		page,
	} ) => {
		await page.goto( fixture().page );
		await answered( page, () =>
			page
				.locator( '.cbuild-presets' )
				.getByRole( 'button', { name: 'Start from Street' } )
				.click()
		);
		const review = page.locator( '.cbuild-review' );
		const link = review.getByLabel( 'Link to this build' );
		// The page's address, but for the preset it started from: a shared link carries no preset (audit 15).
		const shared = new URL( page.url() );
		shared.searchParams.delete( 'cbuild[preset]' );
		await expect( link ).toHaveValue( shared.toString() );
		await expect( link ).toHaveAttribute( 'readonly', '' );
		await expect(
			review.getByRole( 'button', { name: 'Copy link' } )
		).toBeHidden();
		// The link opens the same build for anyone, signed in or not (P12): a page of this test's own context, so it
		// has the project's options and the fixtures' watch (ALL-M-11), with the session's cookies gone.
		const address = await link.inputValue();
		await page.context().clearCookies();
		const other = await page.context().newPage();
		try {
			await other.goto( address );
			await expect( other.locator( '.cbuild-review' ) ).toBeVisible();
		} finally {
			await other.close();
		}
	} );

	// Audit, spec review S4: the spec's browser test of "the SEO tags on the clean page and on a build link".
	test( 'the clean page is indexable with its own canonical, and a build link is noindex, follow with the clean one', async ( {
		page,
	} ) => {
		const clean = fixture().page;
		const robots = page.locator( 'meta[name="robots"]' );
		const canonical = page.locator( 'link[rel="canonical"]' );

		await page.goto( clean );
		await expect( heading( page ) ).toHaveText(
			'Step 1 of 7: Choose your deck'
		);
		expect(
			( await robots.getAttribute( 'content' ).catch( () => '' ) ) ?? ''
		).not.toContain( 'noindex' );
		await expect( canonical ).toHaveCount( 1 );
		await expect( canonical ).toHaveAttribute( 'href', clean );

		await page.goto(
			linkTo( { deck: id( 'builder-test-deck-8-0' ), step: 'trucks' } )
		);
		await expect( heading( page ) ).toHaveText(
			'Step 2 of 7: Choose your trucks'
		);
		await expect( robots ).toHaveAttribute( 'content', /noindex, follow/ );
		await expect( canonical ).toHaveCount( 1 );
		await expect( canonical ).toHaveAttribute( 'href', clean );
		// The links into states the page holds are nofollow: the done steps and Back.
		const into = page.locator(
			'.cbuild a[href*="cbuild%5B"], .cbuild a[href*="cbuild["]'
		);
		expect( await into.count() ).toBeGreaterThan( 0 );
		for ( const rel of await into.evaluateAll( ( links ) =>
			links.map( ( link ) => link.getAttribute( 'rel' ) ?? '' )
		) ) {
			expect( rel ).toContain( 'nofollow' );
		}
	} );

	test( "the kit's own page shows the same builder", async ( { page } ) => {
		await page.goto( BUILDER_KIT_PAGE );
		await expect( heading( page ) ).toHaveText(
			'Step 1 of 7: Choose your deck'
		);
		await expect( page.locator( '.cbuild-width__option' ) ).toHaveCount(
			3
		);
	} );
} );

// Audit, spec review S2: the roadmap's "every way in built so far" on every engine and width, with JavaScript and
// without. A link is opened with page.goto alone, so the store has nothing to do until the shopper moves.
test.describe( 'Every way in by a link', () => {
	test( 'names each step of the rail with its pick, and links the next once the step has one', async ( {
		page,
	} ) => {
		const rail = page.getByRole( 'navigation', { name: 'Steps' } );
		await page.goto(
			linkTo( { deck: id( 'builder-test-deck-8-0' ), step: 'trucks' } )
		);
		await expect(
			rail.getByRole( 'link', {
				name: 'Deck, done: Builder test deck 8.0',
				exact: true,
			} )
		).toBeVisible();
		await expect(
			rail.locator(
				'[aria-current="step"] .cbuild-progress__label .screen-reader-text'
			)
		).toHaveText( 'Trucks, current step' );
		await expect(
			rail.getByRole( 'link', { name: 'Wheels, to come' } ),
			'no link past a step with no pick'
		).toHaveCount( 0 );

		await page.goto(
			linkTo( {
				deck: id( 'builder-test-deck-8-0' ),
				trucks: id( 'builder-test-trucks-139' ),
				step: 'trucks',
			} )
		);
		await expect(
			rail.getByRole( 'link', { name: 'Wheels, to come', exact: true } ),
			'the next step, one tap away (spec: The step rail)'
		).toHaveAttribute( 'href', /cbuild%5Bstep%5D=wheels/ );
		await expect(
			rail.getByRole( 'link', { name: 'Bearings, to come' } )
		).toHaveCount( 0 );
	} );

	test( 'a card shows its brand, its name and its full price, and once the step has a pick what it changes', async ( {
		page,
	} ) => {
		const card = ( name: string ) =>
			page.locator( '.cbuild-card', {
				has: page.getByRole( 'radio', { name: `Choose ${ name }` } ),
			} );
		await page.goto(
			linkTo( {
				deck: id( 'builder-test-deck-8-0' ),
				trucks: id( 'builder-test-trucks-139' ),
				step: 'wheels',
			} )
		);
		const fresh = card( 'Builder test wheels 54' );
		await expect( fresh.locator( '.cbuild-card__brand' ) ).toHaveText(
			'Northside'
		);
		await expect( fresh.locator( '.cbuild-card__price' ) ).toHaveText(
			'$32.00'
		);
		await expect(
			fresh.locator( '.cbuild-card__delta' ),
			'no change before the step has a pick (D-249)'
		).toBeHidden();
		await expect(
			page.getByRole( 'radio', {
				name: 'Choose Builder test wheels 54',
			} ),
			'the brand is said first of what describes the radio'
		).toHaveAccessibleDescription( /^Northside \$32\.00/ );

		await page.goto(
			linkTo( {
				deck: id( 'builder-test-deck-8-0' ),
				trucks: id( 'builder-test-trucks-139' ),
				wheels: id( 'builder-test-wheels-52' ),
				step: 'wheels',
			} )
		);
		await expect(
			card( 'Builder test wheels 54' ).locator( '.cbuild-card__delta' )
		).toHaveText( '+$2.00 over your pick' );
		await expect(
			card( 'Builder test wheels 52' ).locator( '.cbuild-card__delta' )
		).toHaveText( 'Included' );
	} );

	test( "a deck's link opens on the trucks with the deck picked", async ( {
		page,
	}, info ) => {
		await page.goto( linkTo( { deck: id( 'builder-test-deck-8-5' ) } ) );
		await expect( heading( page ) ).toHaveText(
			'Step 2 of 7: Choose your trucks'
		);
		await expect(
			page.getByRole( 'radio', {
				name: 'Choose Builder test trucks 149',
			} ),
			'Recommended, not picked (D-213).'
		).not.toBeChecked();
		await expect(
			// French writes the width with a decimal comma.
			page.getByText(
				inLocale( info.project.name, 'Recommended for your 8.5″ deck' )
			)
		).toBeVisible();
	} );

	test( 'a build link in any order opens its step, and a part the kit cannot take is named', async ( {
		page,
	} ) => {
		await page.goto(
			linkTo( {
				step: 'review',
				grip: id( 'builder-test-grip' ),
				wheels: id( 'builder-test-wheels-54' ),
				deck: id( 'builder-test-deck-8-25' ),
				trucks: id( 'builder-test-deck-8-0' ),
			} )
		);
		const errors = page.locator( '.cbuild-errors' );
		await expect( errors ).toBeVisible();
		await expect( errors.getByRole( 'link' ).first() ).toBeVisible();
		// The trucks the kit cannot take leave the slot empty, so the link stops at it: nothing is picked for the
		// shopper (D-213), and the trucks that fit the deck are labelled.
		await expect( heading( page ) ).toHaveText(
			'Step 2 of 7: Choose your trucks'
		);
		const fits = page.getByRole( 'radio', {
			name: 'Choose Builder test trucks 144',
		} );
		await expect( fits ).not.toBeChecked();
		await expect(
			page
				.locator( 'li.cbuild-card' )
				.filter( { has: fits } )
				.locator( '.cbuild-card__recommended' ),
			'The trucks that fit the deck are recommended.'
		).toBeVisible();
	} );
} );

test.describe( 'The builder with JavaScript', () => {
	test.beforeEach( async ( { page }, info ) => {
		test.skip(
			info.project.name === 'no-js',
			'The store needs JavaScript; the tests above run without it.'
		);
		await page.goto( fixture().page );
		await page.waitForLoadState( 'load' );
		await mark( page );
	} );

	// Spec: The deck's width first. The step opens on its question alone: no count of decks, and no frame round none.
	test( 'opens the deck step on the width question alone, with no count until a width is picked, with JavaScript', async ( {
		page,
	}, info ) => {
		await page.goto( fixture().page );
		await expect( page.locator( '.cbuild-width' ) ).toBeVisible();
		await expect( page.locator( '.cbuild-step__fieldset' ) ).toBeHidden();
		await expect(
			page.locator( '.cbuild-step__count:visible' )
		).toHaveCount( 0 );

		await ride( page, inLocale( info.project.name, '8.25″' ) );
		await expect( page.locator( '.cbuild-step__fieldset' ) ).toBeVisible();
		// "Showing 1 of 1", in any language.
		await expect(
			page.locator( '.cbuild-step__count:visible' ).first()
		).toHaveText( /1\D+1/ );
	} );
	test( 'moves from step to step without loading the page, and Back and Forward show the steps again', async ( {
		page,
	} ) => {
		await ride( page, '8″' );
		await pickDeck( page, '8.0' );
		// The pick's own answer puts it in the page's address, so that Back comes back to it.
		await expect
			.poll( () => build( page ) )
			.toEqual( [ 'cbuild[deck]', 'cbuild[step]', 'cbuild[_width]' ] );
		await expect( page.locator( '.cbuild' ) ).toHaveAttribute(
			'aria-busy',
			'false'
		);
		await page.getByRole( 'button', { name: 'Next: Trucks' } ).click();
		await expect( heading( page ) ).toHaveText(
			'Step 2 of 7: Choose your trucks'
		);
		expect( await stayed( page ), 'no page was loaded' ).toBe( true );
		expect( build( page ) ).toEqual( [
			'cbuild[deck]',
			'cbuild[step]',
			'cbuild[_width]',
		] );
		await expect(
			page.getByRole( 'radio', {
				name: 'Choose Builder test trucks 139',
			} ),
			'nothing is picked for the shopper (D-213)'
		).not.toBeChecked();

		await page.goBack();
		await expect( heading( page ) ).toHaveText(
			'Step 1 of 7: Choose your deck'
		);
		await expect(
			page.getByRole( 'radio', { name: 'Choose Builder test deck 8.0' } )
		).toBeChecked();
		await page.goForward();
		await expect( heading( page ) ).toHaveText(
			'Step 2 of 7: Choose your trucks'
		);
		expect( await stayed( page ) ).toBe( true );

		await page
			// The bar's Back, named for the step it goes to; the panel's head has Back to the shop before it.
			.getByRole( 'link', { name: /^Back: / } )
			.click();
		await expect( heading( page ) ).toHaveText(
			'Step 1 of 7: Choose your deck'
		);
		expect( await stayed( page ) ).toBe( true );
	} );

	// Audit 22, milestone 6: the roadmap's "Back, Forward and reload"; SPEC History: a reload opens the same step.
	test( 'a reload at a step the store reached opens the same step with the same picks', async ( {
		page,
	} ) => {
		await ride( page, '8″' );
		await pickDeck( page, '8.0' );
		// As a shopper would, Next is pressed once the pick's answer has redrawn the bar: pressed as it landed, the
		// bar grew under a slow runner's click and the click missed.
		await expect
			.poll( () => build( page ) )
			.toEqual( [ 'cbuild[deck]', 'cbuild[step]', 'cbuild[_width]' ] );
		await page.getByRole( 'button', { name: 'Next: Trucks' } ).click();
		await expect( heading( page ) ).toHaveText(
			'Step 2 of 7: Choose your trucks'
		);
		expect( await stayed( page ), 'the store moved' ).toBe( true );
		const address = page.url();

		await page.reload();
		await page.waitForLoadState( 'load' );
		expect( await stayed( page ), 'the page was loaded again' ).toBe(
			false
		);
		expect( page.url() ).toBe( address );
		await expect( heading( page ) ).toHaveText(
			'Step 2 of 7: Choose your trucks'
		);
		await expect(
			page.getByRole( 'radio', {
				name: 'Choose Builder test trucks 139',
			} ),
			'nothing is picked for the shopper (D-213)'
		).not.toBeChecked();

		// The store takes over the reloaded page: Back is drawn, not loaded, and the deck is still picked.
		await mark( page );
		await page
			// The bar's Back, named for the step it goes to; the panel's head has Back to the shop before it.
			.getByRole( 'link', { name: /^Back: / } )
			.click();
		await expect( heading( page ) ).toHaveText(
			'Step 1 of 7: Choose your deck'
		);
		await expect(
			page.getByRole( 'radio', { name: 'Choose Builder test deck 8.0' } )
		).toBeChecked();
		expect( await stayed( page ) ).toBe( true );
	} );

	test( "describes each card's radio by the rest of its card, on a step the store drew (Accessibility)", async ( {
		page,
	} ) => {
		await ride( page, '8″' );
		await expect(
			page.getByRole( 'radio', { name: 'Choose Builder test deck 8.0' } ),
			'its brand, then its full price, with no change before a pick (D-249, D-273)'
		).toHaveAccessibleDescription( /^Northside \$60\.00/ );
		await pickDeck( page, '8.0' );
		await page.getByRole( 'button', { name: 'Next: Trucks' } ).click();
		await expect( heading( page ) ).toHaveText(
			'Step 2 of 7: Choose your trucks'
		);
		expect( await stayed( page ), 'the store drew the step' ).toBe( true );
		await expect(
			page.getByRole( 'radio', {
				name: 'Choose Builder test trucks 139',
			} )
		).toHaveAccessibleDescription(
			/Fits your 8(\.0)?″ deck.*Recommended for your 8(\.0)?″ deck/
		);
	} );

	test( 'asks the route once for picks made in quick succession, and paints each pick before it answers', async ( {
		page,
	} ) => {
		// Two parts in one list: the wheels on an 8″ deck and its trucks, since the deck step lists one width (D-241).
		await page.goto(
			linkTo( {
				deck: id( 'builder-test-deck-8-0' ),
				trucks: id( 'builder-test-trucks-139' ),
				step: 'wheels',
			} )
		);
		await page.waitForLoadState( 'load' );
		await mark( page );
		const asked: URL[] = [];
		page.on( 'request', ( request ) => {
			if ( isRoute( request.url() ) ) {
				asked.push( new URL( request.url() ) );
			}
		} );
		const release = await holdState( page );
		const first = page.getByRole( 'radio', {
			name: 'Choose Builder test wheels 52',
		} );
		const second = page.getByRole( 'radio', {
			name: 'Choose Builder test wheels 54',
		} );
		// Both picks in one task, as a quick shopper's land inside the store's wait: two checks from the test can fall
		// further apart than that on a slow runner, and the store rightly asks twice (CI run 43417214571, webkit-phone).
		await page.evaluate(
			( values ) => {
				for ( const value of values ) {
					document
						.querySelector< HTMLInputElement >(
							`.cbuild input[type="radio"][value="${ value }"]`
						)
						?.click();
				}
			},
			[ id( 'builder-test-wheels-52' ), id( 'builder-test-wheels-54' ) ]
		);
		await expect( first ).not.toBeChecked();
		await expect(
			second,
			'painted while the route has not answered'
		).toBeChecked();
		await expect( page.locator( '.cbuild' ) ).toHaveAttribute(
			'aria-busy',
			'true'
		);
		await expect.poll( () => asked.length ).toBe( 1 );
		release();
		await expect( page.locator( '.cbuild' ) ).toHaveAttribute(
			'aria-busy',
			'false'
		);
		// What the store asks once the answer is shown, ahead of a press of the lit Next (D-355), is no pick's.
		expect(
			asked.filter(
				( url ) => 'wheels' === url.searchParams.get( 'cbuild[step]' )
			)
		).toHaveLength( 1 );
		expect( asked[ 0 ]!.searchParams.get( 'cbuild[wheels]' ) ).toBe(
			String( id( 'builder-test-wheels-54' ) )
		);
		expect( asked[ 0 ]!.searchParams.get( 'cbuild[step]' ) ).toBe(
			'wheels'
		);
		await expect( second ).toBeChecked();
		expect(
			new URL( page.url() ).searchParams.get( 'cbuild[wheels]' )
		).toBe( String( id( 'builder-test-wheels-54' ) ) );
		expect( await stayed( page ) ).toBe( true );
	} );

	test( 'shows the pending state only once an answer has kept the shopper waiting 300 ms (Resilience)', async ( {
		page,
	} ) => {
		await ride( page, '8″' );
		const release = await holdState( page );
		const total = page.locator( '.cbuild-bar__amount' );
		const deck = page.getByRole( 'radio', {
			name: 'Choose Builder test deck 8.0',
		} );
		await expect( deck ).toBeVisible();
		// Picked and read in the page, so that the test's own round trips do not move the moments: a slow runner's
		// took longer than 300 ms between a check() and the first reading, which then saw the pending state.
		// Dimmed in the muted colour, which keeps its contrast, not by an opacity (ALL-G-7, D-2418): the amount's own
		// words, read against a probe in the muted colour beside them.
		const seen = await deck.evaluate( ( input, selector ) => {
			const element = document.querySelector( selector );
			const words = element?.firstElementChild;
			const probe = document.createElement( 'span' );
			probe.style.color = 'var(--cbuild-muted)';
			element?.append( probe );
			const rest = words ? getComputedStyle( words ).color : '';
			const muted = getComputedStyle( probe ).color;
			const look = () =>
				words && element
					? [
							getComputedStyle( words ).color === rest
								? 'rest'
								: '',
							getComputedStyle( words ).color === muted
								? 'muted'
								: '',
							getComputedStyle( element ).opacity,
						].join( ' ' )
					: '';
			const at = ( ms: number ) =>
				new Promise< string >( ( done ) =>
					setTimeout( () => done( look() ), ms )
				);
			( input as HTMLInputElement ).click();
			return Promise.all( [ at( 50 ), at( 600 ) ] ).finally( () =>
				probe.remove()
			);
		}, '.cbuild-bar__amount' );
		release();
		expect( seen, 'no flicker for a quick answer, then dimmed' ).toEqual( [
			'rest  1',
			' muted 1',
		] );
		await expect( page.locator( '.cbuild' ) ).toHaveAttribute(
			'aria-busy',
			'false'
		);
		await expect( total ).toHaveCSS( 'opacity', '1' );
	} );

	test( 'gives the route 10 s to answer, then stops waiting, keeps the step and says the answer did not come (D-364)', async ( {
		page,
	} ) => {
		test.slow();
		await ride( page, '8″' );
		const release = await holdState( page );
		const deck = page.getByRole( 'radio', {
			name: 'Choose Builder test deck 8.0',
		} );
		const asked = Date.now();
		await deck.check();
		const builder = page.locator( '.cbuild' );
		await expect( builder ).toHaveAttribute( 'aria-busy', 'true' );
		// In English in every project, fr-ca's included: french.spec.ts reads it in French.
		const late = 'The shop did not answer in time. Try again in a moment.';
		await expect( page.locator( '.cbuild__limited' ) ).toHaveText( late, {
			timeout: 20000,
		} );
		expect(
			Date.now() - asked,
			'not before the limit'
		).toBeGreaterThanOrEqual( 10000 );
		await expect( page.locator( '.cbuild__status' ) ).toHaveText( late );
		await expect( builder ).toHaveAttribute( 'aria-busy', 'false' );
		await expect( deck, 'the step keeps what it shows' ).toBeChecked();
		expect(
			await page.evaluate( () => document.getAnimations().length ),
			'no moment plays'
		).toBe( 0 );
		expect( await stayed( page ), 'no page was loaded' ).toBe( true );
		// The auditor's M12 minor 7: axe on the state D-364 added, the limit said after a pick.
		await axe( page, 'the 10 s limit said after a pick', '.cbuild' );
		release();
		await page.unroute( isRoute );
		// Asked again, the answer comes and the line goes.
		await page.getByRole( 'button', { name: 'Next: Trucks' } ).click();
		await expect( heading( page ) ).toHaveText(
			'Step 2 of 7: Choose your trucks'
		);
		await expect( page.locator( '.cbuild__limited' ) ).toBeHidden();
	} );

	// The auditor's second pass on M12, should-fix 3: a width press the limit stopped kept its fold, and only Change
	// asked the question again (D-364).
	test( 'asks the width question again, its options in view, when a width press hits the rate limit', async ( {
		page,
	} ) => {
		const limit = 'Too many requests. Try again in 20 seconds.';
		await page.route( isRoute, ( route ) =>
			route.fulfill( {
				status: 429,
				contentType: 'application/json',
				body: JSON.stringify( {
					code: 'cbuild_rate_limited',
					message: limit,
				} ),
			} )
		);
		const options = page.locator( '.cbuild-width__option' );
		const button = options.filter( {
			has: page.locator( '.cbuild-chip__text', { hasText: /^8″$/ } ),
		} );
		await button.click();
		await expect( page.locator( '.cbuild__limited' ) ).toHaveText( limit );
		await expect( page.locator( '.cbuild__status' ) ).toHaveText( limit );
		await expect( page.locator( '.cbuild[data-folded]' ) ).toHaveCount( 0 );
		await expect( page.locator( '.cbuild-width__chosen' ) ).toBeHidden();
		for ( const option of await options.all() ) {
			await expect( option ).toBeVisible();
			await expect( option ).toHaveAttribute( 'aria-pressed', 'false' );
		}
		await expect( button, 'focus on the width pressed' ).toBeFocused();
		expect( await stayed( page ), 'no page was loaded' ).toBe( true );
		// The auditor's M12 minor 7: axe on the question asked again, with the rate limit's words (D-364).
		await axe(
			page,
			'a width press stopped by the rate limit, the question open again',
			'.cbuild'
		);
		// Pressed again once the limit is past, the width lists its decks.
		await page.unroute( isRoute );
		await button.click();
		await expect( button ).toHaveAttribute( 'aria-pressed', 'true' );
		await expect(
			page.getByRole( 'radio', { name: /^Choose Builder test deck/ } )
		).toHaveCount( 1 );
		await expect( page.locator( '.cbuild__limited' ) ).toBeHidden();
	} );

	// The auditor's M12 minor 7: axe on the other two of D-364's states, the 10 s limit after a width press, with the
	// question open again, and the rate limit after a pick.
	test( 'passes axe on the 10 s limit after a width press and the rate limit after a pick (D-364)', async ( {
		page,
	} ) => {
		test.slow();
		const release = await holdState( page );
		const button = page.locator( '.cbuild-width__option', {
			has: page.locator( '.cbuild-chip__text', { hasText: /^8″$/ } ),
		} );
		await button.click();
		// In English in every project, fr-ca's included: french.spec.ts reads it in French.
		const late = 'The shop did not answer in time. Try again in a moment.';
		await expect( page.locator( '.cbuild__limited' ) ).toHaveText( late, {
			timeout: 20000,
		} );
		await expect( page.locator( '.cbuild' ) ).toHaveAttribute(
			'aria-busy',
			'false'
		);
		await expect( page.locator( '.cbuild-width__chosen' ) ).toBeHidden();
		await expect( button ).toHaveAttribute( 'aria-pressed', 'false' );
		await expect( button, 'focus on the width pressed' ).toBeFocused();
		await axe(
			page,
			'the 10 s limit after a width press, the question open again',
			'.cbuild'
		);
		release();
		await page.unroute( isRoute );

		await ride( page, '8″' );
		const limit = 'Too many requests. Try again in 20 seconds.';
		await page.route( isRoute, ( route ) =>
			route.fulfill( {
				status: 429,
				contentType: 'application/json',
				body: JSON.stringify( {
					code: 'cbuild_rate_limited',
					message: limit,
				} ),
			} )
		);
		const deck = page.getByRole( 'radio', {
			name: 'Choose Builder test deck 8.0',
		} );
		await deck.check();
		await expect( page.locator( '.cbuild__limited' ) ).toHaveText( limit );
		await expect( page.locator( '.cbuild' ) ).toHaveAttribute(
			'aria-busy',
			'false'
		);
		await expect( deck, 'the step keeps what it shows' ).toBeChecked();
		await axe( page, 'the rate limit said after a pick', '.cbuild' );
		expect( await stayed( page ), 'no page was loaded' ).toBe( true );
	} );

	test( 'sends the form when the state route fails, the server shows the next step, and the build still reaches the cart', async ( {
		page,
	} ) => {
		await ride( page, '8″' );
		await page.route( isRoute, ( route ) => route.abort() );
		await pickDeckHeld( page, '8.0' );
		await answered( page, () =>
			page.getByRole( 'button', { name: 'Next: Trucks' } ).click()
		);
		await expect( heading( page ) ).toHaveText(
			'Step 2 of 7: Choose your trucks'
		);
		expect(
			await stayed( page ),
			'the page was loaded, as without JavaScript'
		).toBe( false );
		expect( build( page ) ).toEqual( [
			'cbuild[_on]',
			'cbuild[_width]',
			'cbuild[deck]',
			'cbuild[step]',
		] );

		// Audit, spec review S3: the roadmap's "the state route forced to fail, and the build still finishes".
		await choose( page, 'Builder test trucks 139' );
		await next( page, 'Next: Wheels' );
		await choose( page, 'Builder test wheels 58' );
		await next( page, 'Next: Bearings' );
		await expect( heading( page ) ).toHaveText(
			'Step 4 of 8: Choose your risers'
		);
		await choose( page, 'Builder test risers 1/4' );
		await next( page, 'Next: Bearings' );
		await choose( page, 'Builder test bearings' );
		await next( page, 'Next: Hardware' );
		await choose( page, 'Builder test bolts 1.25' );
		await next( page, 'Next: Grip tape' );
		await choose( page, 'Builder test grip' );
		await next( page, 'Next: Review' );
		await expect( heading( page ) ).toHaveText(
			'Step 8 of 8: Check your build'
		);
		// The review's own, or the phone bar's where the review's is hidden: one at each width (P11). The add's own
		// answer, then the cart, not a 5 s poll (#225).
		// Every line, once, and nothing else (ALL-J2-5): a line twice or one more passed arrayContaining.
		const lines = await addedToCart( page, () =>
			page
				.locator( '.cbuild' )
				.getByRole( 'button', { name: 'Add to cart' } )
				.click()
		);
		expect( [ ...lines ].sort() ).toEqual(
			[
				'Builder test kit',
				'Builder test deck 8.0',
				'Builder test trucks 139',
				'Builder test wheels 58',
				'Builder test risers 1/4',
				'Builder test bearings',
				'Builder test bolts 1.25',
				'Builder test grip',
			].sort()
		);
	} );

	test( "puts focus on each new step's heading, says the step in the title, and says each pick once", async ( {
		page,
	} ) => {
		const status = page.locator( '.cbuild' ).getByRole( 'status' );
		await expect( status ).toHaveText( '' );
		await ride( page, '8.25″' );
		await pickDeck( page, '8.25' );
		await expect(
			status,
			'the build and its total, after the pick'
		).toContainText( 'Total:' );
		await expect(
			page,
			'the page keeps its own title after a pick'
		).toHaveTitle( /^Build a complete/ );

		await page.getByRole( 'button', { name: 'Next: Trucks' } ).click();
		await expect( heading( page ) ).toHaveText(
			'Step 2 of 7: Choose your trucks'
		);
		await expect( heading( page ) ).toBeFocused();
		await expect( page ).toHaveTitle( /^Step 2 of 7: Trucks - / );
		await expect(
			status,
			'the heading is read; the region says nothing'
		).toHaveText( '' );

		await page.goBack();
		await expect( heading( page ) ).toBeFocused();
		await expect( page ).toHaveTitle( /^Step 1 of 7: Deck - / );
	} );

	// #251: a press on Next that goes down before the pick's answer and comes up after it, before the frame in which
	// the store scrolls Next back under the pointer (CI runs 47686251976 and 47707507023, Firefox on a phone). The
	// answer folds the widths and brings the picture in at a phone's width, so the step's end, and the bar's Next with
	// it, move; the browser sends the click to the ancestor the press and its release share, and the store gives Next
	// its press. The page's frames are held from the press to its release, so the release lands in that window every
	// run, and the browser's scroll anchoring, which WebKit's older versions lack, is off. From 1.10.0 the stage takes
	// its strip at the pick's press (D-3150), so the answer no longer grows it: the answer here brings a lead of a few
	// lines above the cards, which moves the step's end as the stage did.
	test( "moves on with a Next pressed before the pick's answer moved it and let go after", async ( {
		page,
	} ) => {
		await page.setViewportSize( { width: 390, height: 844 } );
		await ride( page, '8.25″' );
		let release: () => void = () => undefined;
		const held = new Promise< void >( ( done ) => {
			release = done;
		} );
		await page.route( isRoute, async ( route ) => {
			await held;
			const answer = await route.fetch().catch( () => null );
			if ( ! answer ) {
				await route.abort( 'failed' ).catch( () => undefined );
				return;
			}
			const json = ( await answer.json() ) as {
				view?: { step?: { hasLead?: boolean; lead?: string } };
			};
			if ( json.view?.step ) {
				json.view.step.hasLead = true;
				json.view.step.lead = 'A lead the answer brings. '.repeat( 12 );
			}
			await route
				.fulfill( { response: answer, json } )
				.catch( () => undefined );
		} );
		await page
			.getByRole( 'radio', { name: 'Choose Builder test deck 8.25' } )
			.check();
		await page.evaluate( () => {
			document.documentElement.style.overflowAnchor = 'none';
			window.scrollTo( 0, document.documentElement.scrollHeight );
		} );
		const onward = page.getByRole( 'button', { name: 'Next: Trucks' } );
		const box = ( await onward.boundingBox() )!;
		const x = box.x + box.width / 2;
		const y = box.y + box.height / 2;
		await page.mouse.move( x, y );
		await page.evaluate( () => {
			const frames: FrameRequestCallback[] = [];
			const own = window.requestAnimationFrame.bind( window );
			window.requestAnimationFrame = ( frame ) => frames.push( frame );
			( window as { framesBack?: () => void } ).framesBack = () => {
				window.requestAnimationFrame = own;
				frames.forEach( ( frame ) => own( frame ) );
			};
		} );
		await page.mouse.down();
		release();
		await settled( page );
		expect(
			await onward.evaluate(
				( button, [ left, top ] ) =>
					button.contains( document.elementFromPoint( left!, top! ) ),
				[ x, y ]
			),
			'the answer moved Next from under the pointer'
		).toBe( false );
		await page.mouse.up();
		await page.evaluate( () =>
			( window as { framesBack?: () => void } ).framesBack?.()
		);
		await expect( heading( page ) ).toHaveText(
			'Step 2 of 7: Choose your trucks'
		);
	} );

	// Found comparing the builder with the prototype: a block theme draws an outline on anything in focus, and the
	// heading the builder moves focus to, a place to read from and no control, was boxed after a mouse press.
	test( 'draws no ring on the heading it moves focus to after a press, on a block theme', async ( {
		page,
		context,
	} ) => {
		await withLook( context, { theme: 'twentytwentyfive' } );
		await ride( page, '8.25″' );
		// The pick's answer drawn before Next, as the ring is what this test reads: on webkit-phone in CI the answer
		// landed inside Playwright's click and Next's press came to nothing (#319, D-3206). A press across an answer is
		// the test of #251's own.
		await pickDeck( page, '8.25' );
		await page.getByRole( 'button', { name: 'Next: Trucks' } ).click();
		await expect( heading( page ) ).toBeFocused();
		expect(
			await heading( page ).evaluate(
				( element ) => getComputedStyle( element ).outlineStyle
			),
			'the heading in focus'
		).toBe( 'none' );
	} );

	test( "swaps the deck's layer in place on a pick, says the build once, and shows a labelled photo for a part with no layer image (D-195)", async ( {
		page,
	} ) => {
		const picture = page.locator( '#cbuild-picture' );
		// The underside's deck: the top has a deck layer of its own (#46).
		const deck = picture.locator(
			'.cbuild-board:not(.cbuild-board--top) .cbuild-board__layer--deck'
		);
		const status = page.locator( '.cbuild' ).getByRole( 'status' );
		const boxed = picture
			.locator( '.cbuild-picture__item' )
			.filter( { hasText: 'Deck: ' } );
		await pickDeck( page, '8.0' );
		await expect( deck ).toHaveCount( 1 );
		await expect( deck.locator( 'img' ) ).toHaveAttribute(
			'src',
			/builder-test-deck-8-0-layer/
		);
		await expect( deck.locator( 'img' ) ).toHaveAttribute(
			'fetchpriority',
			'high'
		);
		await expect(
			deck.locator( 'source[type="image/avif"]' )
		).toHaveAttribute( 'srcset', / 407w$/ );
		await expect( boxed ).toHaveCount( 1 );
		await expect(
			boxed,
			'the deck is drawn, so its labelled photo is not shown'
		).toBeHidden();
		await deck.evaluate( ( element ) => {
			( element as HTMLElement & { kept?: boolean } ).kept = true;
		} );

		await pickDeck( page, '8.5' );
		await expect( deck.locator( 'img' ) ).toHaveAttribute(
			'src',
			/builder-test-deck-8-5-layer/
		);
		expect(
			await deck.evaluate(
				( element ) =>
					( element as HTMLElement & { kept?: boolean } ).kept ===
					true
			),
			'the same layer, swapped in place'
		).toBe( true );
		await expect( status ).toContainText( 'Builder test deck 8.5' );
		expect(
			( await status.textContent() )?.split( 'The build so far' ).length,
			'the build said once'
		).toBe( 2 );

		await ride( page, '8.25″' );
		await pickDeck( page, '8.25' );
		await expect(
			deck,
			'the 8.25 in deck has no layer image; the wheels the total counts still do'
		).toHaveCount( 0 );
		await expect( boxed, 'its labelled photo instead' ).toBeVisible();
	} );

	// #100, F15 (Cowork's 1.0.0 review, the 18 November mockup): Next is dimmed until the step has a pick, and stays in
	// the tab order. Pressed, it says what is missing beside it, in a polite live region, and asks the server nothing:
	// the shopper has done nothing wrong, so there is no error summary.
	test( 'dims Next until the step has a pick, and a press says what is missing beside it, with no error summary', async ( {
		page,
	} ) => {
		const asked: URL[] = [];
		page.on( 'request', ( request ) => {
			if ( isRoute( request.url() ) ) {
				asked.push( new URL( request.url() ) );
			}
		} );
		const button = page
			.locator( '.cbuild' )
			.getByRole( 'button', { name: 'Next: Trucks' } )
			.filter( { visible: true } );
		const said = page.locator( '.cbuild-bar__missing' );
		await expect( button ).toHaveAttribute( 'aria-disabled', 'true' );
		// Playwright's toBeEnabled() counts aria-disabled as disabled, so the attribute itself is what is checked.
		await expect(
			button,
			'aria-disabled, never disabled'
		).not.toHaveAttribute( 'disabled' );
		await expect(
			page.locator( '.cbuild [role="status"]' ),
			'one status region'
		).toHaveCount( 1 );
		await expect( said ).toHaveText( '' );

		await button.focus();
		await expect( button, 'still in the tab order' ).toBeFocused();
		await page.keyboard.press( 'Enter' );
		await expect( said ).toHaveText( 'Choose your deck first.' );
		await expect( said ).toBeVisible();
		await expect( button ).toHaveAccessibleDescription(
			'Choose your deck first.'
		);
		await expect( button, 'focus stays on Next' ).toBeFocused();
		await expect( page.locator( '.cbuild-errors' ) ).toBeHidden();
		await expect( heading( page ) ).toHaveText(
			'Step 1 of 7: Choose your deck'
		);
		await expect( page ).not.toHaveTitle( /^Error:/ );
		// A dimmed Next is aria-disabled, which Playwright's click() waits on as disabled; a shopper can press it, so the click is forced (#100).
		await button.click( { force: true } );
		await expect( said ).toHaveText( 'Choose your deck first.' );
		expect( asked, 'nothing sent for a press with no pick' ).toHaveLength(
			0
		);
		await axe( page, 'Next pressed with no pick', '.cbuild-bar' );

		// A pick lights Next at once and clears what it said; Next then goes on.
		await pickDeck( page, '8.0' );
		await expect( button ).toHaveAttribute( 'aria-disabled', 'false' );
		await expect( said ).toHaveText( '' );
		await button.click();
		await expect( heading( page ) ).toHaveText(
			'Step 2 of 7: Choose your trucks'
		);
		await expect(
			page
				.locator( '.cbuild' )
				.getByRole( 'button', { name: 'Next: Wheels' } )
				.filter( { visible: true } ),
			'the trucks step has no pick yet'
		).toHaveAttribute( 'aria-disabled', 'true' );
		expect( await stayed( page ) ).toBe( true );
	} );

	// The error summary still comes where the server answers with one: a link that asks for a step past an empty one,
	// here reached again with the browser's Back, which the store asks the route for.
	test( 'puts focus on the error summary when Back returns to a step asked for past an empty one, and says Error first', async ( {
		page,
	} ) => {
		await page.goto( linkTo( { step: 'trucks' } ) );
		await page.waitForLoadState( 'load' );
		const summary = page.locator( '.cbuild-errors' );
		const error = summary.getByRole( 'link', {
			name: 'Deck: nothing is chosen yet. Choose a part.',
		} );
		await expect( error ).toBeVisible();
		await mark( page );
		// On its words, as a shopper clicks it: the link wraps onto two lines at this width, and the middle of its box
		// is the gap between them, which Firefox does not count as the link (CI on 6115b57e).
		await error.click( { position: { x: 4, y: 4 } } );
		await expect( summary ).toBeHidden();
		await page.goBack();
		await expect( summary ).toBeVisible();
		await expect( summary ).toBeFocused();
		await expect( page ).toHaveTitle( /^Error: Step 1 of 7: Deck - / );
		await expect( error ).toBeVisible();
		expect( await stayed( page ) ).toBe( true );
	} );

	test( 'lists the decks of the width pressed without loading the page (D-241)', async ( {
		page,
	}, info ) => {
		const widths = page.locator( '.cbuild-width' );
		// French writes the width with a decimal comma.
		const width = widths.getByRole( 'button', {
			name: inLocale( info.project.name, '8.25″, 1' ),
		} );
		await width.click();
		await expect(
			page.getByRole( 'radio', { name: /^Choose Builder test deck/ } )
		).toHaveCount( 1 );
		// The width is now the step's first line, with Change, which opens the widths again (spec: The deck's
		// width first).
		const chosen = widths.locator( '.cbuild-width__chosen' );
		await expect( chosen ).toContainText(
			inLocale( info.project.name, '8.25″' )
		);
		await chosen.click();
		await expect( width ).toHaveAttribute( 'aria-pressed', 'true' );
		expect(
			new URL( page.url() ).searchParams.get( 'cbuild[_width]' )
		).toBe( '8.25in' );
		expect( await stayed( page ) ).toBe( true );
	} );

	test( "keeps the widths open where Change was pressed before the width's answer came", async ( {
		page,
	}, info ) => {
		// A width folds its question at the press (D-356), so its Change can be pressed before the answer; the answer
		// closed the widths again, and the shopper's Change was lost (CI run 45590634639, webkit-phone).
		const release = await holdState( page );
		const width = page.locator( '.cbuild-width' ).getByRole( 'button', {
			name: inLocale( info.project.name, '8.25″, 1' ),
		} );
		await width.focus();
		await page.keyboard.press( 'Enter' );
		const chosen = page.locator( '.cbuild-width__chosen' );
		await expect( chosen ).toBeFocused();
		await page.keyboard.press( 'Enter' );
		await expect( width, 'Change opens the widths' ).toBeVisible();
		release();
		await expect( page.locator( '.cbuild' ) ).toHaveAttribute(
			'aria-busy',
			'false'
		);
		await expect( page.locator( '.cbuild[data-folded]' ) ).toHaveCount( 0 );
		await expect( width, 'the answer keeps them open' ).toBeVisible();
		await expect( width ).toHaveAttribute( 'aria-pressed', 'true' );
	} );

	test( 'keeps focus on a width and on the assembly switch, and says the new total (Accessibility)', async ( {
		page,
	}, info ) => {
		const width = page.locator( '.cbuild-width' ).getByRole( 'button', {
			name: inLocale( info.project.name, '8.25″, 1' ),
		} );
		await width.focus();
		await page.keyboard.press( 'Enter' );
		// The widths fold away once one is chosen, and focus goes to the line that says it, with Change.
		const chosen = page.locator( '.cbuild-width__chosen' );
		await expect( chosen, 'the shopper keeps their place' ).toBeFocused();
		await expect( chosen ).toContainText(
			inLocale( info.project.name, '8.25″' )
		);
		await page.keyboard.press( 'Enter' );
		await expect( width ).toHaveAttribute( 'aria-pressed', 'true' );
		// The question folds at the press (D-356); its answer is in once the mark is gone.
		await expect( page.locator( '.cbuild[data-folded]' ) ).toHaveCount( 0 );

		expect( await stayed( page ), 'the width kept the page' ).toBe( true );

		// The switch is on the review at every width (D-271).
		await page.goto(
			linkTo( {
				...fullBuild( {
					wheels: 'builder-test-wheels-52',
					hardware: 'builder-test-bolts-1',
				} ),
				step: 'review',
			} )
		);
		await expect( page.locator( '.cbuild' ) ).toHaveAttribute(
			'aria-busy',
			'false'
		);
		await mark( page );
		const toggle = page.locator( '.cbuild-review__toggle button' );
		const before = await toggle.textContent();
		await toggle.focus();
		await page.keyboard.press( 'Enter' );
		await expect( toggle ).not.toHaveText( before ?? '' );
		await expect( toggle ).toBeFocused();
		await expect(
			page.locator( '.cbuild' ).getByRole( 'status' )
		).toContainText( /\d/ );
		expect( await stayed( page ) ).toBe( true );
	} );

	test( 'a wider deck opens the change panel with focus on its heading, and Use these and Undo stay on the page', async ( {
		page,
	} ) => {
		await page.goto(
			linkTo( {
				deck: id( 'builder-test-deck-8-0' ),
				trucks: id( 'builder-test-trucks-139' ),
				step: 'deck',
			} )
		);
		await page.waitForLoadState( 'load' );
		await mark( page );
		// The pick's own answer opens the panel too (D-152), and "Use these" then stays at the deck. Held, the pick is
		// overtaken by Next, as a quick shopper's press does; unheld, on a slow runner the pick's panel came first and
		// hid the button the click was waiting for.
		// The pick asks for the step it is on; Next, from the same form, for the next.
		const picking = ( url: URL ) =>
			isRoute( url ) && url.searchParams.get( 'cbuild[step]' ) === 'deck';
		await page.route( picking, () => undefined );
		await pickDeckHeld( page, '8.5' );
		await page.getByRole( 'button', { name: 'Next: Trucks' } ).click();

		const panel = page.locator( '.cbuild-changes' );
		const title = panel.getByRole( 'heading', {
			name: 'This change affects parts you chose',
		} );
		await expect( title ).toBeVisible();
		await page.unroute( picking );
		await expect( title ).toBeFocused();
		await expect( page.locator( '.cbuild [role="status"]' ) ).toHaveText(
			'1 part no longer fits.'
		);
		await expect(
			panel.getByText( 'Closest fit: Builder test trucks 149' )
		).toBeVisible();
		await expect( page.locator( '.cbuild-step' ) ).toBeHidden();

		await panel.getByRole( 'button', { name: 'Use these' } ).click();
		await expect( heading( page ) ).toHaveText(
			'Step 2 of 7: Choose your trucks'
		);
		await expect( heading( page ) ).toBeFocused();
		await expect(
			page.getByRole( 'radio', {
				name: 'Choose Builder test trucks 149',
			} )
		).toBeChecked();
		await expect
			.poll( () =>
				new URL( page.url() ).searchParams.get( 'cbuild[deck]' )
			)
			.toBe( String( id( 'builder-test-deck-8-5' ) ) );

		await page.goBack();
		await expect( title ).toBeVisible();
		await panel.getByRole( 'button', { name: 'Undo' } ).click();
		await expect( heading( page ) ).toHaveText(
			'Step 1 of 7: Choose your deck'
		);
		await expect(
			page.getByRole( 'radio', { name: 'Choose Builder test deck 8.0' } )
		).toBeChecked();
		expect( await stayed( page ) ).toBe( true );
	} );

	test( 'a wider deck picked and left opens the change panel as a step of its own, which Back leaves', async ( {
		page,
	} ) => {
		await page.goto(
			linkTo( {
				deck: id( 'builder-test-deck-8-0' ),
				trucks: id( 'builder-test-trucks-139' ),
				step: 'deck',
			} )
		);
		await page.waitForLoadState( 'load' );
		await mark( page );
		// The wider width first: Back leaves the panel for the step as it was just before the pick.
		await ride( page, '8.5″' );
		const before = page.url();
		await pickDeck( page, '8.5' );

		const title = page.locator( '.cbuild-changes' ).getByRole( 'heading', {
			name: 'This change affects parts you chose',
		} );
		await expect( title ).toBeFocused();
		await expect( page ).toHaveTitle( /^Step 1 of 7: Deck - / );
		await expect( page.locator( '.cbuild [role="status"]' ) ).toHaveText(
			'1 part no longer fits.'
		);

		await page.goBack();
		await expect( page.locator( '.cbuild-step' ) ).toBeVisible();
		await expect(
			page.getByRole( 'radio', { name: 'Choose Builder test deck 8.0' } )
		).toBeChecked();
		expect( page.url() ).toBe( before );
		expect( await stayed( page ) ).toBe( true );
	} );

	test( 'a preset with a sold-out part has no tile, and the store draws the rest', async ( {
		page,
	} ) => {
		// #104 (R1): Cruiser's wheels are sold out. Its link still opens it, which the test without the store checks.
		const tiles = page.locator( '.cbuild-presets' );
		await expect(
			tiles.getByRole( 'button', { name: 'Start from Street' } )
		).toBeVisible();
		await expect(
			tiles.getByRole( 'button', { name: 'Start from Cruiser' } )
		).toHaveCount( 0 );
		await expect(
			tiles.getByText(
				'Wheels: Builder test wheels 56 is sold out. Choose another part.'
			)
		).toHaveCount( 0 );
		await tiles
			.getByRole( 'button', { name: 'Start from Street' } )
			.click();
		await expect( heading( page ) ).toHaveText(
			'Step 7 of 7: Check your build'
		);
		expect( await stayed( page ), 'the store drew the review' ).toBe(
			true
		);
	} );

	test( 'starts from a preset without loading the page', async ( {
		page,
	} ) => {
		await page
			.locator( '.cbuild-presets' )
			.getByRole( 'button', { name: 'Start from Street' } )
			.click();
		await expect( heading( page ) ).toHaveText(
			'Step 7 of 7: Check your build'
		);
		await expect( heading( page ) ).toBeFocused();
		await expect( page.locator( '.cbuild-presets' ) ).toBeHidden();
		expect(
			new URL( page.url() ).searchParams.get( 'cbuild[preset]' )
		).toBe( '0' );
		expect( await stayed( page ) ).toBe( true );
	} );

	test( 'adds the build without loading the page, tells the carts and the shop, and says so', async ( {
		page,
	} ) => {
		await page.evaluate( () => {
			const heard = window as unknown as { cbuildHeard: unknown[] };
			heard.cbuildHeard = [];
			document.body.addEventListener( 'wc-blocks_added_to_cart', () =>
				heard.cbuildHeard.push( 'wc-blocks_added_to_cart' )
			);
			document.addEventListener( 'cbuild:added', ( event ) =>
				heard.cbuildHeard.push( ( event as CustomEvent ).detail )
			);
		} );
		await page
			.locator( '.cbuild-presets' )
			.getByRole( 'button', { name: 'Start from Street' } )
			.click();
		await expect( heading( page ) ).toHaveText(
			'Step 7 of 7: Check your build'
		);
		// The cart is empty, and the page has the styles a build in its Mini-Cart is grouped by (D-132, D-158).
		await expect(
			page.locator( 'style#cbuild-cart-inline-css' )
		).toHaveCount( 1 );
		// What the event is to say: the review form's own fields.
		const sent = await page
			.locator( '#cbuild-review-form' )
			.evaluate( ( form ) => {
				const picks: Record< string, number > = {};
				let assembly = false;
				for ( const [ name, value ] of new FormData(
					form as HTMLFormElement
				) ) {
					const slot = /^cbuild\[picks\]\[(\w+)\]$/.exec( name );
					if ( null !== slot ) {
						picks[ slot[ 1 ]! ] = Number( value );
					} else if ( 'cbuild[assembly]' === name ) {
						assembly = '1' === value;
					}
				}
				return { picks, assembly };
			} );
		expect( Object.keys( sent.picks ) ).toHaveLength( 6 );
		const added = page.waitForResponse(
			( response ) =>
				/wc(%2F|\/)store(%2F|\/)v1(%2F|\/)cart(%2F|\/)add-item/.test(
					response.url()
				) && response.request().method() === 'POST'
		);
		// The review's own, or the phone bar's where the review's is hidden: one at each width (P11).
		await page
			.locator( '.cbuild' )
			.getByRole( 'button', { name: 'Add to cart' } )
			.click();
		expect( ( await added ).status() ).toBe( 201 );
		const said = page.locator( '.cbuild-review__added' );
		await expect( said ).toBeFocused();
		await expect( said ).toContainText( 'The build is in your cart.' );
		await expect(
			said.getByRole( 'link', { name: 'View cart' } )
		).toBeVisible();
		// Said once, by the notice that takes focus: the status says nothing more.
		await expect(
			page.locator( '.cbuild' ).getByRole( 'status' )
		).toHaveText( '' );
		expect( await stayed( page ) ).toBe( true );
		const heard = await page.evaluate(
			() =>
				( window as unknown as { cbuildHeard: unknown[] } ).cbuildHeard
		);
		expect( heard[ 0 ] ).toBe( 'wc-blocks_added_to_cart' );
		expect( heard[ 1 ] ).toEqual( {
			kit: fixture().kit,
			...sent,
		} );
		// The cart has the build: one count per build (D-009).
		await page.goto( '/cart-test-mini-cart/' );
		await expect(
			page.locator( 'main .wc-block-mini-cart__badge' )
		).toHaveText( '1', { timeout: 20_000 } );
	} );

	// CI run 43520699158: the first deck's answer starts every later slot on its recommendation, so the picture comes
	// in and the presets go, and Next moved by 166 pixels on a desktop. WebKit drops a press that starts on a button
	// and ends off it, so a shopper's Next pressed as the answer came was lost. The page now keeps the picked card,
	// and Next under it, where they were (D-185). The answer is held here until the press starts.
	test( "keeps Next under a press the first deck's answer arrives during, and the press goes through", async ( {
		page,
	} ) => {
		let release: () => void = () => undefined;
		const pressed = new Promise< void >( ( done ) => ( release = done ) );
		await page.exposeFunction( 'cbuildPressed', () => release() );
		await page.route(
			( url ) =>
				isRoute( url ) &&
				url.searchParams.get( 'cbuild[step]' ) === 'deck',
			async ( route ) => {
				const answer = await route.fetch();
				await Promise.race( [
					pressed,
					new Promise( ( done ) => setTimeout( done, 3000 ) ),
				] );
				await route.fulfill( { response: answer } );
			}
		);
		await page.goto( linkTo( { _width: '8in' } ) );
		// Every region hydrated before the pick, as goto() waits for (D-296): a pick before the store ran only checked the
		// radio and asked nothing, so the address kept its width alone (#70, seen before the ready mark existed).
		await expect( page.locator( '.cbuild' ) ).toHaveAttribute(
			'data-ready',
			''
		);
		const button = page
			.locator( '.cbuild' )
			.getByRole( 'button', { name: 'Next: Trucks' } )
			.filter( { visible: true } );
		await button.evaluate( ( element ) =>
			element.ownerDocument.addEventListener(
				'pointerdown',
				( event ) => {
					if ( element.contains( event.target as Node ) ) {
						(
							window as unknown as { cbuildPressed: () => void }
						 ).cbuildPressed();
					}
				},
				true
			)
		);
		const card = page.getByRole( 'radio', {
			name: 'Choose Builder test deck 8.0',
		} );
		await card.check();
		await button.scrollIntoViewIfNeeded();
		const box = ( await button.boundingBox() )!;
		await page.mouse.move( box.x + box.width / 2, box.y + box.height / 2 );
		await page.mouse.down();
		// The answer lands while the button is held, as a shopper's press takes a tenth of a second or more.
		await expect.poll( () => build( page ) ).toContain( 'cbuild[deck]' );
		await page.waitForTimeout( 100 );
		const moved = ( await button.boundingBox() )!;
		expect(
			Math.abs( moved.y - box.y ),
			'Next where it was under the press'
		).toBeLessThan( 2 );
		await page.mouse.up();
		await expect( heading( page ) ).toHaveText(
			'Step 2 of 7: Choose your trucks'
		);
	} );

	// Claude in Cowork's recheck, finding 10: on the demo the Mini-Cart's drawer opened on the add and took focus a
	// beat after the builder had moved it to its notice, and nothing was said. Whichever comes first, focus is left in
	// the drawer and the status says the add.
	for ( const order of [ 'first', 'a beat after' ] ) {
		test( `says the add once when the Mini-Cart's drawer opens ${ order }, and leaves focus in it`, async ( {
			page,
		} ) => {
			await page.goto( fixture().drawer );
			await page.waitForLoadState( 'load' );
			if ( order !== 'first' ) {
				// The add's event reaches the Mini-Cart 150 ms late, as the demo's drawer opened after the builder's frame.
				await page.evaluate( () => {
					let held = false;
					window.addEventListener(
						'wc-blocks_added_to_cart',
						( event ) => {
							if ( held ) {
								return;
							}
							held = true;
							event.stopImmediatePropagation();
							window.setTimeout(
								() =>
									document.body.dispatchEvent(
										new CustomEvent(
											'wc-blocks_added_to_cart',
											{ bubbles: true, cancelable: true }
										)
									),
								150
							);
						},
						{ capture: true }
					);
				} );
			}
			await page
				.locator( '.cbuild-presets' )
				.getByRole( 'button', { name: 'Start from Street' } )
				.click();
			await expect( heading( page ) ).toHaveText(
				'Step 7 of 7: Check your build'
			);
			await page
				.locator( '.cbuild' )
				.getByRole( 'button', { name: 'Add to cart' } )
				.click();
			const drawer = page.locator( '.wc-block-mini-cart__drawer' );
			await expect( drawer ).toBeVisible();
			await expect
				.poll( () =>
					drawer.evaluate( ( element ) =>
						element.contains( element.ownerDocument.activeElement )
					)
				)
				.toBe( true );
			await expect(
				page.locator( '.cbuild' ).getByRole( 'status' )
			).toHaveText( 'The build is in your cart.' );
			await expect(
				page.locator( '.cbuild-review__added' )
			).toBeVisible();
		} );
	}

	test( "copies the build's link and says so", async ( {
		page,
		context,
		browserName,
	} ) => {
		await page
			.locator( '.cbuild-presets' )
			.getByRole( 'button', { name: 'Start from Street' } )
			.click();
		await expect( heading( page ) ).toHaveText(
			'Step 7 of 7: Check your build'
		);
		if ( 'chromium' === browserName ) {
			await context.grantPermissions( [
				'clipboard-read',
				'clipboard-write',
			] );
		}
		await page
			.locator( '.cbuild-review' )
			.getByRole( 'button', { name: 'Copy link' } )
			.click();
		await expect(
			page.locator( '.cbuild' ).getByRole( 'status' )
		).toHaveText( 'Link copied.' );
		if ( 'chromium' === browserName ) {
			// Only Chromium lets a test read the clipboard back. The page's own address, but for the preset it was
			// started from, which a shared link leaves out (BuildLink::shared(), audit 15).
			const shared = new URL( page.url() );
			expect( shared.searchParams.has( 'cbuild[preset]' ) ).toBe( true );
			shared.searchParams.delete( 'cbuild[preset]' );
			expect(
				await page.evaluate( () => navigator.clipboard.readText() )
			).toBe( shared.toString() );
		}
	} );

	test( 'paints a pick within 100 ms on a CPU slowed four times (Quality bar)', async ( {
		page,
	}, info ) => {
		test.skip(
			! info.project.name.startsWith( 'chromium' ),
			'Only Chromium can slow its CPU (DevTools protocol).'
		);
		// With the motion on, as a shopper who has not asked for less has it (milestone 11).
		await page.emulateMedia( { reducedMotion: 'no-preference' } );
		// Parts that share a list: the wheels on an 8″ deck and its trucks (D-241 lists one width of deck at a time).
		await page.goto(
			linkTo( {
				deck: id( 'builder-test-deck-8-0' ),
				trucks: id( 'builder-test-trucks-139' ),
				step: 'wheels',
			} )
		);
		// The pick is timed, not core's emoji polyfill reading the page after its load (#49).
		await emojiDone( page );
		// On a shared runner the 100 ms is scaled by how much slower than the Mac its browser does a fixed piece of
		// work of the pick's kind, timed here before the CPU is slowed, at most 1.5 times; locally it holds as it is
		// (D-2489, as D-171 for the server's benchmarks).
		const runner = runnerSpeed.held(
			100,
			await runnerSpeed.timeRunner( page ),
			runnerSpeed.shared()
		);
		const devtools = await page.context().newCDPSession( page );
		await devtools.send( 'Emulation.setCPUThrottlingRate', { rate: 4 } );
		// From the input to the next paint, as the browser measures an interaction (Event Timing): the handlers, the
		// store's pick and the chosen card painted. An interaction under 16 ms is not reported at all.
		await page.evaluate( () => {
			const seen = window as unknown as { interactions: number[] };
			seen.interactions = [];
			new PerformanceObserver( ( list ) => {
				for ( const entry of list.getEntries() as PerformanceEventTiming[] ) {
					if ( entry.interactionId ) {
						seen.interactions.push( entry.duration );
					}
				}
			} ).observe( {
				type: 'event',
				durationThreshold: 16,
				buffered: true,
			} as PerformanceObserverInit );
		} );
		for ( const name of [
			'Choose Builder test wheels 52',
			'Choose Builder test wheels 54',
			'Choose Builder test wheels 52',
		] ) {
			// Each pick's answer drawn before the next pick: read at once, aria-busy said "false" before the answer had
			// begun, and under load an answer drew inside the next pick's interaction and was timed as its paint (136 ms
			// where the pick took 80, #334, D-3204).
			await answerDrawn( page, () =>
				page.getByRole( 'radio', { name } ).click()
			);
			await expect( page.getByRole( 'radio', { name } ) ).toBeChecked();
		}
		// The observer reports on the frame after; give it two.
		await page.evaluate(
			() =>
				new Promise( ( done ) =>
					requestAnimationFrame( () => requestAnimationFrame( done ) )
				)
		);
		const durations = await page.evaluate(
			() =>
				( window as unknown as { interactions: number[] } ).interactions
		);
		await devtools.send( 'Emulation.setCPUThrottlingRate', { rate: 1 } );
		test.info().annotations.push(
			{ type: 'runner', description: runner.line },
			{
				type: 'interactions (ms)',
				description: durations.join( ', ' ) || 'all under 16',
			}
		);
		expect( Math.max( 0, ...durations ) ).toBeLessThanOrEqual(
			runner.limit
		);
	} );

	// Audit, spec review S5. The Quality bar's Privacy: "no cookie of the plugin's own; no request to another host",
	// held by the browser suite as well as the integration suite.
	test( 'asks no other host and sets no cookie of its own, from a blank page to the cart (Privacy)', async ( {
		page,
		context,
	} ) => {
		await context.clearCookies();
		const origin = new URL( fixture().page ).origin;
		const hosts = new Set< string >();
		page.on( 'request', ( request ) => {
			const url = new URL( request.url() );
			if ( url.protocol.startsWith( 'http' ) ) {
				hosts.add( url.origin );
			}
		} );
		await page.goto( fixture().page );
		await page.waitForLoadState( 'load' );
		// The hosts are what this test reads, so the pick's answer is drawn before Next (#319, D-3206).
		await ride( page, '8″' );
		await pickDeck( page, '8.0' );
		await page.getByRole( 'button', { name: 'Next: Trucks' } ).click();
		await expect( heading( page ) ).toHaveText(
			'Step 2 of 7: Choose your trucks'
		);
		await page.goto( fixture().page );
		await page
			.locator( '.cbuild-presets' )
			.getByRole( 'button', { name: 'Start from Street' } )
			.click();
		await expect( heading( page ) ).toHaveText(
			'Step 7 of 7: Check your build'
		);
		await page
			.locator( '.cbuild' )
			.getByRole( 'button', { name: 'Add to cart' } )
			.click();
		await expect( page.locator( '.cbuild-review__added' ) ).toContainText(
			'The build is in your cart.'
		);

		expect( [ ...hosts ] ).toEqual( [ origin ] );
		// WordPress's and WooCommerce's own, which the cart needs; none is the plugin's.
		const theirs =
			/^(wp_woocommerce_session_|woocommerce_items_in_cart$|woocommerce_cart_hash$|wordpress_test_cookie$|sbjs_)/;
		const names = ( await context.cookies() ).map(
			( cookie ) => cookie.name
		);
		expect(
			names.filter( ( name ) => ! theirs.test( name ) ),
			names.join( ', ' )
		).toEqual( [] );
		expect(
			names.filter( ( name ) => /cbuild|skateboard/i.test( name ) )
		).toEqual( [] );
		// Nor anything in the browser's storage (the spec reviewer's M10 minor M6): WooCommerce's cart fragments and
		// WordPress's emoji check are theirs, and nothing else is kept.
		const stored = await page.evaluate( () =>
			[ localStorage, sessionStorage ].flatMap( ( storage ) =>
				Array.from( { length: storage.length }, ( _, at ) =>
					String( storage.key( at ) )
				)
			)
		);
		expect(
			stored.filter(
				( key ) =>
					! /^(wc_(fragments|cart_hash|cart_created)|wpEmojiSettingsSupports$)/.test(
						key
					)
			),
			stored.join( ', ' )
		).toEqual( [] );
	} );

	test( 'keeps its store private', async ( { page } ) => {
		const read = await page.evaluate( async () => {
			const name = '@wordpress/interactivity';
			const api = ( await import( /* @vite-ignore */ name ) ) as {
				store: ( namespace: string ) => unknown;
			};
			try {
				api.store( 'creative-skateboard-builder' );
				return 'read';
			} catch ( error ) {
				return String( error );
			}
		} );
		expect( read ).toMatch( /private store|lock/i );
	} );

	test( 'passes axe on every state it shows (Accessibility: axe on every state)', async ( {
		page,
	}, info ) => {
		// Axe on a dozen states: over the 60 s a test has on a slow WebKit runner (CI run 43461092467).
		test.slow();
		const region = '.cbuild';
		// Stacked, the bar sticks at the window's foot and the stage at its top, so wherever the page happens to stand a
		// control can be cut by one's edge, and axe counts a target it covers in part as too small: "Not sure of your
		// width?" on a tablet (D-288, and at the blank start since D-519's shorter header, D-527). Before each state, a
		// control cut by either edge is brought into view as a shopper scrolls to it, clear of both by the page's scroll
		// padding, until none is. One that stays cut, as one the bar covers wherever the page stands would, still fails.
		const check = async ( state: string ) => {
			await uncovered( page );
			await axe( page, `${ info.project.name }: ${ state }`, region );
		};

		// Stacked, the bar sticks over the screen's foot from the builder's top (D-382), so on a short phone
		// (webkit-phone, 390 by 664) a page's first screen ends with "Back to the shop" partly under it, and axe counts a
		// target it covers as too small wherever the page happens to stand (D-288, D-380). On a page just loaded, the
		// panel's head is brought into view as a shopper scrolls to it, clear of the bar by the page's scroll padding
		// (D-388).
		const toHead = () =>
			page
				.locator( '.cbuild__head' )
				.evaluate( ( head ) =>
					head.scrollIntoView( { block: 'nearest' } )
				);

		// The blank start: presets and the deck step's width question.
		await toHead();
		await check( 'the blank start' );

		// A width pressed: the deck step lists its decks.
		await page
			.locator( '.cbuild-width' )
			.getByRole( 'button', {
				name: inLocale( info.project.name, '8.25″, 1' ),
			} )
			.click();
		await expect(
			page.getByRole( 'radio', { name: /^Choose Builder test deck/ } )
		).toHaveCount( 1 );
		// Where the layout is stacked, the bar covers the foot of the window, and axe counts a target it covers as too
		// small wherever the page happens to stand: on a tablet, "Not sure of your width?" (D-288). The width question
		// is brought into view as a shopper scrolls it, clear of the bar by the page's scroll padding.
		await page
			.locator( '.cbuild-width' )
			.evaluate( ( width ) =>
				width.scrollIntoView( { block: 'nearest' } )
			);
		await check( 'a width pressed' );

		// Next pressed with no pick: dimmed, and what is missing said beside it (#100).
		// A dimmed Next is aria-disabled, which Playwright's click() waits on as disabled; a shopper can press it, so the click is forced (#100).
		await page.goto( fixture().page );
		await page
			.locator( '.cbuild' )
			.getByRole( 'button', { name: 'Next: Trucks' } )
			.filter( { visible: true } )
			.click( { force: true } );
		await expect( page.locator( '.cbuild-bar__missing' ) ).toHaveText(
			'Choose your deck first.'
		);
		await check( 'Next pressed with no pick' );

		// The error summary, asked past an empty step by a link: with the script, Next no longer asks for it (#100).
		await page.goto( linkTo( { step: 'trucks' } ) );
		await expect( page.locator( '.cbuild-errors' ) ).toBeVisible();
		// Served, in every engine. Firefox's crash was in axe over the summary the store drew after Next (#36, D-167),
		// which Next no longer asks for (#100).
		await toHead();
		// Since Help me choose's link sits above the width question (#134), a tablet's first screen ends on "Not sure of
		// your width?" under the bar's top, as in "a width pressed" above (D-288): the question is brought into view as a
		// shopper scrolls to it.
		await page
			.locator( '.cbuild-width' )
			.evaluate( ( width ) =>
				width.scrollIntoView( { block: 'nearest' } )
			);
		await check( 'the error summary' );

		// A later step, with the parts that do not fit under their disclosure, open.
		await page.goto( linkTo( { deck: id( 'builder-test-deck-8-5' ) } ) );
		const hidden = page.locator( '.cbuild-hidden' );
		await hidden.locator( 'summary' ).click();
		await expect( hidden.getByRole( 'link' ).first() ).toBeVisible();
		await check( 'a step with picks and its hidden parts open' );

		// The change panel.
		await page.goto(
			linkTo( {
				deck: id( 'builder-test-deck-8-0' ),
				trucks: id( 'builder-test-trucks-139' ),
				step: 'deck',
			} )
		);
		// The store running before the pick, and one Next button named, as the change panel's own test does: on a slow
		// runner the first found was the bar's, which the footer covered and the store then hid (CI run 43417214571,
		// webkit-phone).
		await page.waitForLoadState( 'load' );
		// The pick's own answer opens the panel and hides the bar's Next (D-152): held, as the change panel's own test
		// holds it, Next overtakes it (CI run 43520699158, webkit-phone).
		const picking = ( url: URL ) =>
			isRoute( url ) && url.searchParams.get( 'cbuild[step]' ) === 'deck';
		await page.route( picking, () => undefined );
		await pickDeckHeld( page, '8.5' );
		await page
			.locator( '.cbuild' )
			.getByRole( 'button', { name: 'Next: Trucks' } )
			.click();
		await expect(
			page.locator( '.cbuild-changes' ).getByRole( 'heading', {
				name: 'This change affects parts you chose',
			} )
		).toBeVisible();
		await page.unroute( picking );
		await check( 'the change panel' );

		// The review, from a preset, and the build added.
		await page.goto( fixture().page );
		await page
			.locator( '.cbuild-presets' )
			.getByRole( 'button', { name: 'Start from Street' } )
			.click();
		await expect( heading( page ) ).toHaveText(
			'Step 7 of 7: Check your build'
		);
		await check( 'the review' );
		await page
			.locator( '.cbuild' )
			.getByRole( 'button', { name: 'Add to cart' } )
			.first()
			.click();
		await expect( page.locator( '.cbuild-review__added' ) ).toBeVisible();
		await check( 'the build added' );
	} );
} );

test.describe( 'The review with JavaScript', () => {
	// Its title's promise: without a script the same links are 'The builder without JavaScript''s, above (ALL-J2-2).
	test.beforeEach( ( { javaScriptEnabled } ) => {
		test.skip( ! javaScriptEnabled, 'With JavaScript alone' );
	} );

	// Spec (configurator): The review and Risers (D-246). "Add risers" sits under the parts when the build has none,
	// and opens the step though nothing asks for it.
	test( 'Add risers at the review opens the risers step for a build that has none', ( {
		page,
	} ) => addRisersOpensStep( page ) );

	// Issues #51 and #108: WooCommerce saves the session as a request ends, and the add's answer had gone out before,
	// so a cart asked for as soon as the add said so read empty. Here the add's request ends a second late, as a loaded
	// server's can (tests/e2e/mu-plugins/cbuild-e2e-slow-end.php); the add keeps the cart before it answers.
	test( 'the cart holds the build as soon as the add says it is in', async ( {
		page,
		context,
		javaScriptEnabled,
	} ) => {
		test.skip(
			! javaScriptEnabled,
			'Without a script the add is a form post, and its answer is a page WooCommerce sends after the session is saved.'
		);
		await withLook( context, { slow_end: '1', classic: '1' } );
		await page.goto(
			linkTo( {
				...fullBuild( {
					wheels: 'builder-test-wheels-52',
					hardware: 'builder-test-bolts-1',
				} ),
				step: 'review',
			} )
		);
		await page
			.locator( '.cbuild' )
			.getByRole( 'button', { name: 'Add to cart' } )
			.first()
			.click();
		const added = page.locator( '.cbuild-review__added' );
		await expect( added ).toBeVisible();
		const cart = await page.request.get( '/wp-json/wc/store/v1/cart' );
		expect(
			( ( await cart.json() ) as { items_count: number } ).items_count,
			'the cart, read the moment the add says the build is in'
		).toBeGreaterThan( 0 );
		await added.getByRole( 'link', { name: /^View cart/ } ).click();
		await expect( page.locator( '.woocommerce-cart-form' ) ).toContainText(
			'Builder test kit'
		);
	} );
} );

// Spec (configurator): The deck's width first, "Not sure of your width?".
test( 'the width question opens a guide by shoe size', async ( {
	page,
}, info ) => {
	await page.goto( linkTo( {} ) );
	const guide = page.locator( '.cbuild-width__guide' );
	await expect( guide.getByRole( 'table' ) ).toBeHidden();
	await guide.getByText( 'Not sure of your width?' ).click();
	const table = page.getByRole( 'table', {
		name: 'Deck width by shoe size',
	} );
	await expect( table ).toBeVisible();
	await expect(
		table.getByRole( 'row', {
			name: inLocale(
				info.project.name,
				'9.5 and larger 8.25″ and wider'
			),
		} )
	).toBeVisible();
} );

// #114: a kit's own width guide, edited in its Build tab: the shop's rows in place of the plugin's, and a guide hidden
// is gone from the page, not hidden by a style alone. The kit's width guide is put back after, and nothing else: the
// whole settings once kept and put back wrote another worker's Help me choose, off for a moment, back for good (D-721).
test.describe( "A kit's own width guide", () => {
	const layout = ( guide: string ) =>
		settingKept(
			'e2e_layout_for_cbuild',
			'width_guide',
			`json_decode( '${ guide }', true )`
		);
	test.afterAll( () =>
		settingPutBack( 'e2e_layout_for_cbuild', 'width_guide' )
	);

	test( "the guide shows the shop's rows, and a hidden one is not on the page", async ( {
		page,
		javaScriptEnabled,
	} ) => {
		layout(
			JSON.stringify( {
				rows: [
					{ shoe: 'EU 38 to 40', from: '7.75', to: '8' },
					{ shoe: 'EU 41 and up', from: '8.25' },
				],
			} )
		);
		await page.goto( linkTo( {} ) );
		const guide = page.locator( '.cbuild-width__guide' );
		await guide.locator( 'summary' ).click();
		const table = guide.getByRole( 'table' );
		await expect( table ).toBeVisible();
		await expect( table.locator( 'tbody tr' ) ).toHaveCount( 2 );
		await expect(
			table.getByRole( 'row', { name: /^EU 38 to 40 / } )
		).toBeVisible();
		await expect(
			table.getByRole( 'row', { name: /^EU 41 and up / } )
		).toBeVisible();
		// axe runs its script in the page, which the no-js project cannot.
		if ( javaScriptEnabled ) {
			await axe( page, "a kit's own width guide", '.cbuild-width' );
		}

		layout(
			JSON.stringify( {
				shown: false,
				rows: [ { shoe: 'EU 38 to 40', from: '7.75', to: '8' } ],
			} )
		);
		await page.goto( linkTo( {} ) );
		await expect( page.locator( '.cbuild-width' ) ).toBeVisible();
		await expect( guide ).toBeHidden();
		await expect( guide.locator( 'tbody tr' ) ).toHaveCount( 0 );
		await expect( guide.locator( 'summary' ) ).toHaveText( '' );
		expect( await page.content() ).not.toContain( 'EU 38 to 40' );
	} );
} );

// Spec: The steps that appear only when needed (D-246), and the roadmap's "the bearings step skipped" and "the
// risers step and the bolts following, on the test kit's 54 mm and 56 mm wheels, with bolts long enough for a ½″
// riser and without". The spec reviewer's M10 finding B2.
test.describe( 'The steps that appear only when needed', () => {
	test.afterAll( () => {
		setSpecs( 'builder-test-wheels-54', { bearings_included: null } );
		setSpecs( 'builder-test-trucks-139', { max_wheel: '56.0000' } );
		runPhp(
			`$p = wc_get_product( ${ id(
				'builder-test-wheels-56'
			) } ); $p->set_stock_status( 'outofstock' ); $cbuild_index( $p );`
		);
		tempPart( 'builder-test-risers-1-2', '' );
		tempPart( 'builder-test-bolts-1-5', '' );
	} );

	test( 'wheels sold with their bearings skip the bearings step, and the review says so', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		setSpecs( 'builder-test-wheels-54', { bearings_included: '1' } );
		await page.goto(
			linkTo( {
				deck: id( 'builder-test-deck-8-0' ),
				trucks: id( 'builder-test-trucks-139' ),
				step: 'wheels',
			} )
		);
		await choose( page, 'Builder test wheels 54' );
		// Without JavaScript the button names the step after the wheels as the page had it, before the wheels were
		// sent; the server then skips the bearings. With it, the store names the hardware once the wheels are picked.
		await moveTo(
			page,
			javaScriptEnabled
				? 'Next: Hardware'
				: /^Next: (Bearings|Hardware)$/,
			/^Step \d+ of 6: Choose your hardware$/
		);
		await expect(
			page.locator( '.cbuild-progress' ).getByText( 'Bearings' )
		).toHaveCount( 0 );
		await choose( page, 'Builder test bolts 1.25' );
		await moveTo( page, 'Next: Grip tape', /: Choose your grip tape$/ );
		await choose( page, 'Builder test grip' );
		await moveTo( page, 'Next: Review', /: Check your build$/ );
		await expect(
			page
				.locator( '.cbuild-review' )
				.getByText( 'Included with your wheels' )
		).toBeVisible();
		setSpecs( 'builder-test-wheels-54', { bearings_included: null } );
	} );

	test( 'wheels over the trucks are hidden when no bolt is long enough for the riser they need, and offered when one is', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		// The trucks take 52 mm: 54 mm wheels are 2 mm over and need ¼″ risers, 56 mm wheels 4 mm over and ½″
		// (R3's table). A ½″ riser needs a bolt of 1⅜″ (R4), longer than the kit's 1¼″.
		setSpecs( 'builder-test-trucks-139', { max_wheel: '52.0000' } );
		runPhp(
			`$p = wc_get_product( ${ id(
				'builder-test-wheels-56'
			) } ); $p->set_stock_status( 'instock' ); $cbuild_index( $p );`
		);
		tempPart( 'builder-test-risers-1-2', 'risers', '7', {
			riser_thickness: '0.5000',
			set_size: '2',
		} );
		const wheels = linkTo( {
			deck: id( 'builder-test-deck-8-0' ),
			trucks: id( 'builder-test-trucks-139' ),
			step: 'wheels',
		} );

		// Without: the 56 mm wheels are hidden with R4's reason; the 54 mm say what they need.
		await page.goto( wheels );
		await expect(
			page.getByRole( 'radio', { name: 'Choose Builder test wheels 56' } )
		).toHaveCount( 0 );
		const hidden = page.locator( '.cbuild-hidden' );
		await hidden.locator( 'summary' ).click();
		await expect(
			hidden
				.locator( 'li' )
				.filter( { hasText: 'Builder test wheels 56' } )
				.getByText(
					'Needs ½″ risers, and no bolts here are long enough for them.'
				)
		).toBeVisible();
		await expect(
			page
				.locator( '.cbuild-card' )
				.filter( { hasText: 'Builder test wheels 54' } )
				.getByText( 'Needs ¼″ risers with your trucks' )
		).toBeVisible();

		// With a 1½″ bolt: the 56 mm wheels are offered, the risers step opens on the ½″ riser, and the bolts follow.
		tempPart( 'builder-test-bolts-1-5', 'hardware', '6', {
			bolt_length: '1.5000',
			set_size: '8',
		} );
		await page.goto( wheels );
		await expect(
			page
				.locator( '.cbuild-card' )
				.filter( { hasText: 'Builder test wheels 56' } )
				.getByText( 'Needs ½″ risers with your trucks' )
		).toBeVisible();
		await choose( page, 'Builder test wheels 56' );
		// Without JavaScript the button names the step after the wheels as the page had it; the server then opens the
		// risers. With it, the store names the risers once the route answers: Next is lit at the pick (#100), and a
		// press of "Next: Bearings" raced the answer, which on WebKit came first about one run in ten.
		await moveTo(
			page,
			javaScriptEnabled ? 'Next: Risers' : 'Next: Bearings',
			/: Choose your risers$/
		);
		await expect(
			page.getByText(
				'Your 56 mm wheels need ½″ risers with these trucks'
			)
		).toBeVisible();
		await expect(
			page.getByRole( 'radio', { name: 'No risers' } ),
			'Never added silently.'
		).toBeChecked();
		await choose( page, 'builder test risers 1 2' );
		await moveTo( page, 'Next: Bearings', /: Choose your bearings$/ );
		await choose( page, 'Builder test bearings' );
		await moveTo( page, 'Next: Hardware', /: Choose your hardware$/ );
		await expect(
			page.getByRole( 'radio', { name: 'Choose builder test bolts 1 5' } )
		).toBeVisible();
		await expect(
			page.getByRole( 'radio', {
				name: 'Choose Builder test bolts 1.25',
			} ),
			'too short for the riser'
		).toHaveCount( 0 );
	} );
} );

// #81 (D-301): a deck picked at one width, whose look is made in another, moves to that look when the shopper asks for
// the other width; the status says so, and the cart gets the other width's variation (M11 audit, finding 10). One
// variable deck, two widths of one look, made for the test and taken away after it.
test.describe( 'A picked deck in a new width (#81)', () => {
	test.beforeEach( ( {}, info ) => {
		test.skip(
			! [ 'chromium-desktop', 'webkit-phone' ].includes(
				info.project.name
			),
			"One desktop and one phone engine: the move is the server's, the same in each."
		);
	} );

	test.beforeAll( () => {
		makeVariableDeck( LOOK_DECK );
	} );

	test.afterAll( () => {
		deleteVariableDeck( LOOK_DECK );
	} );

	test( 'moves the deck to its look in the width asked, says so, and the cart gets that width', async ( {
		page,
	} ) => {
		const narrow = idOf( 'builder-test-deck-look-8.0' );
		const wide = idOf( 'builder-test-deck-look-8.5' );
		expect( narrow ).toBeGreaterThan( 0 );
		expect( wide ).toBeGreaterThan( 0 );
		await page.goto( linkTo( { deck: narrow, step: 'deck' } ) );
		await expect( page.locator( '.cbuild' ) ).toHaveAttribute(
			'data-ready',
			''
		);
		await ride( page, '8.5″' );
		await expect( page.locator( '.cbuild__status' ) ).toContainText(
			'Builder test look deck is now 8.5″.'
		);
		await expect
			.poll( () =>
				new URL( page.url() ).searchParams.get( 'cbuild[deck]' )
			)
			.toBe( String( wide ) );

		// The rest of the build at the review, from the address the move left, and Add to cart.
		const review = new URL( page.url() );
		for ( const [ slot, sku ] of [
			[ 'trucks', 'builder-test-trucks-149' ],
			[ 'wheels', 'builder-test-wheels-54' ],
			[ 'bearings', 'builder-test-bearings' ],
			[ 'hardware', 'builder-test-bolts-1' ],
			[ 'grip', 'builder-test-grip' ],
		] as const ) {
			review.searchParams.set( `cbuild[${ slot }]`, String( id( sku ) ) );
		}
		review.searchParams.set( 'cbuild[step]', 'review' );
		review.searchParams.delete( 'cbuild[_width]' );
		await page.goto( review.toString() );
		await expect( heading( page ) ).toHaveText(
			'Step 7 of 7: Check your build'
		);
		await page
			.locator( '.cbuild' )
			.getByRole( 'button', { name: 'Add to cart' } )
			.first()
			.click();
		await expect( page.locator( '.cbuild-review__added' ) ).toBeVisible();
		const cart = ( await (
			await page.request.get( '/wp-json/wc/store/v1/cart' )
		).json() ) as {
			items: { id: number; variation: { value: string }[] }[];
		};
		const deck = cart.items.find( ( item ) =>
			[ narrow, wide ].includes( item.id )
		);
		expect( deck?.id, "the cart's deck line" ).toBe( wide );
		expect( deck?.variation.map( ( one ) => one.value ) ).toEqual( [
			'8.5',
		] );
	} );
} );

/**
 * #132 (D-403): each row of the review shows its part's thumbnail, the picture and rendition its card shows, so a part
 * already seen loads nothing new. The thumbnail is decorative, its name beside it, and its place, a 3rem square, is
 * kept on a row with no picture, so nothing moves. A part another plugin flags, as Mature Content flags one, blurs
 * there too (spec: "A flagged part blurs on its card in a step, in the parts picture and in the review").
 */
test.describe( 'Thumbnails in the review (#132)', () => {
	// The 1 in bolts have no photo and no layer image: their row has no picture.
	const picks = fullBuild( {
		wheels: 'builder-test-wheels-52',
		hardware: 'builder-test-bolts-1',
	} );
	const row = ( page: Page, slot: string ) =>
		page.locator( '.cbuild-review__items > li' ).filter( {
			has: page.locator( '.cbuild-review__slot', { hasText: slot } ),
		} );
	const loaded = ( photo: Locator ) =>
		photo.evaluate(
			( img: HTMLImageElement ) => img.complete && img.naturalWidth > 0
		);
	// What the server gives a picture: its file, its renditions and their sizes. Which rendition shows is the browser's
	// choice, which the HTML standard leaves to it and which can differ under load (#181): the row is held to the
	// card's markup, and to showing one of the card's own files.
	const markup = ( photo: Locator ) =>
		photo.evaluate( ( img: HTMLImageElement ) => ( {
			src: img.getAttribute( 'src' ),
			srcset: img.getAttribute( 'srcset' ),
			sizes: img.getAttribute( 'sizes' ),
		} ) );
	const files = ( srcset: string | null, src: string | null ) =>
		[
			src,
			...( srcset ?? '' )
				.split( ',' )
				.map( ( one ) => one.trim().split( /\s+/ )[ 0 ] ),
		]
			.filter( ( one ): one is string => !! one )
			.map( ( one ) => new URL( one, 'http://localhost' ).pathname );
	// The picture the chosen card shows on a step.
	const chosen = async ( page: Page, step: string ) => {
		await page.goto( linkTo( { ...picks, step } ) );
		const photo = page
			.locator( '.cbuild-card--chosen .cbuild-card__photo' )
			.first();
		await expect( photo ).toBeVisible();
		await expect.poll( () => loaded( photo ) ).toBe( true );
		return markup( photo );
	};

	test( "shows each part's card picture on its row, and keeps the place on a row with none", async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip(
			! javaScriptEnabled,
			'Measured by a script in the page; the review is the server’s, the same without one.'
		);
		const deck = await chosen( page, 'deck' );
		const trucks = await chosen( page, 'trucks' );

		await page.goto( linkTo( { ...picks, step: 'review' } ) );
		const rows = page.locator( '.cbuild-review__items > li' );
		await expect( rows.first() ).toBeVisible();
		const thumbs = rows.locator( '.cbuild-review__photo' );
		await expect( thumbs ).toHaveCount( await rows.count() );
		for ( const thumb of await thumbs.all() ) {
			await expect(
				thumb,
				'decorative: the name is beside it'
			).toHaveAttribute( 'alt', '' );
		}

		for ( const [ slot, card ] of [
			[ 'Deck', deck ],
			[ 'Trucks', trucks ],
		] as const ) {
			const photo = row( page, slot ).locator( '.cbuild-review__photo' );
			await expect( photo ).toBeVisible();
			await expect.poll( () => loaded( photo ) ).toBe( true );
			expect(
				await markup( photo ),
				`the ${ slot }' card's picture, its renditions and sizes`
			).toEqual( card );
			const shown = await photo.evaluate(
				( img: HTMLImageElement ) => new URL( img.currentSrc ).pathname
			);
			expect(
				files( card.srcset, card.src ),
				`the ${ slot }' row shows one of its card's files`
			).toContain( shown );
		}
		await expect(
			row( page, 'Hardware' ).locator( '.cbuild-review__photo' ),
			'the bolts have no picture'
		).toBeHidden();

		// Every row's place is the same 3rem square, a picture in it or not.
		const boxes = await rows.evaluateAll( ( items ) => {
			const rem = parseFloat(
				getComputedStyle( document.documentElement ).fontSize
			);
			return items.map( ( item ) => {
				const box = item
					.querySelector( '.cbuild-review__thumb' )
					?.getBoundingClientRect();
				return [
					Math.round( ( ( box?.width ?? 0 ) / rem ) * 100 ) / 100,
					Math.round( ( ( box?.height ?? 0 ) / rem ) * 100 ) / 100,
				];
			} );
		} );
		expect( boxes ).toEqual( boxes.map( () => [ 3, 3 ] ) );
		await axe( page, 'the review with its thumbnails', '.cbuild-review' );
	} );

	// Every file held back until the review is in view, so its rows are laid out before any thumbnail comes, as the
	// cards' pictures are tested (#131): the list keeps its height as each loads, and in Chromium, which reports layout
	// shifts, nothing in the review moves.
	test( 'moves nothing as the thumbnails load', async ( {
		page,
		browserName,
		javaScriptEnabled,
	} ) => {
		test.skip(
			! javaScriptEnabled,
			'Each picture is waited for by a script in the page; the layout is the stylesheet’s, the same without one.'
		);
		let release = (): void => undefined;
		const gate = new Promise< void >( ( resolve ) => {
			release = resolve;
		} );
		await page.route(
			/\/wp-content\/uploads\/.*\.(png|jpe?g|webp)$/,
			async ( route ) => {
				await gate;
				await route.continue();
			}
		);
		// The review's own shifts (support/shifts.ts, D-3434): a theme's header settling as its font arrives is the
		// theme's.
		await page.addInitScript( recordShifts, [ '.cbuild-review' ] );
		// The page's own pictures are held too, so its load event waits on the gate: the builder's ready mark instead.
		await page.goto( linkTo( { ...picks, step: 'review' } ), {
			waitUntil: 'domcontentloaded',
		} );
		await page.waitForSelector( '.cbuild[data-ready]' );
		const items = page.locator( '.cbuild-review__items' );
		await expect( items ).toBeVisible();
		await items.evaluate( ( list ) =>
			list.scrollIntoView( { block: 'start' } )
		);
		const height = async () =>
			items.evaluate( ( list ) => list.getBoundingClientRect().height );
		// The fonts that are loading, not document.fonts.ready: WebKit holds that until the page's load event, which waits
		// on the gate.
		await page.evaluate( () =>
			Promise.all(
				[ ...document.fonts ]
					.filter( ( font ) => 'loading' === font.status )
					.map( ( font ) => font.loaded )
			)
		);
		const before = await height();
		// From the gate's release on, once the fonts are in: the theme's font arriving reflows the review's own words
		// too, before any thumbnail could load (D-424).
		const from = await pageNow( page );
		release();
		const photos = page.locator( '.cbuild-review__photo:not([hidden])' );
		const count = await photos.count();
		expect( count, 'thumbnails to load' ).toBeGreaterThan( 0 );
		for ( let at = 0; at < count; at++ ) {
			const photo = photos.nth( at );
			await photo.evaluate( ( image ) =>
				image.scrollIntoView( { block: 'center' } )
			);
			await expect
				.poll( () =>
					photo.evaluate(
						( image ) =>
							( image as HTMLImageElement ).complete &&
							( image as HTMLImageElement ).naturalWidth > 0
					)
				)
				.toBe( true );
		}
		// Two frames for the last picture's paint, and its shift if it made one.
		await page.evaluate(
			() =>
				new Promise( ( resolve ) =>
					requestAnimationFrame( () =>
						requestAnimationFrame( resolve )
					)
				)
		);
		expect( await height(), 'the list as tall as before' ).toBeCloseTo(
			before,
			1
		);
		if ( 'chromium' === browserName ) {
			const ours = await shiftsOf( page, {
				since: from,
				within: '.cbuild-review',
			} );
			expect( shiftTotal( ours ), movedSaid( ours ) ).toBe( 0 );
		}
	} );

	// tests/e2e/mu-plugins/cbuild-e2e-flag.php flags the deck by cbuild_part_classes and blurs what it reaches, either
	// way Mature Content does: as a whole (`mcw-mature`), every picture of it; or in its layer image alone
	// (`mcw-mature-layer`), the pictures marked drawn and the board, its photo left sharp (D-398). The 8.0 in deck's
	// row shows its layer image, as its card does; the 8.25 in deck has none, so its row shows its photo.
	for ( const [ flag, cookie ] of [
		[ 'as a whole', 'cbuild_e2e_flag' ],
		[ 'in its layer image alone', 'cbuild_e2e_flag_layer' ],
	] as const ) {
		test( `blurs a flagged part's thumbnail, as Mature Content blurs a deck flagged ${ flag }`, async ( {
			page,
			context,
			baseURL,
		} ) => {
			const layer = 'cbuild_e2e_flag_layer' === cookie;
			const photo = ( slot: string ) =>
				row( page, slot ).locator( '.cbuild-review__photo' );
			const filter = ( slot: string ) =>
				photo( slot ).evaluate(
					( img ) => getComputedStyle( img ).filter
				);
			for ( const [ deck, drawn ] of [
				[ id( 'builder-test-deck-8-0' ), true ],
				[ id( 'builder-test-deck-8-25' ), false ],
			] as const ) {
				await context.clearCookies( { name: cookie } );
				await context.addCookies( [
					{
						name: cookie,
						value: String( deck ),
						url: baseURL || SITE,
					},
				] );
				await page.goto( linkTo( { ...picks, deck, step: 'review' } ) );
				await expect( photo( 'Deck' ) ).toBeVisible();
				await expect( photo( 'Deck' ) ).toHaveClass(
					layer
						? /(^| )cbuild-e2e-flagged-layer( |$)/
						: /(^| )cbuild-e2e-flagged( |$)/
				);
				if ( drawn ) {
					await expect(
						photo( 'Deck' ),
						'its layer image, marked as its card is'
					).toHaveClass( /(^| )cbuild-review__photo--drawn( |$)/ );
				} else {
					await expect(
						photo( 'Deck' ),
						'its photo'
					).not.toHaveClass( /cbuild-review__photo--drawn/ );
				}
				if ( drawn || ! layer ) {
					expect(
						await filter( 'Deck' ),
						drawn
							? 'the flagged layer image'
							: 'the deck flagged whole'
					).toMatch( /^blur\(/ );
				} else {
					expect(
						await filter( 'Deck' ),
						'a photo stays sharp when only the layer image is flagged'
					).toBe( 'none' );
				}
				expect(
					await filter( 'Trucks' ),
					'the trucks, not flagged'
				).toBe( 'none' );
			}
		} );
	}
} );

/**
 * #135 (D-394 to D-397): smart swaps. On the review the same board for less, and under each row its part for less and
 * the next better one; on a step, under the picked card. Each is a link, so it works without the script; one press
 * swaps, the total changes by what the control said, and one Undo puts the build back. With the script, focus goes
 * to the notice that says the swap, then back to the control after Undo. A kit with its switch off shows none.
 */
test.describe( 'Smart swaps (#135)', () => {
	// A card's height in the step's list, the sold-out cards' closed list left out. It must be shown: a card not drawn
	// measures 0, which would say nothing.
	const height = async ( page: Page, name: string ): Promise< number > => {
		const card = page
			.locator( '.cbuild-cards:not(.cbuild-cards--sold-out) > li' )
			.filter( { hasText: name } );
		await expect( card ).toHaveCount( 1 );
		await expect( card ).toBeVisible();
		return card.evaluate( ( li ) => li.getBoundingClientRect().height );
	};
	// The 54s and the 1.25 in bolts: the 52s are $2 less and the 1 in bolts $1 less, and both fit; nothing better fits
	// (the 56s are sold out, the 58s need risers, and no bolt is longer).
	const picks = {
		...fullBuild(),
	};
	// An amount of money in a text, in minor units, in either language's way of writing it.
	const money = ( text: string ): number => {
		const found = text.match( /\d+[.,]\d{2}/ );
		expect( found, `an amount in "${ text }"` ).not.toBeNull();
		return Number( ( found?.[ 0 ] ?? '' ).replace( /\D/g, '' ) );
	};
	const total = async ( page: Page ): Promise< number > =>
		money(
			( await page.locator( '.cbuild-review__total' ).textContent() ) ??
				''
		);
	const row = ( page: Page, slot: string ) =>
		page.locator( '.cbuild-review__items > li' ).filter( {
			has: page.locator( '.cbuild-review__slot', { hasText: slot } ),
		} );
	// The kit's Offer smart swaps alone, put back after, as the width guide's is (D-721).
	const offerSwaps = ( on: boolean ) =>
		settingKept( 'e2e_swaps_for_cbuild', 'swaps', on ? 'true' : 'false' );
	test.afterAll( () => settingPutBack( 'e2e_swaps_for_cbuild', 'swaps' ) );

	test( 'the same board for less swaps the build, the total falls by what it said, and Undo puts it back', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		await page.goto( linkTo( { ...picks, step: 'review' } ) );
		const board = page.locator( '#cbuild-swap-board' );
		await expect( board ).toBeVisible();
		await expect( board ).toHaveAttribute( 'rel', 'nofollow' );
		const said = money( ( await board.textContent() ) ?? '' );
		expect( said, 'the wheels $2 less and the bolts $1' ).toBe( 300 );
		const before = await total( page );
		await expect(
			row( page, 'Wheels' ).locator( '.cbuild-swap' ),
			'the wheels for less alone: nothing better fits'
		).toHaveCount( 1 );
		await expect(
			row( page, 'Deck' ).locator( '.cbuild-swap' )
		).toHaveCount( 0 );
		await expect( page.locator( '.cbuild-swapped' ) ).toBeHidden();
		if ( javaScriptEnabled ) {
			await axe( page, 'the review with smart swaps', '.cbuild-review' );
		}

		await board.click();
		const notice = page.locator( '.cbuild-swapped' );
		await expect( notice ).toBeVisible();
		await expect.poll( () => total( page ) ).toBe( before - said );
		await expect(
			row( page, 'Wheels' ).locator( '.cbuild-review__name' )
		).toContainText( '52' );
		await expect(
			row( page, 'Hardware' ).locator( '.cbuild-review__name' )
		).toHaveText( /\b1$/ );
		await expect(
			page.locator( '#cbuild-swap-board' ),
			'nothing left for less'
		).toBeHidden();
		expect(
			new URL( page.url() ).searchParams.get( 'cbuild[_undo][wheels]' )
		).toBe( String( picks.wheels ) );
		if ( javaScriptEnabled ) {
			await expect(
				notice,
				'focus on what the swap did, beside its Undo'
			).toBeFocused();
			// The notice is focused and read; the polite status says the build and its total alone, so the swap is
			// not heard twice (D-432).
			const swappedText =
				( await notice
					.locator( '.cbuild-swapped__text' )
					.textContent() ) ?? '';
			expect( swappedText ).not.toBe( '' );
			await expect( page.locator( '.cbuild__status' ) ).toContainText(
				'Total'
			);
			await expect( page.locator( '.cbuild__status' ) ).not.toContainText(
				swappedText
			);
			await axe( page, 'the review after a swap', '.cbuild__body' );
		}

		await notice.locator( '.cbuild-swapped__undo' ).click();
		await expect( notice ).toBeHidden();
		await expect.poll( () => total( page ) ).toBe( before );
		await expect(
			row( page, 'Wheels' ).locator( '.cbuild-review__name' )
		).toContainText( '54' );
		expect(
			new URL( page.url() ).searchParams.get( 'cbuild[_undo][wheels]' ),
			'nothing left to undo'
		).toBeNull();
		if ( javaScriptEnabled ) {
			await expect(
				page.locator( '#cbuild-swap-board' ),
				'focus back on the swap'
			).toBeFocused();
			// Back undoes too: the swap was a step of the history.
			await board.click();
			await expect( notice ).toBeVisible();
			await page.goBack();
			await expect( notice ).toBeHidden();
			await expect.poll( () => total( page ) ).toBe( before );
		}
	} );

	test( 'the picked card offers its swap, plain cards none and no taller, and Undo comes back to it', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		// With nothing picked on the step, no swap anywhere.
		const { wheels, ...rest } = picks;
		expect( wheels ).toBeGreaterThan( 0 );
		await page.goto( linkTo( { ...rest, step: 'wheels' } ) );
		await expect( page.locator( '.cbuild-swap:visible' ) ).toHaveCount( 0 );

		await page.goto( linkTo( { ...picks, step: 'wheels' } ) );
		const chosen = page.locator( '.cbuild-card--chosen' );
		const swap = chosen.locator( '.cbuild-swap' );
		await expect( swap ).toHaveCount( 1 );
		await expect( swap ).toHaveAttribute( 'id', 'cbuild-swap-wheels-less' );
		await expect(
			page.locator(
				'.cbuild-cards > li:not(.cbuild-card--chosen) .cbuild-card__swaps:not([hidden])'
			)
		).toHaveCount( 0 );
		if ( javaScriptEnabled ) {
			await axe( page, 'the picked card with its swap', '.cbuild-step' );
		}

		await swap.click();
		const notice = page.locator( '.cbuild-swapped' );
		await expect( notice ).toBeVisible();
		await expect( page.locator( '.cbuild-card--chosen' ) ).toContainText(
			'52'
		);
		if ( javaScriptEnabled ) {
			await expect( notice ).toBeFocused();
		}
		await notice.locator( '.cbuild-swapped__undo' ).click();
		await expect( notice ).toBeHidden();
		await expect( page.locator( '.cbuild-card--chosen' ) ).toContainText(
			'54'
		);
		if ( javaScriptEnabled ) {
			await expect(
				page.locator( '#cbuild-swap-wheels-less' ),
				'focus back on the swap'
			).toBeFocused();
		}
	} );

	test( 'a kit with Offer smart swaps off shows no swap control and leaves no room for one', async ( {
		page,
	} ) => {
		// The 58s' card, a plain card, on the wheels step with the 54s picked and their swap on offer. Measured here, so
		// the test holds when it runs alone (D-430).
		offerSwaps( true );
		await page.goto( linkTo( { ...picks, step: 'wheels' } ) );
		await expect(
			page.locator( '.cbuild-card--chosen .cbuild-swap' )
		).toHaveCount( 1 );
		const plainBeside = await height( page, 'wheels 58' );

		offerSwaps( false );
		await page.goto( linkTo( { ...picks, step: 'review' } ) );
		await expect( page.locator( '.cbuild-review__total' ) ).toBeVisible();
		await expect( page.locator( '.cbuild-swap:visible' ) ).toHaveCount( 0 );
		await expect( page.locator( '.cbuild-review__board' ) ).toBeHidden();
		for ( const swaps of await page
			.locator( '.cbuild-review__swaps' )
			.all() ) {
			await expect( swaps ).toBeHidden();
		}
		await page.goto( linkTo( { ...picks, step: 'wheels' } ) );
		await expect( page.locator( '.cbuild-card--chosen' ) ).toBeVisible();
		await expect( page.locator( '.cbuild-swap:visible' ) ).toHaveCount( 0 );
		expect(
			await height( page, 'wheels 58' ),
			'a plain card no taller beside a swap than with none'
		).toBeCloseTo( plainBeside, 0 );
	} );
} );
