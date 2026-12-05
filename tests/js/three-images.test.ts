/**
 * The 3D view's texture loader: one load per address (PERF-4, D-2012).
 */
import { beforeEach, describe, expect, it, vi } from 'vitest';

const loads: {
	url: string;
	done: ( image: HTMLImageElement ) => void;
	failed: () => void;
}[] = [];

vi.mock( 'three', async () => {
	const three = await vi.importActual< typeof import( 'three' ) >( 'three' );
	class ImageLoader {
		setCrossOrigin() {
			return this;
		}
		load(
			url: string,
			done: ( image: HTMLImageElement ) => void,
			_progress?: unknown,
			failed?: () => void
		) {
			loads.push( { url, done, failed: () => failed?.() } );
		}
	}
	return { ...three, ImageLoader };
} );

const { images } = await import( '../../assets/src/builder/three/images' );

beforeEach( () => {
	loads.length = 0;
} );

describe( 'images', () => {
	it( 'loads one address once for four textures, and hands each the image as it arrives', () => {
		const texture = images( window, () => null );
		const arrived = vi.fn();
		const made = [ '#111111', '#222222', '#333333', '#444444' ].map(
			( under ) => texture( '/pack.jpg', arrived, under )
		);
		expect( loads ).toHaveLength( 1 );
		const image = document.createElement( 'img' );
		loads[ 0 ]!.done( image );
		expect( arrived ).toHaveBeenCalledTimes( 4 );
		for ( const one of made ) {
			expect( one?.image ).toBe( image );
		}
		const late = texture( '/pack.jpg', arrived, '#555555' );
		expect( loads ).toHaveLength( 1 );
		expect( late?.image ).toBe( image );
		expect( arrived ).toHaveBeenCalledTimes( 5 );
		texture( '/other.jpg', arrived, '#555555' );
		expect( loads.map( ( { url } ) => url ) ).toEqual( [
			window.location.origin + '/pack.jpg',
			window.location.origin + '/other.jpg',
		] );
	} );

	it( 'tells each texture of a failure, and asks again for the next', () => {
		const texture = images( window, () => null );
		const refused = vi.fn();
		const two = [
			texture( '/gone.jpg', vi.fn(), '#111111', refused ),
			texture( '/gone.jpg', vi.fn(), '#222222', refused ),
		];
		loads[ 0 ]!.failed();
		expect( refused ).toHaveBeenCalledTimes( 2 );
		expect( two.map( ( one ) => one?.userData.refused ) ).toEqual( [
			true,
			true,
		] );
		texture( '/gone.jpg', vi.fn(), '#333333', refused );
		expect( loads ).toHaveLength( 2 );
	} );
} );
