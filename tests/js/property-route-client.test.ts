/**
 * Properties of the state route's answer, as the builder reads it (route-client.ts; M20 item 4, D-2120): whatever the
 * network brings, any status and any body, the reader returns a view, the rate limit's refusal or nothing, and never
 * throws.
 */
import fc from 'fast-check';
import { describe, expect, it } from 'vitest';
import {
	ask,
	Limited,
	limited,
	viewOf,
	type Route,
} from '../../assets/src/builder/route-client';

/** Statuses a Response can carry, with the ones that may have no body apart. */
const NO_BODY = [ 204, 205, 304 ];
const status = fc
	.integer( { min: 200, max: 599 } )
	.filter( ( code ) => ! NO_BODY.includes( code ) );

/**
 * What the route may answer, parsed: any JSON, and the shapes the reader looks into, a view with or without an
 * address of any type and a refusal's message of any type, so the generator reaches them often.
 */
const answer = fc.oneof(
	fc.jsonValue(),
	fc.record(
		{
			view: fc.oneof(
				fc.jsonValue(),
				fc.record( { url: fc.jsonValue() }, { requiredKeys: [] } )
			),
		},
		{ requiredKeys: [] }
	),
	fc.record( { message: fc.jsonValue() }, { requiredKeys: [] } )
);

/** A body: one of those answers as JSON, or any text at all. */
const body = fc.oneof(
	answer.map( ( value ) => JSON.stringify( value ) ),
	fc.string(),
	fc.constant( '' )
);

/**
 * A route whose fetch answers as given.
 *
 * @param fetched What the fetch does.
 */
function to( fetched: () => Promise< Response > ): Route {
	return {
		endpoint: 'https://shop.example/wp-json/cbuild/v1/state/5',
		page: 7,
		locale: 'en_US',
		fetch: fetched,
	};
}

describe( 'the state route, read from any answer', () => {
	it( 'takes a view only where it has an address, and never throws', () => {
		fc.assert(
			fc.property( fc.oneof( fc.anything(), answer ), ( anything ) => {
				const view = viewOf( anything );
				// Nothing, or the answer's own view, with an address.
				expect(
					null === view ||
						( 'string' === typeof view.url &&
							view === ( anything as { view: unknown } ).view )
				).toBe( true );
			} )
		);
	} );

	it( 'says a refusal only in words given', () => {
		fc.assert(
			fc.property(
				fc.oneof( fc.anything(), fc.string() ),
				( message ) => {
					const refusal = limited( message );
					const words =
						'string' === typeof message && '' !== message
							? message
							: null;
					expect( refusal?.message ?? null ).toBe( words );
					expect(
						null === refusal || refusal instanceof Limited
					).toBe( true );
				}
			)
		);
	} );

	it( 'answers a view, a refusal or nothing for any status and body, and never rejects', async () => {
		await fc.assert(
			fc.asyncProperty( status, body, async ( code, text ) => {
				const got = await ask(
					to( async () => new Response( text, { status: code } ) ),
					[ [ 'cbuild[deck]', '5' ] ],
					new AbortController().signal
				);
				// A refusal only at 429 and in words; a view only on success, with an address; else nothing.
				const known =
					null === got ||
					( got instanceof Limited
						? 429 === code && '' !== got.message
						: code >= 200 &&
							code < 300 &&
							'string' === typeof got.url );
				expect( known, `${ code } ${ text }` ).toBe( true );
			} )
		);
	} );

	// ALL-R-7 (D-2964): a reader that answers nothing for every status and body passes the property above, so the
	// view it must give is held here: any success whose body is a view with an address gives that view.
	it( 'answers the view of any success that carries one with an address', async () => {
		await fc.assert(
			fc.asyncProperty(
				fc
					.integer( { min: 200, max: 299 } )
					.filter( ( code ) => ! NO_BODY.includes( code ) ),
				fc.webUrl(),
				fc.dictionary( fc.string(), fc.jsonValue() ),
				async ( code, url, rest ) => {
					const view = { ...rest, url };
					const got = await ask(
						to(
							async () =>
								new Response( JSON.stringify( { view } ), {
									status: code,
								} )
						),
						[ [ 'cbuild[deck]', '5' ] ],
						new AbortController().signal
					);
					expect( got ).toEqual(
						JSON.parse( JSON.stringify( view ) )
					);
				}
			)
		);
	} );

	it( 'answers nothing where the request itself fails', async () => {
		await fc.assert(
			fc.asyncProperty( fc.anything(), async ( why ) => {
				const got = await ask(
					to( () => Promise.reject( why ) ),
					[],
					new AbortController().signal
				);
				expect( got ).toBeNull();
			} )
		);
	} );
} );
