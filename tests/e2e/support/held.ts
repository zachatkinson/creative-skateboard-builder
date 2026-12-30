import { DROPPED } from './cli';
import { STATE } from './state';
import type { Page, Route } from '@playwright/test';
import { shiftsOf, recordShifts } from './shifts';

/**
 * A press measured as the demo answers it (D-406). On the demo the state route answers 0.9 to 1.3 s after a press,
 * past the 500 ms after an input that CLS leaves out, so whatever the answer moves counts. The local sites answer
 * within that window, and F30 (Cowork's review of 1.2.0) slipped past every layout-shift test that way. These hold the
 * answer, put a theme's header above the builder where a test asks, and read the shifts CLS counts that the builder
 * takes part in.
 */

/** A layout shift CLS counts: one with no recent input. */
export interface Shift {
	/** When, in the page's milliseconds. */
	at: number;
	value: number;
	/** Each node moved, as its first class and its top before and after. */
	sources: string[];
	/** Whether a node moved is the builder or inside it. */
	builder: boolean;
}

/** The shifts read after a press. */
export interface Measured {
	/** The builder's own shifts, summed: those with a node of the builder among their sources. */
	counted: number;
	/** Those shifts. */
	shifts: Shift[];
	/** Shifts of the page's own, outside the builder, which are not counted. */
	outside: Shift[];
	/** The shifts in words, for an annotation or a message. */
	said: string;
}

/** The answer's JSON, as a test may change it before the page has it. */
export type Answer = Record< string, unknown >;

/** Answers held, and how to let them go. */
export interface Held {
	/** Let the answers through again. */
	release: () => Promise< void >;
	/** Wait until no answer is held: a press the store waits for without saying it is busy, as Next asked ahead. */
	drained: () => Promise< void >;
}

/** What Playwright says of a fetch cut short because its test, page or context has ended. */
const TEST_ENDED =
	/Test ended|has been closed|Request context disposed|Target closed/i;

/**
 * A held route's answer from the site, or null once its test has ended (#357): a test that lets a held answer go as
 * its last line can end with the fetch still in flight, and an unguarded fetch then fails it with "Test ended". The
 * route is left aborted, so the page waits on nothing. A GET whose connection the site dropped is asked once again.
 *
 * @param  route   The route held.
 * @param  options What `route.fetch()` takes.
 * @return The answer, or null where the test has ended.
 * @throws {Error} Any other failure to fetch, its cause as Playwright words it, so a site that cannot be reached fails
 *                 the test at the fetch and not later on what the page drew (the 1.12.0 release audit's T-12, D-3731).
 */
export async function fetchHeld(
	route: Route,
	options?: Parameters< Route[ 'fetch' ] >[ 0 ]
): Promise< Awaited< ReturnType< Route[ 'fetch' ] > > | null > {
	const asked = () => route.fetch( options );
	const answer = await asked()
		.catch( ( error: unknown ) => {
			// A connection the site dropped, as the lane's site does under a whole browser run, is asked once again
			// where the request is a GET, which asks nothing done (D-575's rule, as cli.ts keeps it). A POST is
			// raised, as the site may have acted on it.
			const method = options?.method ?? route.request().method();
			if ( DROPPED.test( String( error ) ) && 'GET' === method ) {
				return asked();
			}
			throw error;
		} )
		.catch( ( error: unknown ) => {
			if ( ! TEST_ENDED.test( String( error ) ) ) {
				throw error;
			}
			return null;
		} );
	if ( ! answer ) {
		await route.abort( 'failed' ).catch( () => null );
	}
	return answer;
}

/**
 * Hold each answer of the state route for `delay` ms, as the demo's host takes. `edit` may change an answer's JSON
 * before the page has it.
 *
 * @param page          The page.
 * @param options       How long, and what to change.
 * @param options.delay The hold, in ms: 1 s by default, the middle of the demo's 0.9 to 1.3 s.
 * @param options.edit  A change to each answer's JSON.
 */
export async function holdAnswers(
	page: Page,
	{
		delay = 1000,
		edit,
	}: { delay?: number; edit?: ( answer: Answer ) => void } = {}
): Promise< Held > {
	// The state route under pretty or plain permalinks, as stateAnswered() reads it: a path ending in /state held
	// nothing under plain ones, and said nothing (the 1.9.0 audit's ALL-H4-5).
	const state = ( url: URL ) => STATE.test( url.href );
	let holding = 0;
	let held = 0;
	const pass = async ( route: Route ) => {
		held++;
		const answer = await fetchHeld( route );
		// Fixed wait: the delay is what the caller asked the held answer to take.
		await new Promise( ( done ) => setTimeout( done, delay ) );
		if ( ! answer ) {
			return;
		}
		if ( ! edit ) {
			await route.fulfill( { response: answer } ).catch( () => null );
			return;
		}
		const json = ( await answer.json() ) as Answer;
		edit( json );
		await route.fulfill( { response: answer, json } ).catch( () => null );
	};
	const hold = async ( route: Route ) => {
		holding++;
		try {
			await pass( route );
		} finally {
			holding--;
		}
	};
	await page.route( state, hold );
	return {
		release: async () => {
			await page.unroute( state, hold );
			if ( 0 === held ) {
				throw new Error(
					'holdAnswers() held no answer of the state route: its pattern matched no request.'
				);
			}
		},
		drained: async () => {
			while ( holding > 0 ) {
				// Fixed wait: the poll's interval while an answer is still held; drained() ends when none is.
				await new Promise( ( done ) => setTimeout( done, 50 ) );
			}
		},
	};
}

/**
 * Put a theme's header of `height` px just above the builder, and scroll the page to its top, as a shop's page opens:
 * on the demo, Kadence's header puts the builder's rail at 129 px (F31). It resolves once two frames have been drawn
 * after it, so the header's own shift is over before a test starts counting: on a loaded runner its frame came after
 * the test's clock was read, and its 0.10 was counted as the builder's (#246).
 *
 * @param page   The page.
 * @param height The header's height, in CSS pixels.
 */
export async function themeHeader(
	page: Page,
	height: number
): Promise< void > {
	await page.locator( '.cbuild' ).evaluate( ( builder, tall ) => {
		const header = document.createElement( 'div' );
		header.className = 'cbuild-e2e-header';
		header.style.blockSize = `${ tall }px`;
		builder.before( header );
		header.scrollIntoView( { block: 'start' } );
		return new Promise( ( done ) =>
			requestAnimationFrame( () => requestAnimationFrame( done ) )
		);
	}, height );
}

/**
 * Start reading the layout shifts CLS counts, those with no recent input, from the second frame on: a change the
 * test made just before is drawn, and its shift over, before the reading starts (#246).
 *
 * @param page The page.
 */
export async function watchShifts( page: Page ): Promise< void > {
	await page.evaluate(
		() =>
			new Promise( ( done ) =>
				requestAnimationFrame( () => requestAnimationFrame( done ) )
			)
	);
	// The one recorder (support/shifts.ts, D-3434); what came before is left out by the time a test reads from.
	await page.evaluate( recordShifts, [ '.cbuild' ] );
}

/**
 * The page's clock, to measure a press from.
 *
 * @param page The page.
 */
export function now( page: Page ): Promise< number > {
	return page.evaluate( () => performance.now() );
}

/**
 * The shifts read since `from`, once the page has drawn two more frames for the observer to report.
 *
 * @param page The page.
 * @param from The page's time the press was made at.
 */
export async function shiftsSince(
	page: Page,
	from: number
): Promise< Measured > {
	await page.evaluate(
		() =>
			new Promise( ( done ) =>
				requestAnimationFrame( () => requestAnimationFrame( done ) )
			)
	);
	const all = ( await shiftsOf( page, { since: from } ) ).map(
		( shift ): Shift => ( {
			at: shift.at,
			value: shift.value,
			sources: shift.moved,
			builder: shift.within.includes( '.cbuild' ),
		} )
	);
	const shifts = all.filter( ( shift ) => shift.builder );
	const outside = all.filter( ( shift ) => ! shift.builder );
	const words = ( list: Shift[] ) =>
		list
			.map(
				( shift ) =>
					`+${ Math.round( shift.at - from ) } ms ${ shift.value.toFixed(
						3
					) } [${ shift.sources.join( '; ' ) }]`
			)
			.join( ' | ' );
	const total = shifts.reduce( ( sum, shift ) => sum + shift.value, 0 );
	return {
		counted: total,
		shifts,
		outside,
		said: `${ total.toFixed( 3 ) } ${ words( shifts ) }${
			outside.length
				? ` (outside the builder, not counted: ${ words( outside ) })`
				: ''
		}`,
	};
}

/**
 * Waits until the builder has painted what it was given, where a fixed second stood (the 1.10.0 audit's TEST-3 and
 * ALL-K-8, D-3007): every picture of it that the browser will load is loaded and decoded, none of its animations or
 * transitions that end is still running, and the page's clock is past `least` ms after `from`. Under load a picture
 * came after the second and its shift went unread; on a quiet machine the second waited for nothing.
 *
 * A lazy picture outside the viewport, or not rendered (in a closed `<details>`), is not waited for: the browser does not ask for it. `least` is for a reading
 * of layout shifts, which leaves out the 500 ms after a press: a wait that ended sooner would have measured nothing.
 *
 * @param page  The page.
 * @param from  The page's time the press was made at, where `least` is given.
 * @param least How long after the press the wait lasts at least, in the page's milliseconds.
 */
export async function painted(
	page: Page,
	from = 0,
	least = 0
): Promise< void > {
	await page.evaluate(
		async ( [ since, atLeast ] ) => {
			const builder = document.querySelector( '.cbuild' );
			const wanted = ( picture: HTMLImageElement ): boolean => {
				if ( 'lazy' !== picture.loading || picture.complete ) {
					return true;
				}
				// A picture in a closed <details>, such as the sold-out parts', is not rendered, so the browser does not
				// ask for it, though its box reads as on the screen (D-3121).
				if ( ! picture.checkVisibility() ) {
					return false;
				}
				const box = picture.getBoundingClientRect();
				return (
					box.width > 0 &&
					box.height > 0 &&
					box.bottom > 0 &&
					box.top < window.innerHeight
				);
			};
			const pictures = [
				...( builder?.querySelectorAll( 'img' ) ?? [] ),
			].filter( wanted );
			await Promise.all(
				pictures.map( ( picture ) =>
					picture.complete
						? picture.decode().catch( () => undefined )
						: new Promise< void >( ( done ) => {
								picture.addEventListener(
									'load',
									() => done(),
									{
										once: true,
									}
								);
								picture.addEventListener(
									'error',
									() => done(),
									{
										once: true,
									}
								);
							} )
				)
			);
			await Promise.all(
				( builder?.getAnimations( { subtree: true } ) ?? [] )
					.filter(
						( moving ) =>
							Number.isFinite(
								moving.effect?.getComputedTiming().endTime
							) && 'running' === moving.playState
					)
					.map( ( moving ) =>
						moving.finished.catch( () => undefined )
					)
			);
			const left = since + atLeast - performance.now();
			if ( left > 0 ) {
				// Fixed wait: the rest of the least span the pick must have been held for; the span is the case.
				await new Promise( ( done ) => setTimeout( done, left ) );
			}
			await new Promise( ( done ) =>
				requestAnimationFrame( () => requestAnimationFrame( done ) )
			);
		},
		[ from, least ] as const
	);
}
