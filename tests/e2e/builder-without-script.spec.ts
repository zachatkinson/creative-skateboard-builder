/**
 * The builder on the fixture's kit: the page and the review with no script, which the server renders whole.
 */
import { fullBuild } from './support/builds';
import { BUILDER_KIT_PAGE } from './support/fixture';
import { test, expect, answered } from './support/test';
import {
	fixture,
	id,
	linkTo,
	heading,
	next,
	ride,
	widthFirst,
	pickDeck,
	build,
} from './support/builder';
import { addRisersOpensStep } from './support/builder-spec';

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
		// The 1.14.0 rotation's ROT-F-402: the summary takes focus on the page the server answers with, as the spec's
		// "an error summary that takes focus" has it, not only after a move in the page.
		await expect( summary ).toBeFocused();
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
		// The width first (D-241): no deck is listed until one is pressed, a button of the step's GET form, the three
		// widths and All widths (#381).
		await expect( page.locator( '.cbuild-width__option' ) ).toHaveCount(
			4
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
		// The 8.5 deck's card beside the 8.0 deck: an address naming both keeps it (D-301), where the builder's own
		// width would clear it first (D-4032), and Undo would then go back to no deck.
		await page.goto(
			linkTo( {
				deck: id( 'builder-test-deck-8-0' ),
				trucks: id( 'builder-test-trucks-139' ),
				step: 'deck',
				_width: '8.5in',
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
		await widthFirst( page, info.project.name );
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
			4
		);
	} );
} );
