/**
 * The 3D view's chunk (1.4.0, #139): it loads the shop's textures, another host's as a CORS request (F54), and a browser without WebGL 2 throws from
 * it, so the store goes back to the board.
 */
import { afterEach, describe, expect, it, vi } from 'vitest';
import { ar, open } from '../../assets/src/builder/three/index';
import { source } from '../../assets/src/builder/three/images';
import { colour } from '../../assets/src/builder/three/maple';

afterEach( () => {
	vi.restoreAllMocks();
	document.documentElement.removeAttribute( 'data-cbuild-probe' );
} );

// AR's chunk is loaded from this one, so three's modules stay here (M16, D-908).
describe( 'ar', () => {
	it( 'loads AR’s chunk, with Quick Look’s half and WebXR’s in it', async () => {
		const loaded = await ar();
		expect( typeof loaded.quickLook ).toBe( 'function' );
		expect( typeof loaded.webXr ).toBe( 'function' );
	} );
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
		).toThrow( 'This browser cannot draw WebGL 2.' );
		expect(
			( window as Window & { cbuildProbe?: unknown } ).cbuildProbe
		).toBeUndefined();
	} );
} );

/**
 * A pen as a canvas's is for the colours these tests give: an opaque colour said back as `#rrggbb`, a translucent one
 * as `rgba()`, and one it can't read ignored, so it keeps what it had.
 */
function pen(): { fillStyle: string } {
	const read: Record< string, string > = {
		'#102030': '#102030',
		'#FFF': '#ffffff',
		'rgb(16, 32, 48)': '#102030',
		'#000000': '#000000',
		'#ffffff': '#ffffff',
		'rgb(16 32 48 / 50%)': 'rgba(16, 32, 48, 0.5)',
	};
	let held = '#000000';
	return {
		get fillStyle() {
			return held;
		},
		set fillStyle( said: string ) {
			held = read[ said ] ?? held;
		},
	};
}

describe( 'colour', () => {
	it( 'says a shop’s opaque colour as #rrggbb, and nothing for none, a translucent one or one no pen reads (D-601)', () => {
		expect( colour( ' #102030 ', pen() ) ).toBe( '#102030' );
		expect( colour( 'rgb(16, 32, 48)', pen() ) ).toBe( '#102030' );
		expect( colour( '#FFF', pen() ) ).toBe( '#ffffff' );
		expect( colour( '', pen() ) ).toBeUndefined();
		expect( colour( 'nonsense', pen() ) ).toBeUndefined();
		expect( colour( 'rgb(16 32 48 / 50%)', pen() ) ).toBeUndefined();
		expect( colour( '#102030', null ) ).toBeUndefined();
	} );

	it( 'asks the pen over black and over white, whatever it held before', () => {
		const used = pen();
		used.fillStyle = '#ffffff';
		expect( colour( 'nonsense', used ) ).toBeUndefined();
	} );

	it( 'takes only what the pen says back as #rrggbb, whole', () => {
		const odd = ( said: string ) => ( {
			get fillStyle() {
				return said;
			},
			set fillStyle( _: string ) {},
		} );
		expect( colour( 'x', odd( '#1020304' ) ) ).toBeUndefined();
		expect( colour( 'x', odd( 'a#102030' ) ) ).toBeUndefined();
		expect( colour( 'x', odd( '#102030' ) ) ).toBe( '#102030' );
	} );
} );
