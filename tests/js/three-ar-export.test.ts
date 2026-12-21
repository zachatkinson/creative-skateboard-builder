/**
 * AR's export (M16, D-904, D-905, the options audit's Q9): one root for Quick Look and WebXR, the board at rest, in
 * metres, standing on its lowest point; read back from the USDZ three makes, so the size a shopper sees in AR is held
 * to the 3D view's own within 0.5 mm.
 */
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import {
	Box3,
	CanvasTexture,
	DataTexture,
	Group,
	BoxGeometry,
	Mesh,
	MeshStandardMaterial,
	Texture,
	Vector3,
	type Object3D,
} from 'three';
import { USDZExporter } from 'three/examples/jsm/exporters/USDZExporter.js';
import { exportRoot } from '../../assets/src/builder/three/ar/export';
import { waiting } from '../../assets/src/builder/three/materials';
import { EXPORT, usdz } from '../../assets/src/builder/three/ar/quicklook';
import { part } from '../../assets/src/builder/three/parts';
import {
	COLOURS,
	type Textures,
} from '../../assets/src/builder/three/materials';
import { SLOTS } from '../../assets/src/builder/three/scene';
import { scene } from './support/scene';
import { readUsdz } from './support/usdz';
import { putBack } from './support/put-back';

const none: Textures = { load: () => null };

/**
 * What the test expects to be there, or a failure saying so.
 *
 * @param value The value.
 */
function there< T >( value: T | null | undefined ): T {
	if ( value === null || value === undefined ) {
		throw new Error( 'expected a value' );
	}
	return value;
}

/**
 * The board as the stage holds it: each slot's group in the scene's axes, z up, in millimetres, inside a group turned
 * into three's y up (stage.ts), so the test measures it as the 3D view draws it.
 *
 * @param textures Where its textures come from.
 * @param shown    The scene.
 */
function stageBoard(
	textures: Textures = none,
	shown = scene()
): { axes: Group; board: Group } {
	const board = new Group();
	board.name = 'board';
	for ( const slot of SLOTS ) {
		const group = part( slot, shown, textures, COLOURS.maple );
		if ( group ) {
			board.add( group );
		}
	}
	const axes = new Group();
	axes.rotation.x = -Math.PI / 2;
	axes.add( board );
	axes.updateMatrixWorld( true );
	return { axes, board };
}

/**
 * Every material under an object.
 *
 * @param root The object.
 */
function materials( root: Object3D ): MeshStandardMaterial[] {
	const out: MeshStandardMaterial[] = [];
	root.traverse( ( object ) => {
		if ( object instanceof Mesh ) {
			out.push( object.material as MeshStandardMaterial );
		}
	} );
	return out;
}

/**
 * Textures whose images arrive, each as a canvas as the 3D view draws it, or never, for the addresses given.
 *
 * @param never The addresses whose image never arrives.
 */
function arriving( never: string[] = [] ): Textures & { made: Texture[] } {
	const made: Texture[] = [];
	return {
		made,
		load: ( url, given ) => {
			if ( ! url ) {
				return null;
			}
			const texture = new Texture();
			made.push( texture );
			if ( ! never.includes( url ) ) {
				const sheet = document.createElement( 'canvas' );
				sheet.width = 4;
				sheet.height = 8;
				texture.image = sheet;
				given( texture );
			}
			return texture;
		},
	};
}

// jsdom draws nothing: a 2D context that keeps the pixels put on its canvas, and a canvas that hands back a PNG's
// signature, stand in for Safari's, so the exporter writes its textures as it would there.
const PNG = new Uint8Array( [ 137, 80, 78, 71, 13, 10, 26, 10 ] );
const painted = new WeakMap< object, Uint8ClampedArray >();
let contexts = true;
/**
 * A 2D context that keeps what is put on its canvas.
 *
 * @param canvas The canvas.
 * @param kind   The context asked for.
 */
function pen( canvas: object, kind: string ): unknown {
	if ( ! contexts || kind !== '2d' ) {
		return null;
	}
	return {
		canvas,
		drawImage: () => undefined,
		fillRect: () => undefined,
		translate: () => undefined,
		scale: () => undefined,
		createImageData: ( width: number, height: number ) => ( {
			width,
			height,
			data: new Uint8ClampedArray( width * height * 4 ),
		} ),
		putImageData: ( pixels: { data: Uint8ClampedArray } ) => {
			painted.set( canvas, pixels.data.slice() );
		},
	};
}
/** jsdom has no OffscreenCanvas: one with the same pen, which three's exporter takes as it takes Safari's. */
class Offscreen {
	constructor(
		public width: number,
		public height: number
	) {}

	getContext( kind: string ): unknown {
		return pen( this, kind );
	}
}
beforeEach( () => {
	contexts = true;
	vi.stubGlobal( 'OffscreenCanvas', Offscreen );
	vi.spyOn( HTMLCanvasElement.prototype, 'getContext' ).mockImplementation(
		function ( this: HTMLCanvasElement, kind: string ): unknown {
			return pen( this, kind );
		} as unknown as typeof HTMLCanvasElement.prototype.getContext
	);
	putBack( HTMLCanvasElement.prototype, 'toBlob' );
	HTMLCanvasElement.prototype.toBlob = function (
		done: BlobCallback,
		type?: string
	) {
		done( new Blob( [ PNG ], { type: type ?? 'image/png' } ) );
	};
} );
afterEach( () => {
	vi.restoreAllMocks();
	vi.unstubAllGlobals();
} );

describe( "AR's export root", () => {
	it( 'is in metres, y up, on a horizontal plane, with the board as the 3D view draws it within 0.5 mm and its floor at 0', async () => {
		const { axes, board } = stageBoard();
		// The 3D view's own measure of the board, in millimetres, in three's axes.
		const drawn = new Box3().setFromObject( axes );
		const size = drawn.getSize( new Vector3() );

		const read = readUsdz( await usdz( exportRoot( board ).root ) );

		expect( read.stage ).toEqual( {
			metersPerUnit: 1,
			upAxis: 'Y',
			anchoring: 'plane',
			alignment: 'horizontal',
		} );
		const exported = read.bounds.getSize( new Vector3() );
		expect( Math.abs( exported.x * 1000 - size.x ) ).toBeLessThan( 0.5 );
		expect( Math.abs( exported.y * 1000 - size.y ) ).toBeLessThan( 0.5 );
		expect( Math.abs( exported.z * 1000 - size.z ) ).toBeLessThan( 0.5 );
		// The fixture's 32-inch deck lies nose to tail along x, and its floor is the wheels' bottom: 63 mm to the axle
		// and 27 mm of wheel under the deck's top, the scene's origin.
		expect( exported.x * 1000 ).toBeGreaterThan( 780 );
		expect( exported.x * 1000 ).toBeLessThanOrEqual( 812.8 + 0.5 );
		expect( Math.abs( read.bounds.min.y ) ).toBeLessThan( 1e-6 );
		expect( Math.abs( -drawn.min.y - 90 ) ).toBeLessThan( 0.5 );
		const wheels = read.meshes.filter( ( mesh ) =>
			mesh.name.includes( '/wheels' )
		);
		expect( wheels.length ).toBeGreaterThan( 0 );
		expect(
			Math.min( ...wheels.map( ( mesh ) => mesh.box.min.y ) )
		).toBeLessThan( 1e-6 );
	} );

	it( 'is one root scaled to metres and lifted by the lowest point, with the board turned from z up inside it', () => {
		const { root } = exportRoot( stageBoard().board );
		expect( root.name ).toBe( 'cbuild-ar' );
		expect( root.scale.toArray() ).toEqual( [ 0.001, 0.001, 0.001 ] );
		expect( root.position.x ).toBe( 0 );
		expect( root.position.z ).toBe( 0 );
		expect( Math.abs( root.position.y - 0.09 ) ).toBeLessThan( 0.0005 );
		expect( root.children ).toHaveLength( 1 );
		expect( there( root.children[ 0 ] ).rotation.x ).toBeCloseTo(
			-Math.PI / 2,
			12
		);
		root.updateMatrixWorld( true );
		expect(
			Math.abs( new Box3().setFromObject( root ).min.y )
		).toBeLessThan( 1e-9 );
	} );

	it( 'stands on its lowest part where there are no wheels', () => {
		const shown = scene();
		shown.wheels = null;
		const { root } = exportRoot( stageBoard( none, shown ).board );
		root.updateMatrixWorld( true );
		expect(
			Math.abs( new Box3().setFromObject( root ).min.y )
		).toBeLessThan( 1e-9 );
		// The trucks' axles then reach lowest, above the wheels' bottom.
		expect( root.position.y ).toBeLessThan( 0.09 );
		expect( root.position.y ).toBeGreaterThan( 0.05 );
	} );

	it( 'takes the board at rest, whatever pose a trick has it in, and leaves the 3D view its own board', () => {
		const { board } = stageBoard();
		board.position.set( 10, 20, 300 );
		board.rotation.set( 0.4, 1.2, 2 );
		const { root } = exportRoot( board );
		const copy = there( there( root.children[ 0 ] ).children[ 0 ] );
		expect( copy ).not.toBe( board );
		expect( copy.position.toArray() ).toEqual( [ 0, 0, 0 ] );
		expect( copy.rotation.toArray().slice( 0, 3 ) ).toEqual( [ 0, 0, 0 ] );
		expect( board.position.toArray() ).toEqual( [ 10, 20, 300 ] );
		expect( board.rotation.z ).toBe( 2 );
		expect( Math.abs( root.position.y - 0.09 ) ).toBeLessThan( 0.0005 );
	} );

	it( 'meets no DataTexture: the edge keeps its plies, pixel for pixel, on a canvas, and the 3D view keeps its own', () => {
		const { board } = stageBoard();
		const live = materials( board ).filter(
			( one ) => one.map instanceof DataTexture
		);
		expect( live ).toHaveLength( 1 );
		const stripes = there( there( live[ 0 ] ).map ) as DataTexture;
		const out = materials( exportRoot( board ).root );
		expect( out.some( ( one ) => one.map instanceof DataTexture ) ).toBe(
			false
		);
		const plies = out.filter( ( one ) => one.map instanceof CanvasTexture );
		expect( plies ).toHaveLength( 1 );
		const copy = there( there( plies[ 0 ] ).map );
		const canvas = copy.image as unknown as Offscreen;
		expect( canvas ).toBeInstanceOf( Offscreen );
		expect( [ canvas.width, canvas.height ] ).toEqual( [ 1, 7 ] );
		expect( Array.from( there( painted.get( canvas ) ) ) ).toEqual(
			Array.from( stripes.image.data as Uint8Array )
		);
		expect( copy.wrapS ).toBe( stripes.wrapS );
		expect( copy.colorSpace ).toBe( stripes.colorSpace );
		// A canvas texture is flipped by default; the stripes are not, so the plies stay in their order.
		expect( copy.flipY ).toBe( false );
		// The live view's material and its stripes are untouched.
		expect( there( live[ 0 ] ).map ).toBe( stripes );
		expect( materials( board ) ).not.toContain( plies[ 0 ] );
	} );

	it( 'gives back its own copies and the plies’ canvas, once, and none of the 3D view’s materials or textures', () => {
		const { board } = stageBoard();
		const live = materials( board );
		const liveMaps = live.flatMap( ( one ) =>
			one.map ? [ one.map ] : []
		);
		const kept = [ ...live, ...liveMaps ].map( ( one ) =>
			vi.spyOn( one, 'dispose' )
		);
		const made = exportRoot( board );
		const out = materials( made.root );
		const plies = out.flatMap( ( one ) =>
			one.map instanceof CanvasTexture ? [ one.map ] : []
		);
		expect( plies ).toHaveLength( 1 );
		const given = [ ...out, ...plies ].map( ( one ) =>
			vi.spyOn( one, 'dispose' )
		);
		made.dispose();
		made.dispose();
		for ( const one of given ) {
			expect( one ).toHaveBeenCalledTimes( 1 );
		}
		for ( const one of kept ) {
			expect( one ).not.toHaveBeenCalled();
		}
	} );

	it( 'gives back what it made where the browser has no OffscreenCanvas, with no canvas among it', () => {
		vi.stubGlobal( 'OffscreenCanvas', undefined );
		const made = exportRoot( stageBoard().board );
		// ALL-L5-2: its own copies are each given back once, and none is a canvas's texture.
		const out = materials( made.root );
		expect( out.length ).toBeGreaterThan( 0 );
		expect(
			out.filter( ( one ) => one.map instanceof CanvasTexture )
		).toEqual( [] );
		const given = out.map( ( one ) => vi.spyOn( one, 'dispose' ) );
		expect( () => made.dispose() ).not.toThrow();
		for ( const one of given ) {
			expect( one ).toHaveBeenCalledTimes( 1 );
		}
	} );

	it( 'leaves the edge in its maple where the browser has no OffscreenCanvas, and does not throw', async () => {
		vi.stubGlobal( 'OffscreenCanvas', undefined );
		const { root } = exportRoot( stageBoard().board );
		const out = materials( root );
		expect( out.some( ( one ) => one.map !== null ) ).toBe( false );
		await expect( usdz( root ) ).resolves.toBeInstanceOf( ArrayBuffer );
	} );

	it( 'leaves the edge in its maple where the browser gives no 2D context, and does not throw', () => {
		contexts = false;
		const out = materials( exportRoot( stageBoard().board ).root );
		expect( out.some( ( one ) => one.map !== null ) ).toBe( false );
		expect(
			out.some(
				( one ) => one.color.getHexString() === COLOURS.maple.slice( 1 )
			)
		).toBe( true );
	} );

	it( 'names the slots whose texture was asked for and is not drawn, each in its colour, and keeps what is drawn', async () => {
		const shown = scene();
		shown.deck.texture.bottom = 'https://images.example/deck.png';
		shown.deck.texture.top = 'https://shop.example/grip.png';
		there( shown.wheels ).texture = 'https://images.example/wheel.png';
		const textures = arriving( [
			'https://images.example/deck.png',
			'https://images.example/wheel.png',
		] );
		const { board } = stageBoard( textures, shown );

		const made = exportRoot( board );

		expect( made.missing ).toEqual( [ 'deck', 'wheels' ] );
		const out = materials( made.root );
		const grip = there( textures.made[ 0 ] );
		expect( grip.image ).toBeInstanceOf( HTMLCanvasElement );
		expect( out.filter( ( one ) => one.map === grip ) ).toHaveLength( 1 );
		expect(
			out.some(
				( one ) =>
					one.map === null &&
					one.color.getHexString() === COLOURS.maple.slice( 1 )
			)
		).toBe( true );
		// The grip's texture is written into the USDZ beside the plies'.
		const files = Object.keys( readUsdz( await usdz( made.root ) ).all );
		expect(
			files.filter( ( name ) => name.startsWith( 'textures/' ) )
		).toHaveLength( 2 );
	} );

	it( 'names nothing when every texture asked for is drawn, or none is asked for', () => {
		const shown = scene();
		shown.deck.texture.bottom = 'https://shop.example/deck.png';
		expect(
			exportRoot( stageBoard( arriving(), shown ).board ).missing
		).toEqual( [] );
		expect( exportRoot( stageBoard().board ).missing ).toEqual( [] );
	} );

	// F2 (D-1852): the export waits for a picture asked for and on its way, and for none drawn, refused or not asked.
	it( 'waits only while a picture asked for is neither drawn nor refused', () => {
		const one = ( texture: Texture | null, drawn = false ): Group => {
			const material = new MeshStandardMaterial();
			material.userData.texture = texture;
			if ( drawn ) {
				material.map = texture;
			}
			const root = new Group();
			root.add(
				new Group().add( new Mesh( new BoxGeometry(), material ) )
			);
			return root;
		};
		const refused = new Texture();
		refused.userData.refused = true;
		expect( waiting( one( new Texture() ) ) ).toBe( true );
		expect( waiting( one( new Texture(), true ) ) ).toBe( false );
		expect( waiting( one( refused ) ) ).toBe( false );
		expect( waiting( one( null ) ) ).toBe( false );
		expect( waiting( new Group().add( new Group() ) ) ).toBe( false );
		const both = one( new Texture(), true );
		both.add( one( new Texture() ) );
		expect( waiting( both ) ).toBe( true );
	} );

	it( "hands the exporter Quick Look's options: 2048-pixel textures, a horizontal plane", async () => {
		const parse = vi.spyOn( USDZExporter.prototype, 'parseAsync' );
		const { root } = exportRoot( stageBoard().board );
		const bytes = await usdz( root );
		expect( parse ).toHaveBeenCalledWith( root, EXPORT );
		expect( EXPORT ).toEqual( {
			quickLookCompatible: true,
			maxTextureSize: 2048,
			ar: {
				anchoring: { type: 'plane' },
				planeAnchoring: { alignment: 'horizontal' },
			},
		} );
		// The file whole: a zip's local file header first.
		expect( Array.from( new Uint8Array( bytes ).slice( 0, 4 ) ) ).toEqual( [
			0x50, 0x4b, 0x03, 0x04,
		] );
	} );
} );
