/**
 * The builder's moments: each step's crossing and a card's settling, and the step that changes at once where the browser has no view transitions.
 */
import { test, expect } from './support/test';
import {
	id,
	linkTo,
	heading,
	pickDeck,
	settled,
	isRoute,
} from './support/builder';
import {
	atStart,
	moment,
	noScriptSkip,
	onlyTransformAndOpacity,
	pickAndStep,
	seen,
	watch,
} from './support/builder-motion';

test.describe( 'Motion', () => {
	noScriptSkip();

	// The 1.7.0 audit's UX-1 (D-1801): the old panel and the new one slide the same way, toward the page's start edge
	// going on and toward its end going back, in a right-to-left page as in a left-to-right one.
	test( "the old panel and the new one slide the same way, in the page's direction", async ( {
		page,
	} ) => {
		await atStart( page );
		const slides = await page.evaluate( () => {
			const root = document.documentElement;
			const probe = document.createElement( 'div' );
			probe.style.cssText =
				'position: fixed; top: 0; left: 50%; width: 10px; height: 10px';
			document.body.append( probe );
			const at = ( name: string, end: boolean ) => {
				probe.style.animation = 'none';
				const still = probe.getBoundingClientRect().left;
				probe.style.animation = `${ name } 1000ms linear both paused`;
				const [ animation ] = probe.getAnimations();
				animation!.currentTime = end ? 1000 : 0;
				const moved = probe.getBoundingClientRect().left - still;
				probe.style.animation = 'none';
				return moved;
			};
			const way = ( back: boolean ) => {
				root.classList.toggle( 'cbuild-back', back );
				const moves = {
					in: at( 'cbuild-panel-in', false ),
					out: at( 'cbuild-panel-out', true ),
				};
				root.classList.remove( 'cbuild-back' );
				return moves;
			};
			const slid = {
				rtl: 'rtl' === getComputedStyle( root ).direction,
				on: way( false ),
				back: way( true ),
			};
			probe.remove();
			return slid;
		} );
		const start = slides.rtl ? 1 : -1;
		expect(
			slides.on,
			'going on, both slide toward the start edge'
		).toEqual( {
			in: -16 * start,
			out: 16 * start,
		} );
		expect( slides.back, 'going back, toward the end edge' ).toEqual( {
			in: 16 * start,
			out: -16 * start,
		} );
	} );

	test( 'the deck settles onto the stage in 280 ms, the total counts to the server’s, and the step crosses over', async ( {
		page,
	} ) => {
		await atStart( page );
		await page.emulateMedia( { reducedMotion: 'no-preference' } );
		await watch( page );
		await pickAndStep( page );
		const { animations, transitions, amounts, places, said } =
			await seen( page );

		const deck = moment( animations, 'cbuild-deck' );
		expect( deck ).toHaveLength( 1 );
		expect( deck[ 0 ]!.duration ).toBe( 280 );
		expect( deck[ 0 ]!.properties.sort() ).toEqual( [
			'opacity',
			'transform',
		] );
		expect( animations.map( ( animation ) => animation.name ) ).toContain(
			'cbuild-settle'
		);
		if (
			await page.evaluate(
				() => 'function' === typeof document.startViewTransition
			)
		) {
			expect( transitions, 'the step crossed over' ).toBeGreaterThan( 0 );
			expect(
				animations.some(
					( animation ) =>
						'cbuild-panel-in' === animation.name &&
						200 === animation.duration
				),
				'the panel slid in for 200 ms'
			).toBe( true );
		}
		onlyTransformAndOpacity( animations );
		// The total counted up from nothing through amounts between, and ended on the server's own string; the
		// frames are hidden from a screen reader, which hears the total from the status region.
		const bar = page.locator( '.cbuild-bar__amount' );
		await expect( bar ).toHaveAttribute( 'aria-hidden', 'true' );
		const total = await bar
			.locator( ':scope > span:first-child' )
			.textContent();
		expect( amounts.at( -1 ) ).toBe( total );
		expect( amounts.length, amounts.join( ' | ' ) ).toBeGreaterThan( 2 );
		// While it counts, the bar, its total and its controls hold the place and size the last amount gives them: no
		// layout shift, which CLS itself leaves out within 500 ms of the press (ROADMAP: Milestone 11).
		const [ inside0, screen0, scroll0 ] = places.at( -1 )!.split( ' | ' );
		expect(
			places.slice( 1 ).filter( ( place ) => {
				const [ inside, screen, scroll ] = place.split( ' | ' );
				return (
					inside !== inside0 ||
					( scroll === scroll0 && screen !== screen0 )
				);
			} ),
			amounts
				.map( ( amount, at ) => `${ amount }: ${ places[ at ] }` )
				.join( '\n' )
		).toEqual( [] );
		// A screen reader hears the total once, from the status region (spec: The counting total; M11 audit, finding
		// 3): the region took the total's sentence once, and held it while the amounts between were drawn.
		const story = said
			.map( ( one ) => `${ one.amount } | ${ one.status }` )
			.join( '\n' );
		const spoken = said
			.map( ( one ) => one.status )
			.filter( ( status, at, all ) => status !== all[ at - 1 ] );
		const between = said.filter(
			( one ) =>
				'' !== one.amount &&
				one.amount !== amounts[ 0 ] &&
				one.amount !== amounts.at( -1 )
		);
		expect( between.length, story ).toBeGreaterThan( 0 );
		// While it counted, the region held one sentence, with the total in it once (the width pressed before the pick
		// said its own total, before the count).
		const held = new Set( between.map( ( one ) => one.status ) );
		expect( held.size, `the status while it counted\n${ story }` ).toBe(
			1
		);
		const sentence = [ ...held ][ 0 ]!;
		expect( sentence.split( 'Total:' ), story ).toHaveLength( 2 );
		// It was set once, not once a frame: the region spoke it once.
		expect(
			spoken.filter( ( status ) => sentence === status ),
			story
		).toHaveLength( 1 );
	} );

	// "Never on load" (M11 audit, finding 8): a card settles when the shopper picks it, not when a link with a pick
	// is loaded and its card is drawn checked; and it still does on a pick.
	test( 'a card settles at a pick, never as a link with a pick loads', async ( {
		page,
	} ) => {
		await page.emulateMedia( { reducedMotion: 'no-preference' } );
		// Every CSS animation that starts on the page, from its first paint.
		await page.addInitScript( () => {
			const started: string[] = [];
			( window as unknown as { started: string[] } ).started = started;
			document.addEventListener(
				'animationstart',
				( event ) => started.push( event.animationName ),
				true
			);
		} );
		const started = () =>
			page.evaluate(
				() => ( window as unknown as { started: string[] } ).started
			);
		await page.goto(
			linkTo( { deck: id( 'builder-test-deck-8-0' ), step: 'deck' } )
		);
		await expect( page.locator( '.cbuild' ) ).toHaveAttribute(
			'data-ready',
			''
		);
		await expect(
			page.getByRole( 'radio', { name: 'Choose Builder test deck 8.0' } )
		).toBeChecked();
		// Two frames for a settle that had started to be seen.
		await page.evaluate(
			() =>
				new Promise( ( done ) =>
					requestAnimationFrame( () => requestAnimationFrame( done ) )
				)
		);
		expect(
			await started(),
			'nothing settles as the page loads'
		).not.toContain( 'cbuild-settle' );
		expect(
			await page.evaluate( () =>
				document
					.getAnimations()
					.map(
						( animation ) =>
							( animation as CSSAnimation ).animationName
					)
			)
		).not.toContain( 'cbuild-settle' );

		await pickDeck( page, '8.25' );
		await expect
			.poll( started, { message: 'the card picked settles' } )
			.toContain( 'cbuild-settle' );
	} );

	test( 'a step changes at once where the browser has no view transitions', async ( {
		page,
	} ) => {
		await atStart( page );
		await page.emulateMedia( { reducedMotion: 'no-preference' } );
		await page.evaluate( () => {
			Object.defineProperty( document, 'startViewTransition', {
				value: undefined,
				configurable: true,
			} );
		} );
		// Next's answer, asked ahead once the deck's answer lights it (D-355): in hand before the press.
		const ahead = page.waitForResponse(
			( response ) =>
				isRoute( response.url() ) &&
				response.url().includes( 'cbuild%5Bstep%5D=trucks' )
		);
		await pickDeck( page, '8.0' );
		await settled( page );
		await expect( page.locator( '.cbuild' ) ).toHaveAttribute(
			'aria-busy',
			'false'
		);
		await ( await ahead ).finished();
		// Watched once the API is gone, so nothing of the watch's own can start a transition; each frame counted, the
		// frame the step's answer came in, and the first frame that shows the new heading (M11 audit, finding 4).
		await watch( page );
		await page.evaluate( () => {
			const record = window as unknown as {
				frame: number;
				answered: number[];
				headed: number;
			};
			record.frame = 0;
			record.answered = [];
			record.headed = -1;
			const was =
				document.querySelector( '.cbuild__heading' )?.textContent;
			const tick = () => {
				record.frame++;
				if (
					record.headed < 0 &&
					document.querySelector( '.cbuild__heading' )
						?.textContent !== was
				) {
					record.headed = record.frame;
				}
				window.requestAnimationFrame( tick );
			};
			window.requestAnimationFrame( tick );
			const own = window.fetch.bind( window );
			window.fetch = async ( ...args: Parameters< typeof fetch > ) => {
				const response = await own( ...args );
				if ( String( args[ 0 ] ).includes( '/cbuild/v1/' ) ) {
					await response.clone().text();
					record.answered.push( record.frame );
				}
				return response;
			};
			// Next's answer is asked ahead once it lights (D-355) and is in hand before the press: the press is the
			// moment the answer is there to show.
			document.addEventListener(
				'click',
				() => record.answered.push( record.frame ),
				{ capture: true }
			);
		} );
		await page
			.locator( '.cbuild' )
			.getByRole( 'button', { name: 'Next: Trucks' } )
			.first()
			.click();
		await expect( heading( page ) ).toHaveText(
			'Step 2 of 7: Choose your trucks'
		);
		const { animations, transitions } = await seen( page );
		expect( transitions, 'no view transition started' ).toBe( 0 );
		expect(
			animations.filter( ( animation ) =>
				[ 'cbuild-panel-in', 'cbuild-panel-out' ].includes(
					animation.name
				)
			),
			'the panel did not slide'
		).toEqual( [] );
		const { answers, headed } = await page.evaluate( () => {
			const record = window as unknown as {
				answered: number[];
				headed: number;
			};
			return { answers: record.answered, headed: record.headed };
		} );
		const answer = answers.filter( ( at ) => at <= headed ).at( -1 );
		expect( answer, `answers at ${ answers.join( ', ' ) }` ).toBeDefined();
		expect(
			headed - answer!,
			'the heading changed in the frame after the answer'
		).toBeLessThanOrEqual( 1 );
		await expect(
			page.evaluate( () =>
				document.documentElement.classList.contains( 'cbuild-crossing' )
			)
		).resolves.toBe( false );
	} );
} );
