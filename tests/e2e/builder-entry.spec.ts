/**
 * The builder on the fixture's kit: every way in by a link, the review with the script, and the width guides.
 */
import { axe } from './support/axe';
import { fullBuild } from './support/builds';
import { withLook } from './support/look';
import { test, expect, inLocale } from './support/test';
import { id, linkTo, heading } from './support/builder';
import {
	addRisersOpensStep,
	settingKept,
	settingPutBack,
} from './support/builder-spec';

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

// Spec (configurator): The deck's width first, from 1.14.0 "I don't know", which opens the sizing chart (#420).
test( 'the width question opens a guide by shoe size', async ( {
	page,
}, info ) => {
	await page.goto( linkTo( {} ) );
	const guide = page.locator( '.cbuild-width__guide' );
	await expect( guide.getByRole( 'table' ) ).toBeHidden();
	// Closed, "I don't know" is a link to the guide open (D-4000).
	await page.locator( '.cbuild-width__ask a' ).click();
	await expect( guide ).toHaveAttribute( 'open', '' );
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
		await page.locator( '.cbuild-width__ask a' ).click();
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
		await expect( guide.locator( '.cbuild-width__heading' ) ).toHaveText(
			''
		);
		await expect( page.locator( '.cbuild-width__ask' ) ).toBeHidden();
		expect( await page.content() ).not.toContain( 'EU 38 to 40' );
	} );
} );
