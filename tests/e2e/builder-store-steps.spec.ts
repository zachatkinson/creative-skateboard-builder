/**
 * The builder's steps with its store: moving from step to step, the focus and the headings each step sets, and Next held until a pick is made.
 */
import { axe } from './support/axe';
import { withLook } from './support/look';
import { test, expect } from './support/test';
import {
	linkTo,
	heading,
	ride,
	widthFirst,
	pickDeck,
	build,
	isRoute,
	mark,
	stayed,
} from './support/builder';
import { beforeEachStoreTest } from './support/builder-store';

test.describe( 'The builder with JavaScript', () => {
	beforeEachStoreTest();

	// Spec: The deck's width first. The step opens on its question alone: no count of decks, and no frame round none.
	test( 'opens the deck step on the width question alone, with no count until a width is picked, with JavaScript', async ( {
		page,
	}, info ) => {
		await widthFirst( page, info.project.name );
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
		// One status region: the builder's. The sizing chart's own, there for while the chart is a modal, is the only
		// other, and says nothing while the chart is closed (RR-J-1, D-4227).
		await expect(
			page.locator( '.cbuild .cbuild__status[role="status"]' ),
			'one status region'
		).toHaveCount( 1 );
		await expect(
			page.locator( '.cbuild [role="status"]' ),
			"the builder's and the sizing chart's, no more"
		).toHaveCount( 2 );
		await expect(
			page.locator( '.cbuild-width__guide [role="status"]' ),
			'the closed chart says nothing'
		).toHaveText( '' );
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
} );
