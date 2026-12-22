/**
 * The 3D view's parts (M14, #139): the colours and stripes, the geometry and the deck.
 */
import { describe, expect, it, vi } from 'vitest';
import { Box3, RepeatWrapping, SRGBColorSpace, Texture, Vector3 } from 'three';
import { deck, geometry, part } from '../../assets/src/builder/three/parts';
import {
	COLOURS,
	rgb,
	stripes,
} from '../../assets/src/builder/three/materials';
import { face } from '../../assets/src/builder/three/shapes';
import { scene } from './support/scene';
import { look, meshes, none } from './support/three-parts';

describe( 'rgb', () => {
	it( 'reads a colour’s channels', () => {
		expect( rgb( '#e7cf9f' ) ).toEqual( [ 0xe7, 0xcf, 0x9f ] );
		expect( rgb( '#010203' ) ).toEqual( [ 1, 2, 3 ] );
	} );
} );

describe( 'stripes', () => {
	it( 'has a band a ply, the two tones in turn', () => {
		const texture = stripes( 7 );
		expect( texture.image.width ).toBe( 1 );
		expect( texture.image.height ).toBe( 7 );
		const data = texture.image.data as Uint8Array;
		expect( [ ...data.slice( 0, 4 ) ] ).toEqual( [
			...rgb( COLOURS.ply[ 0 ] ),
			255,
		] );
		expect( [ ...data.slice( 4, 8 ) ] ).toEqual( [
			...rgb( COLOURS.ply[ 1 ] ),
			255,
		] );
		expect( [ ...data.slice( 24, 28 ) ] ).toEqual( [
			...rgb( COLOURS.ply[ 0 ] ),
			255,
		] );
		expect( texture.colorSpace ).toBe( SRGBColorSpace );
		expect( texture.wrapS ).toBe( RepeatWrapping );
		expect( texture.version ).toBeGreaterThan( 0 );
	} );

	it( 'has one band at least, and whole ones', () => {
		expect( stripes( 0 ).image.height ).toBe( 1 );
		expect( stripes( 6.6 ).image.height ).toBe( 7 );
	} );
} );

describe( 'geometry', () => {
	it( 'holds the face’s points, places and triangles, with normals', () => {
		const shape = face( scene().deck, 'top' );
		const made = geometry( shape );
		expect( made.getAttribute( 'position' ).count ).toBe(
			shape.points.length / 3
		);
		expect( made.getAttribute( 'uv' ).count ).toBe( shape.uvs.length / 2 );
		expect( made.getIndex()?.count ).toBe( shape.triangles.length );
		// The top's normal points up, out of the board.
		expect( made.getAttribute( 'normal' ).getZ( 8 ) ).toBeGreaterThan(
			0.9
		);
	} );
} );

describe( 'deck', () => {
	it( 'is the deck’s width and length, the top at the origin', () => {
		const group = deck( scene(), none, COLOURS.maple );
		expect( group.name ).toBe( 'deck' );
		expect( group.userData ).toEqual( { slot: 'deck', part: 101 } );
		const box = new Box3().setFromObject( group );
		const size = box.getSize( new Vector3() );
		// Within half a millimetre of its specs (the plan's accuracy limit).
		expect( Math.abs( size.x - 812.8 ) ).toBeLessThan( 0.5 );
		expect( Math.abs( size.y - 209.55 ) ).toBeLessThan( 0.5 );
		expect( box.min.z ).toBeCloseTo( -11, 3 );
	} );

	it( 'draws its top at the top and its underside the deck’s thickness under it', () => {
		const [ top, bottom ] = deck( scene(), none, COLOURS.maple ).children;
		const over = new Box3().setFromObject( top! );
		const under = new Box3().setFromObject( bottom! );
		expect( over.min.z - under.min.z ).toBeCloseTo( 11, 3 );
	} );

	it( 'draws the maple, a graphic, and the plies on its edge', () => {
		const [ top, bottom, side ] = meshes(
			deck( scene(), none, COLOURS.maple )
		);
		expect( look( top ).map ).toBeNull();
		expect( look( top ).color.getHexString() ).toBe(
			COLOURS.maple.slice( 1 )
		);
		expect( look( bottom ).color.getHexString() ).toBe(
			COLOURS.maple.slice( 1 )
		);
		expect( ( look( side ).map?.image as { height: number } ).height ).toBe(
			7
		);
		expect( look( side ).color.getHexString() ).toBe( 'ffffff' );
	} );

	it( 'draws its top and underside in the shop’s maple, and its edge in its plies (D-601)', () => {
		const [ top, bottom, side ] = meshes(
			deck( scene(), none, '#102030' )
		);
		expect( look( top ).color.getHexString() ).toBe( '102030' );
		expect( look( bottom ).color.getHexString() ).toBe( '102030' );
		expect( look( side ).color.getHexString() ).toBe( 'ffffff' );
		const [ through ] = meshes( part( 'deck', scene(), none, '#102030' )! );
		expect( look( through ).color.getHexString() ).toBe( '102030' );
	} );

	it( 'draws a grip without a texture in the grip’s colour', () => {
		const gripped = { ...scene(), grip: { part: 5, texture: null } };
		const [ top ] = meshes( deck( gripped, none, COLOURS.maple ) );
		expect( look( top ).color.getHexString() ).toBe(
			COLOURS.grip.slice( 1 )
		);
	} );

	it( 'textures the top from the deck’s, or the grip’s, and the bottom from the graphic', () => {
		const arrive: ( ( texture: Texture ) => void )[] = [];
		const load = vi.fn(
			( url: string | null | undefined, use: ( t: Texture ) => void ) => {
				if ( ! url ) {
					return null;
				}
				arrive.push( use );
				return new Texture();
			}
		);
		const textured = scene();
		textured.deck.texture = { top: '/top.png', bottom: '/bottom.png' };
		const [ top, bottom ] = meshes(
			deck( textured, { load }, COLOURS.maple )
		);
		expect( load ).toHaveBeenCalledWith(
			'/top.png',
			expect.any( Function ),
			COLOURS.maple
		);
		expect( load ).toHaveBeenCalledWith(
			'/bottom.png',
			expect.any( Function ),
			COLOURS.maple
		);
		for ( const use of arrive ) {
			use( new Texture() );
		}
		expect( look( top ).map ).toBeInstanceOf( Texture );
		expect( look( top ).color.getHexString() ).toBe( 'ffffff' );
		expect( look( bottom ).map ).toBeInstanceOf( Texture );
		const gripped = {
			...scene(),
			grip: { part: 5, texture: '/grip.png' },
		};
		deck( gripped, { load }, COLOURS.maple );
		expect( load ).toHaveBeenCalledWith(
			'/grip.png',
			expect.any( Function ),
			COLOURS.grip
		);
		// The shopper's graphic is laid where it lies on the underside, on the deck's own width and length (D-2162).
		const placed = scene();
		placed.deck.texture = { top: null, bottom: '/graphic.png' };
		placed.deck.art = { x: 1, y: -2, width: 3, height: 4, turn: 90 };
		deck( placed, { load }, COLOURS.maple );
		expect( load ).toHaveBeenCalledWith(
			'/graphic.png',
			expect.any( Function ),
			COLOURS.maple,
			{
				x: 1,
				y: -2,
				width: 3,
				height: 4,
				turn: 90,
				across: placed.deck.width,
				along: placed.deck.length,
			}
		);
	} );

	// F1: a texture's part is drawn in its colour until its image arrives, and stays in it where the image fails.
	it( 'draws a textured part in its colour until its image arrives, then in the image', () => {
		let arrive: ( ( texture: Texture ) => void ) | undefined;
		const pending = new Texture();
		const load = vi.fn(
			( url: string | null | undefined, use: ( t: Texture ) => void ) => {
				if ( ! url ) {
					return null;
				}
				arrive = use;
				return pending;
			}
		);
		const textured = scene();
		textured.deck.texture = { top: null, bottom: '/bottom.png' };
		const [ , bottom ] = meshes(
			deck( textured, { load }, COLOURS.maple )
		);
		expect( look( bottom ).map ).toBeNull();
		expect( look( bottom ).color.getHexString() ).toBe(
			COLOURS.maple.slice( 1 )
		);
		// Given back with the material even where its image never arrives.
		expect( look( bottom ).userData.texture ).toBe( pending );
		const version = look( bottom ).version;
		arrive!( pending );
		expect( look( bottom ).map ).toBe( pending );
		expect( look( bottom ).color.getHexString() ).toBe( 'ffffff' );
		expect( look( bottom ).version ).toBeGreaterThan( version );
	} );

	it( 'is rough on top and smoother underneath', () => {
		const [ top, bottom, side ] = meshes(
			deck( scene(), none, COLOURS.maple )
		);
		expect( look( top ).roughness ).toBe( 0.85 );
		expect( look( bottom ).roughness ).toBe( 0.6 );
		expect( look( side ).roughness ).toBe( 0.7 );
		expect( look( top ).metalness ).toBe( 0 );
	} );
} );
