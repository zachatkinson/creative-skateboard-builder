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
const { Assembly } = await import( '../../assets/src/builder/three/assembly' );
const { Group, Mesh } = await import( 'three' );
const { scene } = await import( './support/scene' );

/**
 * How many of a board's meshes have their image drawn.
 *
 * @param board The board.
 */
function mapped( board: InstanceType< typeof Group > ): number {
	let count = 0;
	board.traverse( ( object ) => {
		if ( object instanceof Mesh && object.material.map ) {
			count++;
		}
	} );
	return count;
}

beforeEach( () => {
	loads.length = 0;
} );

describe( 'images', () => {
	it( 'loads one address once for four textures, and hands each the image as it arrives', async () => {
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
		// Not inside the call that asks for it, where the asker has no texture yet (D-2211), but in the same task.
		expect( arrived ).toHaveBeenCalledTimes( 4 );
		await Promise.resolve();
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

	// D-2012 hands an image already in to the next texture at once, inside the call that asks for it, so the part's own
	// texture isn't yet named there: a part made again from an image in hand, the deck as a grip is picked, threw and
	// closed the 3D view.
	it( 'puts an image already in on a part made again from it', async () => {
		const changed = vi.fn();
		const board = new Group();
		const parts = new Assembly(
			board,
			'#e7cf9f',
			{ texture: images( window, () => null ), changed },
			{ closed: () => false, invalidate: () => undefined }
		);
		const first = scene();
		first.deck.texture = { top: null, bottom: '/graphic.png' };
		parts.place( first );
		loads[ 0 ]!.done( document.createElement( 'img' ) );
		expect( changed ).toHaveBeenCalledOnce();
		const before = mapped( board );
		expect( before ).toBeGreaterThan( 0 );
		const gripped = structuredClone( first );
		gripped.grip = { part: 5, texture: null };
		expect( () => parts.place( gripped ) ).not.toThrow();
		await Promise.resolve();
		expect( loads ).toHaveLength( 1 );
		expect( changed ).toHaveBeenCalledTimes( 2 );
		expect( mapped( board ) ).toBe( before );
	} );
} );
