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
