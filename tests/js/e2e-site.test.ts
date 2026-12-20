// @vitest-environment node
import path from 'node:path';
import { afterEach, describe, expect, it } from 'vitest';
import { siteOf, sites, siteTmp, urlOf } from '../e2e/support/site';

/**
 * The browser tests' sites (G2, D-3766): one, this checkout's on CBUILD_PORT, unless CBUILD_E2E_SITES lists more, and
 * each worker on its own by its parallel index.
 */
describe( 'sites', () => {
	afterEach( () => {
		delete process.env.CBUILD_PORT;
	} );

	it( 'is this checkout\u2019s one site on the lane\u2019s port where none are listed', () => {
		process.env.CBUILD_PORT = '8902';
		expect( sites( '' ) ).toEqual( [
			{ port: '8902', root: process.cwd() },
		] );
		expect( sites( '  ' ) ).toHaveLength( 1 );
	} );

	it( 'reads each listed site as a port and its checkout, in order', () => {
		expect( sites( '8898:/a/one \n 8900:/b/two' ) ).toEqual( [
			{ port: '8898', root: '/a/one' },
			{ port: '8900', root: '/b/two' },
		] );
	} );

	it.each( [ '8898', ':/a', 'x:/a', '8898:relative', '8898:' ] )(
		'refuses %s, which names no port and absolute checkout',
		( word ) => {
			expect( () => sites( word ) ).toThrow( `'${ word }'` );
		}
	);
} );

describe( 'siteOf', () => {
	const two = sites( '8898:/a/one 8900:/b/two' );

	it( 'gives each worker the site at its parallel index, and the runner the first', () => {
		expect( siteOf( two, '1' ) ).toEqual( {
			port: '8900',
			root: '/b/two',
		} );
		expect( siteOf( two, '0' ).port ).toBe( '8898' );
		expect( siteOf( two, undefined ).port ).toBe( '8898' );
	} );

	it( 'refuses a worker the list has no site for', () => {
		expect( () => siteOf( two, '2' ) ).toThrow(
			'Worker 2 has no site: the run lists 2.'
		);
	} );

	it( 'gives a site\u2019s address and a file under its checkout\u2019s tmp/', () => {
		expect( urlOf( two[ 1 ]! ) ).toBe( 'http://localhost:8900' );
		expect( siteTmp( 'e2e-builder.json', two[ 1 ] ) ).toBe(
			path.join( '/b/two', 'tmp', 'e2e-builder.json' )
		);
	} );
} );
