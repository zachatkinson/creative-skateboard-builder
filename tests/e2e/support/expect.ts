/**
 * Playwright's expect, with `expect.poll` asking sooner. Its own intervals are 100, 250, 500 and then 1,000 ms, so a
 * condition met 120 ms after the first ask is seen at 350 ms, and one met at 400 ms at 850 ms: each pick's answer, each
 * cart read and each count a test waited on lost that much (D-3774). The intervals here are a locator assertion's
 * own ramp, 20, 50 and then 100 ms, and a poll that names its own keeps them. What is asked and what passes are
 * unchanged; only how soon it is asked again.
 */
import { expect as playwrightExpect } from '@playwright/test';

/** The waits between a poll's asks, in ms: the last repeats. */
export const POLL_INTERVALS: readonly number[] = [ 20, 50, 100 ];

type Poll = typeof playwrightExpect.poll;

const poll: Poll = ( actual, messageOrOptions ) =>
	playwrightExpect.poll(
		actual,
		'string' === typeof messageOrOptions
			? { message: messageOrOptions, intervals: [ ...POLL_INTERVALS ] }
			: { intervals: [ ...POLL_INTERVALS ], ...messageOrOptions }
	);

/**
 * How often a `waitForFunction` asks, in ms, where it would ask at each frame: WebKit on Linux, as CI's runners, draws
 * each frame in software, slowly, and a wait asked at each frame waited on that drawing (builder-bar's first-frame
 * test 4 s against Chromium's 0.2, D-3774). A condition on the page's state is the same read every 20 ms.
 */
export const WAIT_POLLING = 20;

/** Playwright's expect, its `poll` asking at POLL_INTERVALS unless told otherwise. */
export const expect: typeof playwrightExpect = new Proxy( playwrightExpect, {
	get: ( target, key, receiver ): unknown =>
		'poll' === key ? poll : Reflect.get( target, key, receiver ),
} );
