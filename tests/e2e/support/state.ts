/**
 * A press the state route answers, for a browser test: the route's own answer waited for, then what it draws (#227).
 *
 * Under three lanes' load a lane's site answered a request in up to 10 s (#226), past an expect's 5 s, and a test that
 * looked for the drawn step straight after the press gave up while the answer was still on its way. The route's 200
 * says the answer came, for as long as the test runs; what it draws is then looked for with nothing left to wait on.
 */
import { expect, type Page } from '@playwright/test';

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
 * Press, and wait until the builder has drawn the answer: the `cbuild:rendered` it sends once a view is drawn (#143,
 * D-376), heard after the press, for as long as the test runs. `aria-busy` read straight after a press said nothing: a watch sets it a frame late,
 * and a pick asks the route only once the shopper stops picking, so it read "false" before the answer had begun
 * (TEST-2, TEST-3, D-3200). An answer the builder holds ahead, as Next's, is drawn with no request, and heard the same.
 *
 * @param page  The page.
 * @param press What asks for the answer: a pick, Next, a filter.
 */
export async function answerDrawn(
	page: Page,
	press: () => Promise< unknown >
): Promise< void > {
	await page.evaluate( () => {
		const seen = window as Window & { cbuildDrawn?: number };
		if ( undefined === seen.cbuildDrawn ) {
			document.addEventListener( 'cbuild:rendered', () => {
				seen.cbuildDrawn = ( seen.cbuildDrawn ?? 0 ) + 1;
			} );
		}
		seen.cbuildDrawn = 0;
	} );
	await press();
	// For as long as the test runs, as the route's own answer is waited for above (#227).
	await page.waitForFunction(
		() =>
			( ( window as Window & { cbuildDrawn?: number } ).cbuildDrawn ??
				0 ) > 0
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
