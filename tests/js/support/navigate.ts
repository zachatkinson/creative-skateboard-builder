/**
 * The navigator as its tests stand it in: a route that answers when the test says so, in the order asked, and the
 * helpers the navigation's tests share (`navigate.test.ts`, `navigate-ahead.test.ts`).
 */
import { expect, vi } from 'vitest';
import {
	LIMIT,
	type Deps,
	type Move,
	type View,
} from '../../../assets/src/builder/navigate';

export const ENDPOINT = 'https://shop.example/wp-json/cbuild/v1/kits/7/state';

export const LATE_WORDS =
	'The shop did not answer in time. Try again in a moment.';

export function view( url: string ): View {
	return { url, step: 'deck' };
}

export function answer( body: unknown, status = 200 ): Response {
	return new Response( JSON.stringify( body ), {
		status,
		headers: { 'Content-Type': 'application/json' },
	} );
}

export interface Harness {
	deps: Deps;
	shown: View[];
	pending: boolean[];
	fallbacks: string[];
	limited: string[];
	pushed: string[];
	replaced: string[];
	asked: URL[];
	inits: Array< RequestInit | undefined >;
	reply: ( response: Response | Error ) => void;
	/** How the store treats history for a view, where it says otherwise than the move. */
	turn?: ( view: View ) => Move[ 'history' ];
}

/**
 * A navigator whose route answers when the test says so, in the order asked.
 * @param endpoint
 */
export function harness( endpoint = ENDPOINT ): Harness {
	const waiting: Array< {
		resolve: ( r: Response ) => void;
		reject: ( e: Error ) => void;
		signal: AbortSignal | undefined;
	} > = [];
	const h: Harness = {
		shown: [],
		pending: [],
		fallbacks: [],
		limited: [],
		pushed: [],
		replaced: [],
		asked: [],
		inits: [],
		reply: ( response ) => {
			const next = waiting.shift();
			if ( ! next ) {
				throw new Error( 'Nothing was asked.' );
			}
			if ( response instanceof Error ) {
				next.reject( response );
			} else {
				next.resolve( response );
			}
		},
		deps: {
			endpoint,
			page: 25,
			locale: 'fr_CA',
			late: LATE_WORDS,
			fetch: ( input, init ) => {
				h.asked.push( new URL( String( input ) ) );
				h.inits.push( init );
				return new Promise( ( resolve, reject ) => {
					const signal = init?.signal ?? undefined;
					waiting.push( { resolve, reject, signal } );
					signal?.addEventListener( 'abort', () =>
						reject( new DOMException( 'Aborted', 'AbortError' ) )
					);
				} );
			},
			show: ( v, history ) => {
				h.shown.push( v );
				return h.turn ? h.turn( v ) : history;
			},
			pending: ( on ) => h.pending.push( on ),
			limited: ( message ) => h.limited.push( message ),
			push: ( url ) => h.pushed.push( url ),
			replace: ( url ) => h.replaced.push( url ),
		},
	};
	return h;
}

export const STEP: Array< [ string, string ] > = [
	[ 'page_id', '25' ],
	[ 'cbuilder', 'not a build' ],
	[ 'cbuild[deck]', '12' ],
	[ 'cbuild[step]', 'trucks' ],
];

export async function settle(): Promise< void > {
	for ( let i = 0; i < 5; i++ ) {
		await Promise.resolve();
	}
}

/**
 * Wait the route out: nothing is given up or said a millisecond short of LIMIT, and at LIMIT the first request is
 * aborted and the late words said.
 *
 * @param h       The harness.
 * @param aborted What the abort means, for its expectation's message.
 */
export async function givenUpAtLimit(
	h: Harness,
	aborted: string
): Promise< void > {
	await vi.advanceTimersByTimeAsync( LIMIT - 1 );
	expect( h.inits[ 0 ]?.signal?.aborted ).toBe( false );
	expect( h.limited ).toEqual( [] );
	await vi.advanceTimersByTimeAsync( 1 );
	await settle();
	// The message as a template: vitest/valid-expect reads a second argument only as a string's own literal.
	expect( h.inits[ 0 ]?.signal?.aborted, `${ aborted }` ).toBe( true );
	expect( h.limited ).toEqual( [ LATE_WORDS ] );
}
