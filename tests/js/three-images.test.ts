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
		texture( '/other.jpg', arrived, '#555555' );
		expect( loads.map( ( { url } ) => url ) ).toEqual( [
			window.location.origin + '/pack.jpg',
			window.location.origin + '/other.jpg',
		] );
	} );

	it( 'hands an address already loaded over once the call has returned, as a fresh load is, so a caller may read its own texture as it arrives (#269)', async () => {
		const texture = images( window, () => null );
		texture( '/pack.jpg', vi.fn(), '#111111' );
		const image = document.createElement( 'img' );
		loads[ 0 ]!.done( image );
		// As the assembly asks: the texture is named inside its own arrival, so an arrival inside the call would
		// read it before it is made (1.8.0 on the demo: "Cannot access 'i' before initialization").
		const seen: unknown[] = [];
		const late = texture( '/pack.jpg', () => seen.push( late ), '#555555' );
		expect( loads ).toHaveLength( 1 );
		expect( seen ).toEqual( [] );
		await Promise.resolve();
		expect( seen ).toEqual( [ late ] );
		expect( late?.image ).toBe( image );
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
