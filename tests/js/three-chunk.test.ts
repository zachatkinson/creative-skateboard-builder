/**
 * The 3D view's chunk (1.4.0, #139): it loads the shop's textures, another host's as a CORS request (F54), and a browser without WebGL 2 throws from
 * it, so the store goes back to the board.
 */
import { afterEach, describe, expect, it, vi } from 'vitest';
import { open, source } from '../../assets/src/builder/three/index';

afterEach( () => {
	vi.restoreAllMocks();
	document.documentElement.removeAttribute( 'data-cbuild-probe' );
} );

describe( 'source', () => {
	const page = 'https://shop.example/build/?cbuild%5Bdeck%5D=11';

	it( 'takes an address on the page’s own origin as its own', () => {
		expect(
			source( 'https://shop.example/wp-content/a.png', page )
		).toEqual( {
			url: 'https://shop.example/wp-content/a.png',
			foreign: false,
		} );
		expect( source( '/wp-content/a.png', page ) ).toEqual( {
			url: 'https://shop.example/wp-content/a.png',
			foreign: false,
		} );
	} );

	// F54 (D-592): an image CDN's host, another scheme or port, is another origin's, loaded as a CORS request.
	it( 'takes another origin’s address as foreign', () => {
		for ( const url of [
			'https://cdn.example/a.png',
			'http://shop.example/a.png',
			'https://shop.example:8443/a.png',
		] ) {
			expect( source( url, page ) ).toEqual( { url, foreign: true } );
		}
	} );

	it( 'refuses no address, a broken one and any scheme but http and https', () => {
		expect( source( null, page ) ).toBeNull();
		expect( source( undefined, page ) ).toBeNull();
		expect( source( '', page ) ).toBeNull();
		expect( source( 'https://[broken', page ) ).toBeNull();
		expect( source( '/a.png', 'not a page' ) ).toBeNull();
		expect( source( 'data:image/png;base64,AAAA', page ) ).toBeNull();
		expect( source( 'javascript:alert(1)', page ) ).toBeNull();
		expect( source( 'blob:https://shop.example/1', page ) ).toBeNull();
	} );
} );

describe( 'open', () => {
	it( 'throws where the browser has no WebGL 2', () => {
		document.documentElement.setAttribute( 'data-cbuild-probe', '' );
		const canvas = document.createElement( 'canvas' );
		vi.spyOn( canvas, 'getContext' ).mockReturnValue( null );
		vi.spyOn( console, 'error' ).mockImplementation( () => undefined );
		expect( () =>
			open( { canvas, reduced: () => false, failed: () => undefined } )
		).toThrow();
		expect(
			( window as Window & { cbuildProbe?: unknown } ).cbuildProbe
		).toBeUndefined();
	} );
} );
