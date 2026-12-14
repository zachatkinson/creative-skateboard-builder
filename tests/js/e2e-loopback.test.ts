// @vitest-environment node
import dns from 'node:dns';
import { createServer, type Server } from 'node:http';
import type { AddressInfo } from 'node:net';
import { request } from '@playwright/test';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import {
	answerLocalhost,
	isLoopbackName,
	loopback,
} from '../e2e/support/loopback';

/**
 * The test runner's own lookups of `localhost` (#226, D-1600). macOS's resolver sometimes answered `localhost` only
 * after its 5 s timeout, and a Playwright request context waited for it; the browser never asks. Here the system's
 * answer is a double that waits 3 s for `localhost`, as the resolver did, so a request that still asks it shows.
 */

type Lookup = ( hostname: string, options?: unknown ) => Promise< unknown >;
const promises = dns.promises as unknown as { lookup: Lookup };
const system = promises.lookup;
const STALL = 3000;

let server: Server;
let port = 0;

beforeEach( async () => {
	server = createServer( ( _request, response ) => {
		response.end( 'ok' );
	} );
	await new Promise< void >( ( done ) =>
		server.listen( 0, '127.0.0.1', done )
	);
	port = ( server.address() as AddressInfo ).port;
} );

afterEach( async () => {
	promises.lookup = system;
	vi.restoreAllMocks();
	await new Promise( ( done ) => server.close( done ) );
} );

/** The system's lookup as the loaded Mac gave it: `localhost` after a stall, every other name at once. */
function resolverThatStalls(): Lookup {
	return ( hostname, options ) =>
		new Promise( ( answer ) =>
			setTimeout(
				() => answer( system.call( promises, hostname, options ) ),
				'localhost' === hostname ? STALL : 0
			)
		);
}

describe( "the test runner's lookup of localhost", () => {
	it( "gives a Playwright request context's read the loopback address without the system's resolver", async () => {
		const stalling = vi.fn( resolverThatStalls() );
		promises.lookup = stalling;
		answerLocalhost( dns );
		const context = await request.newContext();
		try {
			const answer = await context.get( `http://localhost:${ port }/` );
			expect( await answer.text() ).toBe( 'ok' );
			// What happened, not how long it took (ALL-L-11): the system's resolver was never asked for localhost.
			expect(
				stalling.mock.calls.map( ( [ hostname ] ) => hostname ),
				'the read asked the resolver'
			).not.toContain( 'localhost' );
		} finally {
			await context.dispose();
		}
	}, 20000 );

	it( 'answers each family, both families and all of them from the loopback addresses', async () => {
		const asked = vi.fn( system );
		promises.lookup = asked;
		answerLocalhost( dns );
		expect( await promises.lookup( 'localhost', { family: 6 } ) ).toEqual( {
			address: '::1',
			family: 6,
		} );
		expect( await promises.lookup( 'localhost', 4 ) ).toEqual( {
			address: '127.0.0.1',
			family: 4,
		} );
		expect(
			await promises.lookup( 'LOCALHOST.', { family: 'IPv4', all: true } )
		).toEqual( [ { address: '127.0.0.1', family: 4 } ] );
		vi.spyOn( dns, 'getDefaultResultOrder' ).mockReturnValue( 'verbatim' );
		expect(
			await promises.lookup( 'shop.localhost', { all: true } )
		).toEqual( [
			{ address: '::1', family: 6 },
			{ address: '127.0.0.1', family: 4 },
		] );
		expect( await promises.lookup( 'localhost' ) ).toEqual( {
			address: '::1',
			family: 6,
		} );
		expect( asked, 'the system was asked' ).not.toHaveBeenCalled();
	} );

	it( 'passes every other name to the lookup it had, with its options', async () => {
		const asked = vi.fn( async () => ( {
			address: '192.0.2.1',
			family: 4,
		} ) );
		promises.lookup = asked;
		answerLocalhost( dns );
		expect( await promises.lookup( 'example.com', { family: 4 } ) ).toEqual(
			{ address: '192.0.2.1', family: 4 }
		);
		expect( await promises.lookup( 'notlocalhost' ) ).toEqual( {
			address: '192.0.2.1',
			family: 4,
		} );
		expect( asked.mock.calls ).toEqual( [
			[ 'example.com', { family: 4 } ],
			[ 'notlocalhost', undefined ],
		] );
	} );

	it( 'wraps the lookup once, however often it is called', () => {
		const asked = vi.fn( system );
		promises.lookup = asked;
		answerLocalhost( dns );
		const once = promises.lookup;
		answerLocalhost( dns );
		expect( promises.lookup ).toBe( once );
	} );
} );

describe( 'the loopback names and addresses', () => {
	it( 'names localhost and the names under it, and no other', () => {
		expect( isLoopbackName( 'localhost' ) ).toBe( true );
		expect( isLoopbackName( 'LocalHost.' ) ).toBe( true );
		expect( isLoopbackName( 'shop.localhost' ) ).toBe( true );
		expect( isLoopbackName( 'localhost.example.com' ) ).toBe( false );
		expect( isLoopbackName( 'mylocalhost' ) ).toBe( false );
		expect( isLoopbackName( '127.0.0.1' ) ).toBe( false );
	} );

	// The order is the one handed in, verbatim where none is, whatever the runtime's own (ALL-L4-6).
	it( "gives the addresses in Node's result order", () => {
		expect( loopback( {}, 'verbatim' ) ).toEqual( [
			{ address: '::1', family: 6 },
			{ address: '127.0.0.1', family: 4 },
		] );
		expect( loopback() ).toEqual( [
			{ address: '::1', family: 6 },
			{ address: '127.0.0.1', family: 4 },
		] );
		expect( loopback( {}, 'ipv4first' ) ).toEqual( [
			{ address: '127.0.0.1', family: 4 },
			{ address: '::1', family: 6 },
		] );
		expect( loopback( { family: 'IPv6' }, 'ipv4first' ) ).toEqual( [
			{ address: '::1', family: 6 },
		] );
		expect( loopback( { family: 0 }, 'ipv6first' ) ).toEqual( [
			{ address: '::1', family: 6 },
			{ address: '127.0.0.1', family: 4 },
		] );
	} );
} );
