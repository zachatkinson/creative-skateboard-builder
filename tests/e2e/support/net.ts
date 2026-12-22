/**
 * The suites' net for the plugin's own failures (AUDIT.md, Resilience: "The browser suites fail on any console error or
 * failed request of the plugin's own"). The 1.9.0 audit's TEST-2 (D-2260) caught a script's exception and its
 * console.error; the 1.11.0 audit's ALL-J-1 found the rest of the rule unkept, and this holds it (D-3430):
 *
 * - **A response of 400 or more**, or a request that failed in the network, on the plugin's files or its REST routes;
 * - **a console warning** logged from the plugin's scripts, the way the builder says it gave up (failure.ts).
 *
 * Only what the shop's server answered counts. The context's route continues every request to the shop (test.ts), and
 * marks it here as it does; a request a test's own route fulfilled or aborted never reaches it, so a test that answers
 * its own 429 or blocks a file says so by the route it wrote. A request the page itself aborted (the store's newer
 * answer overtaking an older one, a navigation away) is the page's choice, not a failure. A failure or warning a test
 * makes the server give on purpose is declared with `expectedFailures` or `expectedWarnings`.
 */
import type { Request, TestInfo } from '@playwright/test';

/** The plugin's own files' path, as a script's stack and its files' addresses name them. */
export const PLUGIN = '/plugins/creative-skateboard-builder/';

/** A failure the server gives on purpose in a test: the address it is at, and its status where it has one. */
export interface ExpectedFailure {
	/** The request's address. */
	url: RegExp;
	/** The response's status: any of 400 or more where none is given. */
	status?: number;
}

/**
 * What the net reads of a test: its ID, which keys its declarations, and its status. A test's own `TestInfo` is one;
 * `support.spec.ts` gives its cases' verdicts one of their own, so they never touch the test's (D-4018).
 */
export type Judged = Pick< TestInfo, 'testId' | 'status' >;

/** What one thing the net heard was. */
export interface Heard {
	/** A response, a request that never got one, a console error or a thrown error, or a console warning. */
	kind: 'response' | 'request' | 'error' | 'warning';
	/** The request's address, for a response or a request. */
	url?: string;
	/** The response's status. */
	status?: number;
	/** What was said: the message and its stack, or the network's error. */
	said: string;
}

/** The requests the shop's server was asked, through the context's route. */
const served = new WeakSet< Request >();

/** Each test's declared failures and warnings, by its ID. */
const declared = new Map<
	string,
	{ failures: ExpectedFailure[]; warnings: RegExp[] }
>();

/**
 * Mark a request as sent on to the shop's server: the context's route calls this as it continues it.
 *
 * @param request The request.
 */
export function sentOn( request: Request ): void {
	served.add( request );
}

/**
 * Whether the shop's server was asked for this request, rather than a test's route answering it.
 *
 * @param request The request.
 */
export function wasSentOn( request: Request ): boolean {
	return served.has( request );
}

/**
 * Whether an address is the plugin's own: one of its files, or one of its REST routes under pretty or plain
 * permalinks.
 *
 * @param url The address.
 */
export function isOurs( url: string ): boolean {
	const address = new URL( url );
	const route = address.searchParams.get( 'rest_route' ) ?? '';
	return (
		address.pathname.includes( PLUGIN ) ||
		address.pathname.includes( '/wp-json/cbuild/' ) ||
		route.startsWith( '/cbuild/' )
	);
}

/**
 * Whether the network's error is an abort: the page let the request go (a newer answer took its place, or the page
 * moved on). Chromium says net::ERR_ABORTED, Firefox NS_BINDING_ABORTED, WebKit "cancelled".
 *
 * @param error The network's error text.
 */
export function isAbort( error: string ): boolean {
	return /ABORTED|cancel/i.test( error );
}

/**
 * Declare the failures a test makes the server give on purpose, so the net lets them through.
 *
 * @param info     The test's info.
 * @param expected Each failure: its address, and its status where it matters.
 */
export function expectedFailures(
	info: Judged,
	...expected: ExpectedFailure[]
): void {
	entry( info ).failures.push( ...expected );
}

/**
 * Declare the console warnings a test makes the plugin give on purpose, so the net lets them through.
 *
 * @param info The test's info.
 * @param said Each warning's words.
 */
export function expectedWarnings( info: Judged, ...said: RegExp[] ): void {
	entry( info ).warnings.push( ...said );
}

/**
 * What is wrong with what the net heard: each thing no declaration lets through, and each declaration nothing
 * answered on a test that otherwise passed, since a test that declares a failure claims it happens (one that skipped
 * or failed before it came has said why already). The test's declarations are then forgotten. A test that skipped
 * itself has nothing wrong: it skips where the page can't do what it tests, often once the page has said so, as the
 * 3D view's "stopped (webgl)" before a test skips on a browser with no WebGL 2.
 *
 * @param info  The test's info.
 * @param heard Everything the net heard.
 */
export function unexpected( info: Judged, heard: Heard[] ): string[] {
	const { failures, warnings } = entry( info );
	declared.delete( info.testId );
	if ( 'skipped' === info.status ) {
		return [];
	}
	const met = new Set< ExpectedFailure | RegExp >();
	const left = heard.filter( ( each ) => {
		const by = declaration( each, failures, warnings );
		if ( undefined !== by ) {
			met.add( by );
		}
		return undefined === by;
	} );
	return [
		...left.map( told ),
		...[ ...failures, ...warnings ]
			.filter( ( each ) => 'passed' === info.status && ! met.has( each ) )
			.map(
				( each ) =>
					`declared, and never heard: ${
						each instanceof RegExp
							? `a warning ${ each }`
							: `a failure at ${ each.url }${
									undefined === each.status
										? ''
										: ` with ${ each.status }`
								}`
					}`
			),
	];
}

/**
 * The declaration that lets one thing heard through, if one does. An error never is.
 *
 * @param heard    What was heard.
 * @param failures The test's declared failures.
 * @param warnings The test's declared warnings.
 */
function declaration(
	heard: Heard,
	failures: ExpectedFailure[],
	warnings: RegExp[]
): ExpectedFailure | RegExp | undefined {
	if ( 'warning' === heard.kind ) {
		return warnings.find( ( words ) => words.test( heard.said ) );
	}
	if ( 'error' === heard.kind ) {
		return undefined;
	}
	return failures.find(
		( failure ) =>
			failure.url.test( heard.url ?? '' ) &&
			( undefined === failure.status || failure.status === heard.status )
	);
}

/**
 * One line for what was heard, for the failure's message.
 *
 * @param heard What was heard.
 */
function told( heard: Heard ): string {
	if ( 'response' === heard.kind ) {
		return `response ${ heard.status } from ${ heard.url }`;
	}
	if ( 'request' === heard.kind ) {
		return `request failed (${ heard.said }): ${ heard.url }`;
	}
	return `${ 'warning' === heard.kind ? 'console warning' : 'error' }: ${
		heard.said
	}`;
}

/**
 * A test's declarations, made where it has none yet.
 *
 * @param info The test's info.
 */
function entry( info: Judged ) {
	let found = declared.get( info.testId );
	if ( undefined === found ) {
		found = { failures: [], warnings: [] };
		declared.set( info.testId, found );
	}
	return found;
}
