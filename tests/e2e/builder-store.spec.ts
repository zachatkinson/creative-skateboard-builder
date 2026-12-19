import { axe } from './support/axe';
import { fullBuild } from './support/builds';
import { addedToCart } from './support/cart';
import { uncovered } from './support/covers';
import { withLook } from './support/look';
import { twoFrames } from './support/shifts';
import * as runnerSpeed from './support/runner-speed';
import { answerDrawn, holdState } from './support/state';
import {
	test,
	expect,
	answered,
	Page,
	emojiDone,
	inLocale,
} from './support/test';
import { fetchHeld } from './support/held';
import {
	fixture,
	id,
	linkTo,
	heading,
	next,
	choose,
	ride,
	widthFirst,
	pickDeck,
	build,
	settled,
	isRoute,
	mark,
	stayed,
} from './support/builder';

/**
 * The builder's steps with its store: a pick, Next and Back answered in place, the step's filters and the bar's total,
 * as a shopper with JavaScript moves through a build. Split from builder.spec.ts by job (the 1.11.0 audit's ALL-J-12,
 * D-3439).
 */

/**
 * Pick a deck as `pickDeck` does, its width pressed first where the deck is not listed, for a test that holds the
 * pick's answer on purpose: nothing is waited for past the check.
 *
 * @param page  The page.
 * @param width The deck's width as its name ends.
 */
async function pickDeckHeld( page: Page, width: '8.0' | '8.25' | '8.5' ) {
	const radio = page.getByRole( 'radio', {
		name: `Choose Builder test deck ${ width }`,
	} );
	if ( ! ( await radio.isVisible() ) ) {
		await ride( page, `${ '8.0' === width ? '8' : width }″` );
	}
	await radio.check();
}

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
					// Fixed wait: the styles are read 50 ms and 600 ms after the click; the two points in time are the case.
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
			const answer = await fetchHeld( route );
			// A request the page has given up on by now, Next's form having moved it on, has no answer to change: its
			// fetch fails, or in Firefox its body is already disposed of when read.
			const json = ( await answer?.json().catch( () => null ) ) as {
				view?: { step?: { hasLead?: boolean; lead?: string } };
			} | null;
			if ( ! answer || ! json ) {
				await route.abort( 'failed' ).catch( () => undefined );
				return;
			}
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
		// The 1.12.0 walkthrough, defect 8: the note's text sat against its own focus ring. The words start a few pixels
		// inside the note's edge, on the side the language starts.
		expect(
			await said.evaluate( ( note ) =>
				parseFloat( getComputedStyle( note ).paddingInlineStart )
			),
			'the note’s padding before its words'
		).toBeGreaterThanOrEqual( 4 );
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
				const answer = await fetchHeld( route );
				await Promise.race( [
					pressed,
					// Fixed wait: the answer is held until the press, and at most 3 s so a missed press fails on what the page drew; a bound, not a wait for the page.
					new Promise( ( done ) => setTimeout( done, 3000 ) ),
				] );
				if ( answer ) {
					await route
						.fulfill( { response: answer } )
						.catch( () => null );
				}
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
		// The answer drawn and laid out, two frames on, not a tenth of a second (SR-3, D-3589).
		await twoFrames( page );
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
		// The 100 ms is scaled by how much slower than the Mac this machine's browser does a fixed piece of work of the
		// pick's kind, timed here before the CPU is slowed, at most 1.5 times: a shared runner, and this Mac while other
		// lanes load it (D-2489, D-3692; as D-171 for the server's benchmarks).
		const runner = runnerSpeed.held(
			100,
			await runnerSpeed.timeRunner( page )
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
		// Event Timing rounds each duration to 8 ms, so a reading is over the limit only when its rounding leaves it
		// over (runnerSpeed.over(), D-3692).
		expect(
			durations.filter( ( took ) =>
				runnerSpeed.over( took, runner.limit )
			)
		).toEqual( [] );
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
