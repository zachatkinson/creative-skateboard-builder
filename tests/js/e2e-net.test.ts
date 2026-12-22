/**
 * tests/e2e/support/net.ts: the net's verdict on what it heard (D-3430, D-4018). The browser cases in support.spec.ts
 * prove the net is wired into every test's fixture; these pin what it decides.
 */
import { describe, expect, it } from 'vitest';
import {
	expectedFailures,
	expectedWarnings,
	type Heard,
	isAbort,
	isOurs,
	type Judged,
	unexpected,
} from '../e2e/support/net';

/** The plugin's file the server doesn't have. */
const MISSING =
	'http://localhost:8898/wp-content/plugins/creative-skateboard-builder/build/no-such-file-for-the-net.js';

/** That file's 404, as the fixture records it. */
const NOT_FOUND: Heard = {
	kind: 'response',
	url: MISSING,
	status: 404,
	said: '',
};

/** A warning from the plugin's script, as the fixture records it. */
const WARNED: Heard = {
	kind: 'warning',
	said: 'console: The 3D view stopped: a test of the net.\n    at http://localhost:8898/wp-content/plugins/creative-skateboard-builder/build/net-test.js:1:9',
};

let cases = 0;

/**
 * A test for the net to judge, under an ID of its own.
 *
 * @param status How it ended.
 */
function judged( status: Judged[ 'status' ] = 'passed' ): Judged {
	cases += 1;
	return { testId: `e2e-net-${ cases }`, status };
}

describe( "The net's verdict", () => {
	it( 'reports a 404 from the plugin’s file, and only it', () => {
		expect( unexpected( judged(), [ NOT_FOUND ] ) ).toEqual( [
			`response 404 from ${ MISSING }`,
		] );
	} );

	it( 'reports a warning from the plugin’s script, with what it said', () => {
		expect( unexpected( judged(), [ WARNED ] ) ).toEqual( [
			`console warning: ${ WARNED.said }`,
		] );
	} );

	it( 'reports a request that failed, and an error, which no declaration lets through', () => {
		const info = judged();
		expectedFailures( info, { url: /no-such-file/ } );
		expect(
			unexpected( info, [
				{ kind: 'request', url: MISSING, said: 'net::ERR_FAILED' },
				{ kind: 'error', said: 'console: broken' },
			] )
		).toEqual( [ 'error: console: broken' ] );
	} );

	it( 'lets a declared 404 and a declared warning through', () => {
		const info = judged();
		expectedFailures( info, {
			url: /no-such-file-for-the-net\.js$/,
			status: 404,
		} );
		expectedWarnings( info, /^console: The 3D view stopped/ );
		expect( unexpected( info, [ NOT_FOUND, WARNED ] ) ).toEqual( [] );
	} );

	it( 'lets nothing through on another status or another warning', () => {
		const info = judged();
		expectedFailures( info, { url: /no-such-file/, status: 500 } );
		expectedWarnings( info, /^console: Another/ );
		expect( unexpected( info, [ NOT_FOUND, WARNED ] ) ).toEqual( [
			`response 404 from ${ MISSING }`,
			`console warning: ${ WARNED.said }`,
			'declared, and never heard: a failure at /no-such-file/ with 500',
			'declared, and never heard: a warning /^console: Another/',
		] );
	} );

	it( 'reports a declaration nothing answered on a test that passed, and not on one that failed', () => {
		const passed = judged();
		expectedFailures( passed, { url: /no-such-file/ } );
		expect( unexpected( passed, [] ) ).toEqual( [
			'declared, and never heard: a failure at /no-such-file/',
		] );
		const failed = judged( 'failed' );
		expectedFailures( failed, { url: /no-such-file/ } );
		expect( unexpected( failed, [] ) ).toEqual( [] );
	} );

	it( 'forgets a test’s declarations once it is judged', () => {
		const info = judged();
		expectedFailures( info, { url: /no-such-file/, status: 404 } );
		expect( unexpected( info, [ NOT_FOUND ] ) ).toEqual( [] );
		expect( unexpected( info, [ NOT_FOUND ] ) ).toEqual( [
			`response 404 from ${ MISSING }`,
		] );
	} );

	it( 'finds nothing wrong with a test that skipped itself', () => {
		expect(
			unexpected( judged( 'skipped' ), [ NOT_FOUND, WARNED ] )
		).toEqual( [] );
	} );
} );

describe( 'What the net counts', () => {
	it( 'counts the plugin’s files and routes, under pretty and plain permalinks, and nothing else', () => {
		expect( isOurs( MISSING ) ).toBe( true );
		expect(
			isOurs( 'http://localhost:8898/wp-json/cbuild/v1/kits/1/state' )
		).toBe( true );
		expect(
			isOurs(
				'http://localhost:8898/?rest_route=/cbuild/v1/kits/1/state'
			)
		).toBe( true );
		expect(
			isOurs( 'http://localhost:8898/wp-json/wc/store/v1/cart' )
		).toBe( false );
		expect(
			isOurs(
				'http://localhost:8898/wp-content/plugins/woocommerce/a.js'
			)
		).toBe( false );
	} );

	it( 'takes an abort in each engine’s words for the page’s own choice', () => {
		for ( const said of [
			'net::ERR_ABORTED',
			'NS_BINDING_ABORTED',
			'cancelled',
		] ) {
			expect( [ said, isAbort( said ) ] ).toEqual( [ said, true ] );
		}
		expect( isAbort( 'net::ERR_FAILED' ) ).toBe( false );
	} );
} );
