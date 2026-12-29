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

const { images, KEPT, LAID } =
	await import( '../../assets/src/builder/three/images' );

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

	// The 1.14.0 rotation's ROT-F-604: every image asked for was kept while the view was open.
	it( 'keeps the KEPT images that arrived last, lets the first go, and keeps a load on its way', async () => {
		const texture = images( window, () => null );
		texture( '/waiting.jpg', vi.fn(), '#111111' );
		for ( let one = 0; one <= KEPT; one++ ) {
			texture( `/part-${ one }.jpg`, vi.fn(), '#111111' );
			loads.at( -1 )!.done( document.createElement( 'img' ) );
		}
		const asked = (): number => loads.length;
		const before = asked();
		// The last KEPT are kept, and the one on its way still waits on its one load.
		for ( let one = 1; one <= KEPT; one++ ) {
			texture( `/part-${ one }.jpg`, vi.fn(), '#111111' );
		}
		texture( '/waiting.jpg', vi.fn(), '#111111' );
		expect( asked() ).toBe( before );
		// The first that arrived went, and is asked for again.
		texture( '/part-0.jpg', vi.fn(), '#111111' );
		expect( asked() ).toBe( before + 1 );
		await Promise.resolve();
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

	it( "draws the shopper's graphic where it lies on a sheet the deck's shape, over the maple (D-2162)", () => {
		const calls: unknown[][] = [];
		const sheet = { width: 0, height: 0 } as OffscreenCanvas;
		const pen = {
			canvas: sheet,
			fillStyle: '',
			fillRect: ( ...args: unknown[] ) =>
				calls.push( [ 'fill', pen.fillStyle, ...args ] ),
			translate: ( ...args: unknown[] ) =>
				calls.push( [ 'translate', ...args ] ),
			rotate: ( ...args: unknown[] ) =>
				calls.push( [ 'rotate', ...args ] ),
			drawImage: ( ...args: unknown[] ) =>
				calls.push( [ 'draw', ...args.slice( 1 ) ] ),
		};
		( sheet as unknown as { getContext: () => unknown } ).getContext = () =>
			pen;
		const texture = images( window, () => sheet );
		const made = texture( '/graphic.png', vi.fn(), '#dcbf8f', undefined, {
			x: 21590,
			y: -81280,
			width: 107950,
			height: 406400,
			turn: 90,
			across: 215900,
			along: 812800,
		} );
		const image = document.createElement( 'img' );
		Object.defineProperties( image, {
			naturalWidth: { value: 2550 },
			naturalHeight: { value: 9600 },
		} );
		loads[ 0 ]!.done( image );
		// 640 across, and as long as the deck is for its width: 640 * 812800 / 215900.
		expect( [ sheet.width, sheet.height ] ).toEqual( [ LAID, 2409 ] );
		const scale = LAID / 215900;
		expect( calls ).toEqual( [
			[ 'fill', '#dcbf8f', 0, 0, LAID, 2409 ],
			[ 'translate', 320 + 21590 * scale, 1204.5 - 81280 * scale ],
			[ 'rotate', Math.PI / 2 ],
			[
				'draw',
				( -107950 * scale ) / 2,
				( -406400 * scale ) / 2,
				107950 * scale,
				406400 * scale,
			],
		] );
		expect( made?.image ).toBe( sheet );
	} );

	// F1-16 of the 1.13.0 audit: a graphic laid with no sheet to lay it on, or no pen to draw it with, was put whole
	// across the underside, a print the shopper didn't place. It is refused, and the deck stays its maple.
	it( "refuses a graphic laid where there is no sheet or no pen to lay it with, and leaves the deck's maple", () => {
		const where = {
			x: 0,
			y: 0,
			width: 107950,
			height: 406400,
			turn: 0,
			across: 215900,
			along: 812800,
		};
		const penless = { width: 0, height: 0 } as OffscreenCanvas;
		( penless as unknown as { getContext: () => unknown } ).getContext =
			() => null;
		for ( const sheet of [ () => null, () => penless ] ) {
			loads.length = 0;
			const arrived = vi.fn();
			const refused = vi.fn();
			const made = images( window, sheet )(
				'/graphic.png',
				arrived,
				'#dcbf8f',
				refused,
				where
			);
			loads[ 0 ]!.done( document.createElement( 'img' ) );
			expect( arrived ).not.toHaveBeenCalled();
			expect( refused ).toHaveBeenCalledTimes( 1 );
			expect( made?.userData.refused ).toBe( true );
			expect( made?.image ).toBeFalsy();
		}
	} );
} );
