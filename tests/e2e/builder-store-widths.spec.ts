/**
 * The builder's store on decks: the layer a pick swaps, the widths listed and kept open, the change panel and the presets.
 */
import { fullBuild } from './support/builds';
import { holdState } from './support/state';
import { test, expect, inLocale } from './support/test';
import {
	id,
	linkTo,
	heading,
	ride,
	pickDeck,
	isRoute,
	mark,
	stayed,
	startFromStreet,
} from './support/builder';
import { beforeEachStoreTest, pickDeckHeld } from './support/builder-store';

test.describe( 'The builder with JavaScript', () => {
	beforeEachStoreTest();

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
		// The 8.5 deck's card beside the 8.0 deck: an address naming both, as the builder's own width would clear the 8.0
		// deck (D-4032), keeps it, its card saying its width (D-301).
		await page.goto(
			linkTo( {
				deck: id( 'builder-test-deck-8-0' ),
				step: 'deck',
				_width: '8.5in',
			} )
		);
		await page.waitForLoadState( 'load' );
		await mark( page );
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
		const total = page.locator( '.cbuild-bar__amount > span' ).first();
		const was = ( ( await total.textContent() ) ?? '' ).trim();
		await toggle.focus();
		await page.keyboard.press( 'Enter' );
		await expect( toggle ).not.toHaveText( before ?? '' );
		await expect( toggle ).toBeFocused();
		// The status says the build and its new total, the bar's amount, not just any number (TJS-26). The button's
		// words turn at the press, and the bar's amount counts to the new total over some frames: the two are read
		// together until the count has landed on a total the status says.
		const status = page.locator( '.cbuild' ).getByRole( 'status' );
		await expect
			.poll(
				async () => {
					const amount = (
						( await total.textContent() ) ?? ''
					).trim();
					const said = ( await status.textContent() ) ?? '';
					return (
						amount !== was &&
						/\d/.test( amount ) &&
						said.includes( amount )
					);
				},
				{ message: "the status says the bar's new total" }
			)
			.toBe( true );
		expect( await stayed( page ) ).toBe( true );
	} );

	test( 'a wider deck opens the change panel with focus on its heading, and Use these and Undo stay on the page', async ( {
		page,
	} ) => {
		// The 8.5 deck's card beside the 8.0 deck: an address naming both keeps it (D-301), where the builder's own width
		// would clear it (D-4032).
		await page.goto(
			linkTo( {
				deck: id( 'builder-test-deck-8-0' ),
				trucks: id( 'builder-test-trucks-139' ),
				step: 'deck',
				_width: '8.5in',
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
		await expect( page.locator( '.cbuild .cbuild__status' ) ).toHaveText(
			'1 part no longer fits.'
		);
		// The sizing chart's own region, closed, holds no second copy (RR-J-1, D-4227).
		await expect(
			page.locator( '.cbuild-width__guide [role="status"]' ),
			'the closed chart says nothing'
		).toHaveText( '' );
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
		// The 8.5 deck's card beside the 8.0 deck: an address naming both keeps it (D-301), where the builder's own width
		// would clear it (D-4032).
		await page.goto(
			linkTo( {
				deck: id( 'builder-test-deck-8-0' ),
				trucks: id( 'builder-test-trucks-139' ),
				step: 'deck',
				_width: '8.5in',
			} )
		);
		await page.waitForLoadState( 'load' );
		await mark( page );
		// Back leaves the panel for the step as it was just before the pick.
		const before = page.url();
		await pickDeck( page, '8.5' );

		const title = page.locator( '.cbuild-changes' ).getByRole( 'heading', {
			name: 'This change affects parts you chose',
		} );
		await expect( title ).toBeFocused();
		await expect( page ).toHaveTitle( /^Step 1 of 7: Deck - / );
		await expect( page.locator( '.cbuild .cbuild__status' ) ).toHaveText(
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
		await startFromStreet( page ).click();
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
} );
