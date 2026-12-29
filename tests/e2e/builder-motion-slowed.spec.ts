/**
 * The builder's moments: each moment on a CPU slowed four times.
 */
import { now as pageNow, painted } from './support/held';
import { shiftsOf, recordShifts } from './support/shifts';
import { test, expect, emojiDone } from './support/test';
import { mkdirSync, readFileSync } from 'node:fs';
import path from 'node:path';
import { fixture, linkTo } from './support/builder';
import { momentsOf, noScriptSkip } from './support/builder-motion';

test.describe( 'Motion', () => {
	noScriptSkip();

	// Milestone 11's speed gates (ROADMAP: Milestone 11), as Chrome's guidance measures motion (D-306): with motion on
	// and the CPU slowed four times, each moment's interaction is under 200 ms from the input to the next paint (INP,
	// from Event Timing entries: no new tool); nothing shifts outside the input's 500 ms (CLS); and every animation the
	// trace shows runs on the compositor, off the main thread, so a slow CPU cannot make it stutter, or else changes
	// nothing that shows (Chromium's kAnimationHasNoVisibleChange, as the browser's own view-transition blend). The
	// trace is kept in tmp/motion-traces, which CI keeps as an artifact. The count's own frames, on the main thread,
	// are held still by the deck's test above.
	// @quiet: timed with the runner to itself, no other worker's test running beside it (support/quiet.ts, D-3788).
	test(
		'each moment answers within 200 ms on a CPU slowed four times, shifts nothing, runs on the compositor, and leaves a trace',
		{ tag: '@quiet' },
		async ( { page, browser }, info ) => {
			test.skip(
				! info.project.name.startsWith( 'chromium' ),
				'Only Chromium can slow its CPU and keep a trace (DevTools protocol).'
			);
			test.setTimeout( 180_000 );
			await page.emulateMedia( { reducedMotion: 'no-preference' } );
			const builder = page.locator( '.cbuild' );
			const moments = momentsOf( page );
			const traces = path.join( process.cwd(), 'tmp', 'motion-traces' );
			mkdirSync( traces, { recursive: true } );
			// third_party/blink/renderer/core/animation/compositor_animations.h, FailureReason, as read in the Chromium
			// Playwright brings (159). The enum is Chromium's own, not a promise: a newer major fails here, so the bit is read
			// again before the test trusts it, never silently misread (ALL-J2-16).
			const NO_VISIBLE_CHANGE = 2 ** 17;
			const major = Number( browser.version().split( '.' )[ 0 ] );
			expect(
				major,
				"Chromium's FailureReason bits were read for major 159: check kAnimationHasNoVisibleChange's bit in compositor_animations.h, then move this"
			).toBe( 159 );
			const measured: string[] = [];
			const devtools = await page.context().newCDPSession( page );
			for ( const [ name, link, act ] of moments ) {
				await page.goto(
					null === link ? fixture().page : linkTo( link )
				);
				await expect( builder ).toHaveAttribute( 'data-ready', '' );
				// Each moment is timed, not core's emoji polyfill reading the page as it loads (#49).
				await emojiDone( page );
				await devtools.send( 'Emulation.setCPUThrottlingRate', {
					rate: 4,
				} );
				// The shifts with no recent input, and what moved, from here (support/shifts.ts, D-3434).
				await page.evaluate( recordShifts, [ '.cbuild' ] );
				const since = await pageNow( page );
				await page.evaluate( () => {
					const recorded = window as unknown as {
						interactions: number[];
						frames: number[];
					};
					recorded.interactions = [];
					recorded.frames = [];
					new PerformanceObserver( ( list ) => {
						for ( const entry of list.getEntries() as PerformanceEventTiming[] ) {
							if ( entry.interactionId ) {
								recorded.interactions.push( entry.duration );
							}
						}
					} ).observe( {
						type: 'event',
						durationThreshold: 16,
					} as PerformanceObserverInit );
					// Recorded, not held: the frames over 50 ms, the page's work and WooCommerce's as well as the builder's.
					new PerformanceObserver( ( list ) => {
						for ( const entry of list.getEntries() ) {
							recorded.frames.push( entry.duration );
						}
					} ).observe( { type: 'long-animation-frame' } );
				} );
				const trace = path.join(
					traces,
					`${ info.project.name }-${ name }.json`
				);
				// The moment's answer, drawn, is what the trace must hold: Next's answer is asked ahead, so the press waits for
				// it with the builder not yet busy, and under load it came after the trace had stopped (#278, D-2614). A
				// moment the route answers is waited for until its view is drawn, however long the site takes; the turn
				// and the cart ask it nothing. The cart's add is waited for by its own event: a quick add never makes the
				// builder busy (ROT-F-503), so aria-busy false came before the add's answer and its board's flight.
				const routed = ! [ 'turn', 'cart' ].includes( name );
				const own: Record< string, string > = { cart: 'cbuild:added' };
				const awaited = routed
					? 'cbuild:rendered'
					: ( own[ name ] ?? '' );
				if ( '' !== awaited ) {
					await page.evaluate( ( type ) => {
						(
							window as unknown as { drawn: Promise< void > }
						 ).drawn = new Promise( ( done ) =>
							document.addEventListener( type, () => done(), {
								once: true,
							} )
						);
					}, awaited );
				}
				await browser.startTracing( page, { path: trace } );
				await act();
				if ( '' !== awaited ) {
					await page.evaluate(
						() =>
							( window as unknown as { drawn: Promise< void > } )
								.drawn
					);
				}
				await expect( builder ).toHaveAttribute( 'aria-busy', 'false' );
				// Every moment of the builder's over, the cart's 400 ms the longest, then two frames for the observers to
				// report (TEST-3, D-3007).
				await painted( page );
				await browser.stopTracing();
				const { interactions, frames } = await page.evaluate( () => {
					const recorded = window as unknown as {
						interactions: number[];
						frames: number[];
					};
					return {
						interactions: recorded.interactions,
						frames: recorded.frames,
					};
				} );
				const ours = await shiftsOf( page, { since } );
				const shifts = ours.map( ( shift ) => shift.value );
				const moved = ours.flatMap( ( shift ) => shift.moved );
				await devtools.send( 'Emulation.setCPUThrottlingRate', {
					rate: 1,
				} );
				// Each animation in the trace, by its id: what it animated, and every reason it could not be composited.
				type Event = {
					name?: string;
					id?: string;
					id2?: { local?: string };
					args?: {
						data?: {
							displayName?: string;
							nodeName?: string;
							compositeFailed?: number;
						};
					};
				};
				const events = (
					JSON.parse( readFileSync( trace, 'utf8' ) ) as {
						traceEvents: Event[];
					}
				 ).traceEvents.filter(
					( event ) => 'Animation' === event.name
				);
				const animations = new Map<
					string,
					{ what: string; failed: number[] }
				>();
				for ( const event of events ) {
					const key = event.id2?.local ?? event.id ?? '';
					const one = animations.get( key ) ?? {
						what: '',
						failed: [],
					};
					const data = event.args?.data;
					if ( data?.nodeName ) {
						one.what = `${ data.displayName || '(script)' } on ${
							data.nodeName
						}`;
					}
					if ( data?.compositeFailed ) {
						one.failed.push( data.compositeFailed );
					}
					animations.set( key, one );
				}
				const stuck = [ ...animations.values() ]
					.filter( ( one ) =>
						one.failed.some(
							( reason ) =>
								0 ===
								Math.floor( reason / NO_VISIBLE_CHANGE ) % 2
						)
					)
					.map(
						( one ) => `${ one.what }: ${ one.failed.join( ', ' ) }`
					);
				const longest = Math.max( 0, ...interactions );
				const shifted = shifts.reduce(
					( sum, value ) => sum + value,
					0
				);
				measured.push(
					`${ name }: interaction ${ longest } ms, CLS ${ shifted.toFixed(
						4
					) }, ${ animations.size } animations, ${
						stuck.length
					} off the compositor, longest frame ${ Math.round(
						Math.max( 0, ...frames )
					) } ms`
				);
				expect
					.soft( longest, `${ name }'s interaction` )
					.toBeLessThan( 200 );
				expect
					.soft(
						shifted,
						`${ name }'s layout shift: ${ moved.join( '; ' ) || 'none named' }`
					)
					.toBe( 0 );
				expect
					.soft( stuck, `${ name }'s animations off the compositor` )
					.toEqual( [] );
				expect
					.soft(
						animations.size,
						`${ name }'s trace has its animations`
					)
					.toBeGreaterThan( 0 );
			}
			info.annotations.push( {
				type: 'moments at 4×',
				description: measured.join( '; ' ),
			} );
		}
	);
} );
