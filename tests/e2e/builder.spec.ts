import { axe } from './support/axe';
import {
	type VariableDeck,
	deleteVariableDeck,
	fullBuild,
	idOf,
	makeVariableDeck,
} from './support/builds';
import { BUILDER_KIT_PAGE } from './support/fixture';
import { now as pageNow } from './support/held';
import { editKitSettings } from './support/kit-settings';
import { withLook } from './support/look';
import {
	shiftsOf,
	movedSaid,
	recordShifts,
	shiftTotal,
} from './support/shifts';
import {
	test,
	expect,
	answered,
	Page,
	type Locator,
	inLocale,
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
