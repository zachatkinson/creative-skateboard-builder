/**
 * A press the state route answers, for a browser test: the route's own answer waited for, then what it draws (#227).
 *
 * Under three lanes' load a lane's site answered a request in up to 10 s (#226), past an expect's 5 s, and a test that
 * looked for the drawn step straight after the press gave up while the answer was still on its way. The route's 200
 * says the answer came, for as long as the test runs; what it draws is then looked for with nothing left to wait on.
 */
import type { Page, Request } from '@playwright/test';
import { expect } from './expect';

/** The state route, under pretty or plain permalinks. */
export const STATE = /cbuild(%2F|\/)v1(%2F|\/)kits(%2F|\/)\d+(%2F|\/)state/;

/**
 * Press what asks the state route, and wait for its answer.
 *
 * @param page  The page.
 * @param press What asks: a click on a preset's Start, a pick, Next.
 */
export async function stateAnswered(
	page: Page,
	press: () => Promise< unknown >
): Promise< void > {
	const answered = page.waitForResponse(
		( response ) =>
			STATE.test( response.url() ) &&
			'GET' === response.request().method()
	);
	await press();
	expect( ( await answered ).status(), 'the state route’s answer' ).toBe(
		200
	);
}

/**
 * Press, and wait until the builder has drawn the press's own answer: the `cbuild:rendered` it sends once a view is
 * drawn (#143, D-376), heard after the press, for as long as the test runs. `aria-busy` read straight after a press
 * said nothing: a watch sets it a frame late, and a pick asks the route only once the shopper stops picking, so it
 * read "false" before the answer had begun (TEST-2, TEST-3, D-3200). An answer the builder holds ahead, as Next's, is
 * drawn with no request, and heard the same.
 *
 * Any drawing after the press was once enough, and a drawing still due for an earlier answer passed for the press's
 * own (the 1.11.0 audit's ALL-J-9, D-3431). So the builder settles first: each state request already asked finishes,
 * and two frames pass for its drawing, before the press. A drawing after the press is then the press's own. Matching
 * a drawing to a request after the press could not tell a pick's own request, asked once the shopper stops picking,
 * from the answer the store asks ahead for once it has drawn, which it keeps and never draws. An answer refused or
 * failed draws no view, and is in as it comes; where the store then sends the form, the page the server sends is the
 * answer.
 *
 * @param page  The page.
 * @param press What asks for the answer: a pick, Next, a filter.
 */
export async function answerDrawn(
	page: Page,
	press: () => Promise< unknown >
): Promise< void > {
	trackState( page );
	await settle( page, flights.get( page )! );
	await page.evaluate( () => {
		const seen = window as Window & { cbuildDrawn?: number };
		if ( undefined === seen.cbuildDrawn ) {
			document.addEventListener( 'cbuild:rendered', () => {
				seen.cbuildDrawn = ( seen.cbuildDrawn ?? 0 ) + 1;
			} );
		}
		seen.cbuildDrawn = 0;
	} );
	// Where the route fails, the store sends the form, and the server's page is the answer: a new document, whose
	// own drawing this page's count never hears.
	let loaded = false;
	const load = () => {
		loaded = true;
	};
	// An answer refused or failed draws no view: the builder says so, and the answer is in.
	let refused = false;
	const finished = async ( request: Request ) => {
		if ( STATE.test( request.url() ) && 'GET' === request.method() ) {
			const status = ( await request.response() )?.status() ?? 0;
			if ( 200 !== status ) {
				refused = true;
			}
		}
	};
	const lost = ( request: Request ) => {
		if ( STATE.test( request.url() ) && 'GET' === request.method() ) {
			refused = true;
		}
	};
	page.on( 'domcontentloaded', load );
	page.on( 'requestfinished', finished );
	page.on( 'requestfailed', lost );
	try {
		await press();
		// For as long as the test runs, as the route's own answer is waited for above (#227).
		await expect
			.poll(
				async () =>
					loaded ||
					refused ||
					( await page
						.evaluate(
							() =>
								(
									window as Window & {
										cbuildDrawn?: number;
									}
								 ).cbuildDrawn ?? 0
						)
						// The old document gone mid-read: the next read finds the new one loaded.
						.catch( () => 0 ) ) > 0,
				{ timeout: 0 }
			)
			.toBe( true );
	} finally {
		page.off( 'domcontentloaded', load );
		page.off( 'requestfinished', finished );
		page.off( 'requestfailed', lost );
	}
	if ( loaded ) {
		await page.waitForLoadState( 'load' );
	}
}

/** The state requests each page has asked and not yet had answered, from when its watch began. */
const flights = new WeakMap< Page, Set< Request > >();

/**
 * Watch a page's state requests, for answerDrawn() to let those in flight end before a press (D-3431). The page
 * fixture calls it for every page; a second call does nothing.
 *
 * @param page The page.
 */
export function trackState( page: Page ): void {
	if ( flights.has( page ) ) {
		return;
	}
	const pending = new Set< Request >();
	page.on( 'request', ( request ) => {
		if ( STATE.test( request.url() ) && 'GET' === request.method() ) {
			pending.add( request );
		}
	} );
	const finish = ( request: Request ) => pending.delete( request );
	page.on( 'requestfinished', finish );
	page.on( 'requestfailed', finish );
	flights.set( page, pending );
}

/**
 * Let what the builder was already doing end: the state requests in flight in the page finish, then two frames pass
 * for what their answers draw. The page fixture watches from the page's start; a page a test opens itself is
 * watched from its first call here.
 *
 * @param page    The page.
 * @param pending The state requests heard and not yet finished.
 */
async function settle( page: Page, pending: Set< Request > ): Promise< void > {
	await expect
		.poll( () => pending.size, {
			message: 'the state requests already asked',
			timeout: 0,
		} )
		.toBe( 0 );
	await page.evaluate(
		() =>
			new Promise< void >( ( done ) =>
				requestAnimationFrame( () =>
					requestAnimationFrame( () => done() )
				)
			)
	);
}

/**
 * Count the page's moves from a press on: each load of the page itself and each state request. A press that moved
 * nothing counts 0. Two tests held the same counter (the 1.11.0 audit's ALL-J2-11, D-3437).
 *
 * @param page The page.
 * @return `start()`, called at the press, and `count()`, the moves since.
 */
export function movesFrom( page: Page ): {
	start: () => void;
	count: () => number;
} {
	let moved = 0;
	let counting = false;
	page.on( 'request', ( request ) => {
		if (
			counting &&
			( ( request.isNavigationRequest() &&
				request.frame() === page.mainFrame() ) ||
				STATE.test( request.url() ) )
		) {
			moved++;
		}
	} );
	return {
		start: () => {
			counting = true;
		},
		count: () => moved,
	};
}

/**
 * Hold every state request until the test lets them go, then pass each on; a request the page gave up on meanwhile
 * has no one to answer. Nine tests held the route the same way (D-3439).
 *
 * @param page The page.
 * @return What lets the held requests go.
 */
export async function holdState( page: Page ): Promise< () => void > {
	let release: () => void = () => undefined;
	const held = new Promise< void >( ( done ) => {
		release = done;
	} );
	await page.route( STATE, async ( route ) => {
		await held;
		await route.continue().catch( () => undefined );
	} );
	return () => release();
}

/** How long the store gives the state route to answer: navigate.ts's LIMIT (D-364). */
export const LIMIT = 10_000;

/**
 * The page's clock taken over, Playwright's, so a test reaches the route's limit by moving it on rather than waiting
 * the 10 s out (D-3765). Taken just before the press that asks the route, so what the store times is on it: it runs at
 * the real pace until moved, and the page's frames and timers go on as they did. A time taken before, as a shift's
 * from the page's own clock, stays the browser's.
 *
 * @param page The page.
 * @return The page's time as it is taken, which the press follows.
 */
export async function clockTaken( page: Page ): Promise< number > {
	await page.clock.install();
	return page.evaluate( () => Date.now() );
}

/**
 * The route's limit reached for a press made after `asked`, once the route is asked. The clock is stopped short of the limit, by more than the
 * press can have come after `asked`, and run on a little there, frame by frame, so what an answer would draw is drawn;
 * `before` then reads that nothing is said yet, on a page that cannot move. The clock is then moved past the limit,
 * each timer due by then run in order, and set going again.
 *
 * @param page   The page, its clock taken (clockTaken()).
 * @param asked  The page's time the clock was taken at, before the press.
 * @param before What the test reads short of the limit.
 */
export async function pastLimit(
	page: Page,
	asked: number,
	before: () => Promise< void > = async () => undefined
): Promise< void > {
	// The route asked: a pick waits a moment for the next before it asks, and the clock stopped as it waited would let
	// it ask only once stopped. The builder says it is busy once the shopper has waited longer than that moment.
	await expect( page.locator( '.cbuild' ) ).toHaveAttribute(
		'aria-busy',
		'true'
	);
	await page.clock.pauseAt( asked + LIMIT - SHORT );
	// In steps, each with a trip to the page between, so what a timer set going, a request given up on among it, has
	// its turn in the page's own tasks before the next frame is run.
	for ( let step = 0; step < 4; step++ ) {
		await page.clock.runFor( SHORT / 8 );
		await page.evaluate( () => undefined );
	}
	await before();
	// The press came after `asked`, by as long as the test took to make it: a second more is past the limit.
	await page.clock.runFor( SHORT / 2 + 1000 );
	await page.clock.resume();
}

/**
 * How far short of the limit the clock stops, in ms: more than a press made just after the clock was taken comes after
 * it, so the limit is not reached there.
 */
const SHORT = 200;
