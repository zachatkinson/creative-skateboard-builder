/**
 * A press the state route answers, for a browser test: the route's own answer waited for, then what it draws (#227).
 *
 * Under three lanes' load a lane's site answered a request in up to 10 s (#226), past an expect's 5 s, and a test that
 * looked for the drawn step straight after the press gave up while the answer was still on its way. The route's 200
 * says the answer came, for as long as the test runs; what it draws is then looked for with nothing left to wait on.
 */
import { expect, type Page, type Request } from '@playwright/test';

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
