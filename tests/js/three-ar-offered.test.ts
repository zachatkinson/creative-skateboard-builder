/**
 * Which AR a device is offered (M16, D-903): WebXR's `immersive-ar` asked first, then Quick Look's `rel="ar"`, by
 * feature alone, and any refusal read as no. It runs in the builder's own script, without three.js.
 */
import { afterEach, describe, expect, it, vi } from 'vitest';
import { offered } from '../../assets/src/builder/ar-offered';

/**
 * A navigator whose WebXR answers as given, or none.
 *
 * @param answer What `isSessionSupported` does: resolve, reject or throw.
 */
function xr( answer: 'yes' | 'no' | 'rejects' | 'throws' ) {
	const isSessionSupported = vi.fn( ( mode: string ) => {
		if ( 'throws' === answer ) {
			throw new Error( 'no' );
		}
		if ( 'rejects' === answer ) {
			return Promise.reject(
				new DOMException( 'blocked', 'SecurityError' )
			);
		}
		return Promise.resolve( 'yes' === answer && 'immersive-ar' === mode );
	} );
	return { nav: { xr: { isSessionSupported } }, isSessionSupported };
}

/**
 * The template's hidden anchor, answering `relList.supports( 'ar' )` as given.
 *
 * @param answer Whether it says yes, no or throws.
 */
function anchors( answer: 'yes' | 'no' | 'throws' ) {
	const supports = vi.fn( ( token: string ) => {
		if ( 'throws' === answer ) {
			throw new TypeError( 'no supported tokens' );
		}
		return 'yes' === answer && 'ar' === token;
	} );
	return {
		anchor: { relList: { supports } } as unknown as HTMLAnchorElement,
		supports,
	};
}

afterEach( () => {
	vi.restoreAllMocks();
	vi.unstubAllGlobals();
} );

describe( 'offered', () => {
	it( 'offers nothing with no navigator.xr and no Quick Look', async () => {
		expect( await offered( {}, anchors( 'no' ).anchor ) ).toBeNull();
	} );

	it( 'offers Quick Look with no navigator.xr where an anchor supports ar', async () => {
		const { anchor, supports } = anchors( 'yes' );
		expect( await offered( {}, anchor ) ).toBe( 'quicklook' );
		expect( supports ).toHaveBeenCalledWith( 'ar' );
	} );

	it( 'offers WebXR where immersive-ar is supported, and asks nothing of Quick Look', async () => {
		const { nav, isSessionSupported } = xr( 'yes' );
		const { anchor, supports } = anchors( 'no' );
		expect( await offered( nav, anchor ) ).toBe( 'webxr' );
		expect( isSessionSupported ).toHaveBeenCalledWith( 'immersive-ar' );
		expect( supports ).not.toHaveBeenCalled();
	} );

	it( 'asks WebXR first where both say yes', async () => {
		expect(
			await offered( xr( 'yes' ).nav, anchors( 'yes' ).anchor )
		).toBe( 'webxr' );
	} );

	for ( const answer of [ 'no', 'rejects', 'throws' ] as const ) {
		it( `reads WebXR that ${ answer } as no, and offers Quick Look where it says yes`, async () => {
			expect(
				await offered( xr( answer ).nav, anchors( 'yes' ).anchor )
			).toBe( 'quicklook' );
		} );

		it( `offers nothing where WebXR ${ answer } and Quick Look says no`, async () => {
			expect(
				await offered( xr( answer ).nav, anchors( 'no' ).anchor )
			).toBeNull();
		} );
	}

	it( 'reads an anchor that throws on supports as no', async () => {
		expect( await offered( {}, anchors( 'throws' ).anchor ) ).toBeNull();
	} );

	it( 'reads only true from WebXR as yes', async () => {
		const nav = {
			xr: {
				isSessionSupported: () =>
					Promise.resolve( 'true' as unknown as boolean ),
			},
		};
		expect( await offered( nav, anchors( 'no' ).anchor ) ).toBeNull();
	} );

	it( 'offers no Quick Look where the page has no anchor for it', async () => {
		expect( await offered( {}, null ) ).toBeNull();
	} );

	it( 'asks the page’s own navigator by default', async () => {
		const { nav, isSessionSupported } = xr( 'yes' );
		vi.stubGlobal( 'navigator', nav );
		expect( await offered() ).toBe( 'webxr' );
		expect( isSessionSupported ).toHaveBeenCalledOnce();
	} );
} );
