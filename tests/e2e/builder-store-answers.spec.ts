/**
 * The builder's store and its route: picks answered once, the pending state, the limits and failures of the route, and Next pressed while an answer is on its way.
 */
import { axe } from './support/axe';
import { addedToCart } from './support/cart';
import { twoFrames } from './support/shifts';
import { clockTaken, holdState, pastLimit } from './support/state';
import { test, expect, answered } from './support/test';
import { fetchHeld } from './support/held';
import {
	fixture,
	id,
	linkTo,
	heading,
	next,
	choose,
	ride,
	build,
	settled,
	isRoute,
	mark,
	stayed,
} from './support/builder';
import { beforeEachStoreTest, pickDeckHeld } from './support/builder-store';

test.describe( 'The builder with JavaScript', () => {
	beforeEachStoreTest();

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
		await ride( page, '8″' );
		const release = await holdState( page );
		const deck = page.getByRole( 'radio', {
			name: 'Choose Builder test deck 8.0',
		} );
		const asked = await clockTaken( page );
		await deck.check();
		const builder = page.locator( '.cbuild' );
		await expect( builder ).toHaveAttribute( 'aria-busy', 'true' );
		// In English in every project, fr-ca's included: french.spec.ts reads it in French.
		const late = 'The shop did not answer in time. Try again in a moment.';
		await pastLimit( page, asked, async () => {
			await expect(
				page.locator( '.cbuild__limited' ),
				'not before the limit'
			).not.toHaveText( late );
			await expect( builder ).toHaveAttribute( 'aria-busy', 'true' );
		} );
		await expect( page.locator( '.cbuild__limited' ) ).toHaveText( late );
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
		const release = await holdState( page );
		const button = page.locator( '.cbuild-width__option', {
			has: page.locator( '.cbuild-chip__text', { hasText: /^8″$/ } ),
		} );
		const asked = await clockTaken( page );
		await button.click();
		// In English in every project, fr-ca's included: french.spec.ts reads it in French.
		const late = 'The shop did not answer in time. Try again in a moment.';
		await pastLimit( page, asked );
		await expect( page.locator( '.cbuild__limited' ) ).toHaveText( late );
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
							// Fixed wait: the Mini-Cart's event held 150 ms, as a slow theme sends it; the span is the case.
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
			// Each text the status region takes, from here on, so the add can be seen said once (TJS-26).
			await page.evaluate( () => {
				const region = document.querySelector( '.cbuild__status' )!;
				const said: string[] = [];
				( window as unknown as { cbuildSaid: string[] } ).cbuildSaid =
					said;
				new MutationObserver( () => {
					const now = region.textContent ?? '';
					if ( said.at( -1 ) !== now ) {
						said.push( now );
					}
				} ).observe( region, {
					childList: true,
					characterData: true,
					subtree: true,
				} );
			} );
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
			await twoFrames( page );
			expect(
				(
					await page.evaluate(
						() =>
							( window as unknown as { cbuildSaid: string[] } )
								.cbuildSaid
					)
				).filter( ( text ) => 'The build is in your cart.' === text ),
				'the add said once'
			).toHaveLength( 1 );
		} );
	}
} );
