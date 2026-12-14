/**
 * The 3D view's parts (M14, #139): each slot a group of its own from the scene's sizes, its texture or its colour,
 * and what each is drawn from, so a part change swaps one group.
 */
import { describe, expect, it, vi } from 'vitest';
import {
	Box3,
	type BufferAttribute,
	BoxGeometry,
	CylinderGeometry,
	LatheGeometry,
	Mesh,
	MeshStandardMaterial,
	RepeatWrapping,
	SRGBColorSpace,
	Texture,
	Vector3,
	type Group,
} from 'three';
import {
	BOLT,
	TRUCK,
	bolts,
	deck,
	drawnFrom,
	geometry,
	part,
	risers,
	trucks,
	wheels,
} from '../../assets/src/builder/three/parts';
import {
	asked,
	COLOURS,
	FINISHES,
	rgb,
	stripes,
} from '../../assets/src/builder/three/materials';
import {
	face,
	photoUv,
	spot,
	surface,
} from '../../assets/src/builder/three/shapes';
import { SLOTS, type Scene } from '../../assets/src/builder/three/scene';
import { scene } from './support/scene';

const none = { load: () => null };

/**
 * A group's meshes.
 *
 * @param group The group.
 */
function meshes( group: Group | null ): Mesh[] {
	return ( group?.children ?? [] ).filter(
		( child ): child is Mesh => child instanceof Mesh
	);
}

/**
 * A mesh's material, as the parts make it.
 *
 * @param mesh The mesh.
 */
function look( mesh: Mesh | undefined ): MeshStandardMaterial {
	return mesh?.material as MeshStandardMaterial;
}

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
		const group = deck( scene(), none );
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
		const [ top, bottom ] = deck( scene(), none ).children;
		const over = new Box3().setFromObject( top! );
		const under = new Box3().setFromObject( bottom! );
		expect( over.min.z - under.min.z ).toBeCloseTo( 11, 3 );
	} );

	it( 'draws the maple, a graphic, and the plies on its edge', () => {
		const [ top, bottom, side ] = meshes( deck( scene(), none ) );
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
		const [ top ] = meshes( deck( gripped, none ) );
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
		const [ top, bottom ] = meshes( deck( textured, { load } ) );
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
		deck( gripped, { load } );
		expect( load ).toHaveBeenCalledWith(
			'/grip.png',
			expect.any( Function ),
			COLOURS.grip
		);
		// The shopper's graphic is laid where it lies on the underside, on the deck's own width and length (D-2162).
		const placed = scene();
		placed.deck.texture = { top: null, bottom: '/graphic.png' };
		placed.deck.art = { x: 1, y: -2, width: 3, height: 4, turn: 90 };
		deck( placed, { load } );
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
		const [ , bottom ] = meshes( deck( textured, { load } ) );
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
		const [ top, bottom, side ] = meshes( deck( scene(), none ) );
		expect( look( top ).roughness ).toBe( 0.85 );
		expect( look( bottom ).roughness ).toBe( 0.6 );
		expect( look( side ).roughness ).toBe( 0.7 );
		expect( look( top ).metalness ).toBe( 0 );
	} );
} );

describe( 'trucks', () => {
	/**
	 * A truck's pieces by name, the first of each, from the group's meshes.
	 *
	 * @param group The trucks' group.
	 */
	const named = ( group: Group | null ): Record< string, Mesh > => {
		const found: Record< string, Mesh > = {};
		for ( const one of meshes( group ) ) {
			found[ one.name ] ??= one;
		}
		return found;
	};

	it( 'is none without trucks', () => {
		expect( trucks( { ...scene(), trucks: null } ) ).toBeNull();
		expect( trucks( { deck: scene().deck } ) ).toBeNull();
	} );

	it( 'puts each on its holes, its axle the truck’s height under the deck', () => {
		// The scene's own centres (F9), between each truck's rows of holes.
		const group = trucks( scene() );
		expect( group?.userData ).toEqual( { slot: 'trucks', part: 202 } );
		const parts = meshes( group );
		expect( parts ).toHaveLength( 46 );
		const { baseplate, axle, hanger } = named( group );
		expect( baseplate!.position.x ).toBeCloseTo( 207.963, 6 );
		expect( baseplate!.position.y ).toBeCloseTo( 0, 6 );
		expect( baseplate!.position.z ).toBeCloseTo( -11 - TRUCK.plate / 2, 6 );
		expect( parts[ 23 ]!.name ).toBe( 'baseplate' );
		expect( parts[ 23 ]!.position.x ).toBeCloseTo( -207.963, 6 );
		// The baseplate's size, its rounded edges and all (D-2121).
		expect(
			new Box3()
				.setFromObject( baseplate! )
				.getSize( new Vector3() )
				.toArray()
				.map( ( one ) => Math.round( one * 1e6 ) / 1e6 )
		).toEqual( [ 70, 55, 6 ] );
		expect( axle!.position.z ).toBeCloseTo( -63, 6 );
		// The axle's width, and past each end a speed washer, the nylock nut, its collar and a millimetre (D-2136).
		const rod = ( axle!.geometry as CylinderGeometry ).parameters;
		expect( rod.radiusTop ).toBe( TRUCK.axle );
		expect( rod.height ).toBeCloseTo(
			209.55 + 2 * ( 1.2 + 5.5 + 5.5 * 0.45 + 1 ),
			6
		);
		// The hanger's triangle reaches the hanger's width across, about the axle.
		const across = new Box3()
			.setFromObject( hanger! )
			.getSize( new Vector3() );
		expect( across.y ).toBeCloseTo( 140, 3 );
	} );

	// F9: the axle's height is the server's, sent as each truck's centre, as the wheels' places are; nothing here
	// measures it again, so a truck and its wheels move together.
	it( 'draws each truck at the scene’s axle centre, and the wheels at theirs alike', () => {
		const taller = scene();
		taller.trucks!.centres = [
			[ 207963, 0, -66000 ],
			[ -207963, 0, -66000 ],
		];
		taller.wheels!.places = taller.wheels!.places.map( ( [ x, y ] ) => [
			x ?? 0,
			y ?? 0,
			-66000,
		] );
		const { baseplate, axle } = named( trucks( taller ) );
		expect( axle!.position.z ).toBeCloseTo( -66, 6 );
		expect( baseplate!.position.z ).toBeCloseTo( -11 - TRUCK.plate / 2, 6 );
		expect( meshes( wheels( taller, none ) )[ 0 ]!.position.z ).toBeCloseTo(
			-66,
			6
		);
		// The truck's height alone, with the centres the same, moves nothing: it is not measured again.
		const same = scene();
		same.trucks!.height += 5000;
		expect( named( trucks( same ) ).axle!.position.z ).toBeCloseTo(
			-63,
			6
		);
		// A truck on a centre off the line, as another plugin's answer may put it, is drawn there.
		const moved = scene();
		moved.trucks!.centres = [ [ 100000, 5000, -63000 ] ];
		const one = meshes( trucks( moved ) );
		expect( one ).toHaveLength( 23 );
		expect( one[ 0 ]!.position.x ).toBeCloseTo( 100, 6 );
		expect( one[ 0 ]!.position.y ).toBeCloseTo( 5, 6 );
	} );

	it( 'is the truck’s colour, or the plain metal’s, on its hanger, with a silver baseplate, urethane bushings and steel', () => {
		const pieces = named( trucks( scene() ) );
		expect( look( pieces.hanger ).color.getHexString() ).toBe( 'b8bcc2' );
		expect( look( pieces.hanger ).metalness ).toBe( 0.8 );
		expect( look( pieces.hanger ).roughness ).toBe( 0.35 );
		expect( look( pieces.baseplate ).color.getHexString() ).toBe(
			COLOURS.baseplate.slice( 1 )
		);
		expect( look( pieces.bushing ).color.getHexString() ).toBe(
			COLOURS.bushing.slice( 1 )
		);
		expect( look( pieces.bushing ).metalness ).toBe( 0 );
		expect( look( pieces.nut ).color.getHexString() ).toBe(
			COLOURS.steel.slice( 1 )
		);
		const plain = scene();
		plain.trucks!.color = null;
		expect(
			look( named( trucks( plain ) ).hanger ).color.getHexString()
		).toBe( COLOURS.truck.slice( 1 ) );
		plain.trucks!.color = '#112233';
		const coloured = named( trucks( plain ) );
		expect( look( coloured.hanger ).color.getHexString() ).toBe( '112233' );
		expect( look( coloured.arm ).color.getHexString() ).toBe( '112233' );
		expect( look( coloured.baseplate ).color.getHexString() ).toBe(
			COLOURS.baseplate.slice( 1 )
		);
	} );

	// D-2011: the bushings in the colour the trucks' `bushing_colour` spec names, the usual urethane where none, as
	// a scene from before 1.8.0 has.
	it( 'draws the bushings in the colour the scene gives, and the usual urethane where none', () => {
		const given = scene();
		given.trucks!.bushings = { color: '#2f6cc8' };
		const blue = meshes( trucks( given ) ).filter(
			( mesh ) => 'bushing' === mesh.name
		);
		expect( blue ).toHaveLength( 4 );
		for ( const bushing of blue ) {
			expect( look( bushing ).color.getHexString() ).toBe( '2f6cc8' );
			expect( look( bushing ).metalness ).toBe( 0 );
		}
		given.trucks!.bushings = { color: null };
		expect(
			look( named( trucks( given ) ).bushing ).color.getHexString()
		).toBe( COLOURS.bushing.slice( 1 ) );
		delete given.trucks!.bushings;
		expect(
			look( named( trucks( given ) ).bushing ).color.getHexString()
		).toBe( COLOURS.bushing.slice( 1 ) );
	} );

	// L1-8 (D-1953, D-1860): the hanger, the baseplate and their finish from the scene, the usual colours where none.
	it( 'takes the hanger’s and the baseplate’s colours from the scene, and draws each finish', () => {
		const given = scene();
		given.trucks!.color = '#26272b';
		given.trucks!.finish = 'black';
		given.trucks!.baseplate.color = '#b8bcc2';
		const black = named( trucks( given ) );
		for ( const piece of [ 'hanger', 'arm', 'pivot' ] ) {
			expect( look( black[ piece ] ).color.getHexString() ).toBe(
				'26272b'
			);
			expect( look( black[ piece ] ) ).toMatchObject( FINISHES.black );
		}
		expect( look( black.baseplate ).color.getHexString() ).toBe( 'b8bcc2' );
		expect( look( black.baseplate ) ).toMatchObject( FINISHES.raw );
		for ( const finish of [ 'raw', 'gold', 'colour' ] as const ) {
			given.trucks!.finish = finish;
			expect( look( named( trucks( given ) ).hanger ) ).toMatchObject(
				FINISHES[ finish ]
			);
		}
		// A finish the photo gave none of, or a scene from before 1.8.0, is drawn as raw metal.
		given.trucks!.finish = null;
		expect( look( named( trucks( given ) ).hanger ) ).toMatchObject(
			FINISHES.raw
		);
		delete given.trucks!.finish;
		delete given.trucks!.baseplate.color;
		const before = named( trucks( given ) );
		expect( look( before.hanger ) ).toMatchObject( FINISHES.raw );
		expect( look( before.baseplate ).color.getHexString() ).toBe(
			COLOURS.baseplate.slice( 1 )
		);
		// Each finish looks its own: paint is the least metal, and black is rougher than raw.
		expect( FINISHES.colour.metalness ).toBeLessThan(
			FINISHES.black.metalness
		);
		expect( FINISHES.black.roughness ).toBeGreaterThan(
			FINISHES.raw.roughness
		);
	} );

	it( 'stands under a riser', () => {
		const raised = { ...scene(), risers: { part: 9, thickness: 3175 } };
		// The server's centres, under the riser too.
		raised.trucks!.centres = [
			[ 207963, 0, -66175 ],
			[ -207963, 0, -66175 ],
		];
		const { baseplate, axle } = named( trucks( raised ) );
		expect( baseplate!.position.z ).toBeCloseTo( -11 - 3.175 - 3, 6 );
		expect( axle!.position.z ).toBeCloseTo( -66.175, 6 );
	} );

	it( 'keeps every piece in order where the truck is shorter than its baseplate', () => {
		const low = scene();
		low.trucks!.height = 1000;
		low.trucks!.centres = [
			[ 207963, 0, -12000 ],
			[ -207963, 0, -12000 ],
		];
		const pieces = meshes( trucks( low ) );
		expect( pieces.length ).toBeGreaterThan( 0 );
		for ( const one of pieces ) {
			const box = new Box3().setFromObject( one );
			expect( Number.isFinite( box.min.z ) ).toBe( true );
		}
		// Every piece a truck of the usual height has, in the order it builds them (ALL-L5-3).
		const names = ( made: Mesh[] ) => made.map( ( one ) => one.name );
		expect( names( pieces ) ).toEqual(
			names( meshes( trucks( scene() ) ) )
		);
	} );
} );

describe( 'wheels', () => {
	it( 'is none without wheels', () => {
		expect( wheels( { ...scene(), wheels: null }, none ) ).toBeNull();
	} );

	it( 'puts a lathe of the wheel’s profile at each place, sharing one shape', () => {
		const group = wheels( scene(), none );
		expect( group?.userData ).toEqual( { slot: 'wheels', part: 303 } );
		const four = meshes( group );
		expect( four ).toHaveLength( 4 );
		expect( four[ 0 ]!.geometry ).toBeInstanceOf( LatheGeometry );
		expect( four[ 1 ]!.geometry ).toBe( four[ 0 ]!.geometry );
		expect( four[ 3 ]!.material ).toBe( four[ 0 ]!.material );
		expect(
			( four[ 0 ]!.geometry as LatheGeometry ).parameters.segments
		).toBe( 48 );
		expect( four[ 0 ]!.position.toArray() ).toEqual( [
			207.963, 88.775, -63,
		] );
		const box = new Box3().setFromObject( four[ 0 ]! );
		const size = box.getSize( new Vector3() );
		expect( size.y ).toBeCloseTo( 32, 3 );
		expect( size.x ).toBeCloseTo( 54, 0 );
		expect( look( four[ 0 ] ).color.getHexString() ).toBe( 'f4f1ea' );
		// Urethane: a little glossy, and lit by the room at 70 %, so a near-white wheel shows its shading (D-2136).
		expect( look( four[ 0 ] ).roughness ).toBe( 0.42 );
		expect( look( four[ 0 ] ).envMapIntensity ).toBe( 0.7 );
	} );

	it( 'is the plain urethane’s colour without one, and its texture with one', () => {
		const plain = scene();
		plain.wheels!.color = null;
		expect(
			look( meshes( wheels( plain, none ) )[ 0 ] ).color.getHexString()
		).toBe( COLOURS.wheel.slice( 1 ) );
		plain.wheels!.texture = '/wheel.png';
		const load = vi.fn(
			(
				_url: string | null | undefined,
				use: ( t: Texture ) => void
			) => {
				use( new Texture() );
				return null;
			}
		);
		const [ one ] = meshes( wheels( plain, { load } ) );
		expect( load ).toHaveBeenCalledWith(
			'/wheel.png',
			expect.any( Function ),
			COLOURS.wheel
		);
		expect( look( one ).map ).toBeInstanceOf( Texture );
	} );
} );

describe( 'wheels with a face', () => {
	const faced = () => {
		const made = scene();
		made.wheels!.color = '#c81e28';
		made.wheels!.texture = '/wheel-layer.png';
		made.wheels!.face = {
			url: '/wheel-768x768.jpg',
			x: 625,
			y: 625,
			size: 8750,
		};
		return made;
	};
	const loaded = () =>
		vi.fn(
			(
				_url: string | null | undefined,
				use: ( t: Texture ) => void
			) => {
				use( new Texture() );
				return null;
			}
		);

	it( 'maps each wheel’s outer half from the photo and draws the rest in the tread’s colour', () => {
		const load = loaded();
		const group = wheels( faced(), { load } );
		const four = ( group?.children ?? [] ) as Group[];
		expect( four ).toHaveLength( 4 );
		const [ outer, rest ] = meshes( four[ 0 ]! );
		expect( outer!.geometry ).toBeInstanceOf( LatheGeometry );
		expect( look( outer ).map ).toBeInstanceOf( Texture );
		expect( look( rest ).map ).toBeNull();
		expect( look( rest ).color.getHexString() ).toBe( 'c81e28' );
		// Both halves urethane, as the plain wheel is (D-2136); the rest asks for no photo.
		for ( const half of [ outer, rest ] ) {
			expect( look( half ) ).toMatchObject( {
				roughness: 0.42,
				envMapIntensity: 0.7,
			} );
		}
		expect( asked( look( rest ) ) ).toBeUndefined();
		expect( load ).toHaveBeenCalledWith(
			'/wheel-768x768.jpg',
			expect.any( Function ),
			'#c81e28'
		);
		expect( load ).not.toHaveBeenCalledWith(
			'/wheel-layer.png',
			expect.any( Function ),
			expect.anything()
		);
		// One shape for the four, each half's.
		expect( meshes( four[ 3 ]! )[ 0 ]!.geometry ).toBe( outer!.geometry );
	} );

	it( 'projects the photo along the axle: the axle at the box’s centre, the edge at its sides', () => {
		const [ outer ] = meshes(
			( wheels( faced(), { load: loaded() } )?.children ??
				[] )[ 0 ] as Group
		);
		const position = outer!.geometry.getAttribute( 'position' );
		const uv = outer!.geometry.getAttribute( 'uv' );
		for ( let at = 0; at < position.count; at++ ) {
			const [ u, v ] = photoUv(
				position.getX( at ),
				position.getZ( at ),
				27,
				{ x: 625, y: 625, w: 8750, h: 8750 }
			);
			expect( uv.getX( at ) ).toBeCloseTo( u, 6 );
			expect( uv.getY( at ) ).toBeCloseTo( v, 6 );
		}
		const us = Array.from( { length: uv.count }, ( _, at ) =>
			uv.getX( at )
		);
		expect( Math.max( ...us ) ).toBeCloseTo( 0.9375, 3 );
		expect( Math.min( ...us ) ).toBeCloseTo( 0.0625, 3 );
	} );

	it( 'turns the wheels on the far side half round, so each outer half faces out and reads the right way round', () => {
		const made = faced();
		const four = ( wheels( made, { load: loaded() } )?.children ??
			[] ) as Group[];
		made.wheels!.places.forEach( ( place, at ) => {
			const one = four[ at ]!;
			expect( one.rotation.z ).toBeCloseTo(
				( place[ 1 ] ?? 0 ) > 0 ? Math.PI : 0,
				9
			);
			expect( one.position.toArray() ).toEqual( spot( place ) );
		} );
		const box = new Box3().setFromObject( four[ 0 ]! );
		expect( box.getSize( new Vector3() ).y ).toBeCloseTo( 32, 3 );
	} );

	it( 'turns no wheel on the middle line, and marks the photo’s places for the GPU', () => {
		const made = faced();
		made.wheels!.places = [ [ 100, 0, -30 ] ];
		const [ one ] = ( wheels( made, { load: loaded() } )?.children ??
			[] ) as Group[];
		expect( one!.rotation.z ).toBe( 0 );
		const [ outer ] = meshes( one! );
		expect(
			( outer!.geometry.getAttribute( 'uv' ) as BufferAttribute ).version
		).toBeGreaterThan( 0 );
	} );
} );

// L1-8 (D-1954, D-1860): a pack's four faces, one a wheel in the places' order, each with its own tread.
describe( 'wheels of a pack', () => {
	const PACK = [
		{ url: '/a.jpg', x: 0, y: 0, w: 5000, h: 5000, tread: '#112233' },
		{ url: '/a.jpg', x: 5000, y: 0, w: 5000, h: 5000, tread: '#445566' },
		{ url: '/c.jpg', x: 100, y: 200, w: 2500, h: 9000, tread: '#778899' },
		{ url: '/d.jpg', x: 300, y: 400, w: 9000, h: 9000, tread: '#aabbcc' },
	];
	const packed = () => {
		const made = scene();
		made.wheels!.color = '#c81e28';
		made.wheels!.face = {
			url: '/pack.jpg',
			x: 625,
			y: 625,
			size: 8750,
		};
		made.wheels!.faces = structuredClone( PACK );
		return made;
	};
	const loaded = () =>
		vi.fn(
			(
				_url: string | null | undefined,
				use: ( t: Texture ) => void
			) => {
				use( new Texture() );
				return null;
			}
		);

	it( 'maps each wheel from its own face, in the places’ order, its rest in its own tread', () => {
		const load = loaded();
		const four = ( wheels( packed(), { load } )?.children ??
			[] ) as Group[];
		expect( four ).toHaveLength( 4 );
		PACK.forEach( ( own, at ) => {
			const [ outer, rest ] = meshes( four[ at ]! );
			expect( look( rest ).color.getHexString() ).toBe(
				own.tread.slice( 1 )
			);
			expect( look( outer ).map ).toBeInstanceOf( Texture );
			expect( load ).toHaveBeenCalledWith(
				own.url,
				expect.any( Function ),
				own.tread
			);
			const position = outer!.geometry.getAttribute( 'position' );
			const uv = outer!.geometry.getAttribute( 'uv' );
			for ( const point of [ 0, Math.floor( position.count / 2 ) ] ) {
				const [ u, v ] = photoUv(
					position.getX( point ),
					position.getZ( point ),
					27,
					own
				);
				expect( uv.getX( point ) ).toBeCloseTo( u, 6 );
				expect( uv.getY( point ) ).toBeCloseTo( v, 6 );
			}
			expect( four[ at ]!.position.toArray() ).toEqual(
				spot( packed().wheels!.places[ at ]! )
			);
		} );
		// Each face its own shape and photo; the rest of the profile is one for all.
		const [ a, b ] = [ four[ 0 ]!, four[ 1 ]! ].map( meshes );
		expect( b![ 0 ]!.geometry ).not.toBe( a![ 0 ]!.geometry );
		expect( b![ 0 ]!.material ).not.toBe( a![ 0 ]!.material );
		expect( b![ 1 ]!.material ).not.toBe( a![ 1 ]!.material );
		expect( b![ 1 ]!.geometry ).toBe( a![ 1 ]!.geometry );
		// The pack's own photo is no wheel's face once the four are there.
		expect( load ).not.toHaveBeenCalledWith(
			'/pack.jpg',
			expect.any( Function ),
			expect.anything()
		);
		// A row's face is as tall as it is wide on the wheel: its box is a quarter of the photo's width and all its height.
		const row = meshes( four[ 2 ]! )[ 0 ]!.geometry.getAttribute( 'uv' );
		const us = Array.from( { length: row.count }, ( _, at ) =>
			row.getX( at )
		);
		const vs = Array.from( { length: row.count }, ( _, at ) =>
			row.getY( at )
		);
		expect( Math.max( ...us ) - Math.min( ...us ) ).toBeCloseTo( 0.25, 2 );
		expect( Math.max( ...vs ) - Math.min( ...vs ) ).toBeCloseTo( 0.9, 2 );
	} );

	it( 'draws the single face, as before, where the wheels are no pack', () => {
		const load = loaded();
		const made = packed();
		made.wheels!.faces = [];
		const four = ( wheels( made, { load } )?.children ?? [] ) as Group[];
		expect( four ).toHaveLength( 4 );
		expect( look( meshes( four[ 1 ]! )[ 1 ] ).color.getHexString() ).toBe(
			'c81e28'
		);
		expect( load ).toHaveBeenCalledWith(
			'/pack.jpg',
			expect.any( Function ),
			'#c81e28'
		);
		// One face for the four: one outer shape, one photo, one rest and one tread between them.
		const [ first, last ] = [ four[ 0 ]!, four[ 3 ]! ].map( meshes );
		expect( last![ 0 ]!.geometry ).toBe( first![ 0 ]!.geometry );
		expect( last![ 0 ]!.material ).toBe( first![ 0 ]!.material );
		expect( last![ 1 ]!.geometry ).toBe( first![ 1 ]!.geometry );
		expect( last![ 1 ]!.material ).toBe( first![ 1 ]!.material );
		delete made.wheels!.faces;
		expect( wheels( made, { load } )?.children ?? [] ).toHaveLength( 4 );
	} );
} );

// L1-8 (D-1953, D-1860): the bearings the build counts, in each wheel's two seats, in their photo's colour.
describe( 'bearings', () => {
	const bearing = ( group: Group | null ): Mesh[] =>
		meshes( group ).filter( ( one ) => 'bearing' === one.name );

	it( 'are none where the build counts none', () => {
		expect( bearing( wheels( scene(), none ) ) ).toHaveLength( 0 );
		const made = scene();
		made.bearings = null;
		expect( bearing( wheels( made, none ) ) ).toHaveLength( 0 );
	} );

	it( 'sit in both seats of every wheel, inside the wheel, in their colour and finish', () => {
		const made = scene();
		made.bearings = { part: 77, color: '#26272b', finish: 'black' };
		const group = wheels( made, none );
		const rings = bearing( group );
		expect( rings ).toHaveLength( 8 );
		expect( look( rings[ 0 ] ).color.getHexString() ).toBe( '26272b' );
		expect( look( rings[ 0 ] ) ).toMatchObject( FINISHES.black );
		const width = 32;
		made.wheels!.places.forEach( ( place, at ) => {
			const [ x, y, z ] = spot( place );
			for ( const one of rings.slice( at * 2, at * 2 + 2 ) ) {
				expect( one.position.toArray() ).toEqual( [ x, y, z ] );
				const box = new Box3().setFromObject( one );
				// Within the wheel's width and its seat, about the axle.
				expect( box.max.y - y ).toBeLessThanOrEqual( width / 2 );
				expect( y - box.min.y ).toBeLessThanOrEqual( width / 2 );
				expect( box.max.x - x ).toBeLessThanOrEqual( 11 );
				expect( box.max.z - z ).toBeLessThanOrEqual( 11 );
			}
			// One in each side's seat.
			const [ near, far ] = rings
				.slice( at * 2, at * 2 + 2 )
				.map(
					( one ) =>
						new Box3()
							.setFromObject( one )
							.getCenter( new Vector3() ).y - y
				);
			expect( near! * far! ).toBeLessThan( 0 );
		} );
		made.bearings = { part: 77, color: null, finish: null };
		const plain = bearing( wheels( made, none ) );
		expect( look( plain[ 0 ] ).color.getHexString() ).toBe(
			COLOURS.steel.slice( 1 )
		);
		expect( look( plain[ 0 ] ) ).toMatchObject( FINISHES.raw );
	} );

	// D-2121: each shield between its steel races, which share one shape and one steel for the whole set.
	it( 'show their shields between steel races, the races in steel whatever the shields’ colour', () => {
		const made = scene();
		made.bearings = { part: 77, color: '#c4161c', finish: 'colour' };
		const all = meshes( wheels( made, none ) );
		const races = all.filter( ( one ) => 'bearing-race' === one.name );
		const shields = all.filter( ( one ) => 'bearing' === one.name );
		expect( races ).toHaveLength( 8 );
		expect( look( races[ 0 ] ).color.getHexString() ).toBe(
			COLOURS.steel.slice( 1 )
		);
		expect( look( races[ 0 ] ) ).toMatchObject( {
			roughness: 0.25,
			metalness: 0.9,
		} );
		expect( look( shields[ 0 ] ).color.getHexString() ).toBe( 'c4161c' );
		expect( new Set( races.map( ( one ) => one.geometry ) ).size ).toBe(
			1
		);
		expect( new Set( races.map( ( one ) => one.material ) ).size ).toBe(
			1
		);
		// Each race beside its shield, at the same place and turn.
		races.forEach( ( race, at ) => {
			expect( race.position.toArray() ).toEqual(
				shields[ at ]!.position.toArray()
			);
			expect( race.rotation.z ).toBe( shields[ at ]!.rotation.z );
		} );
		expect(
			( races[ 0 ]!.geometry as LatheGeometry ).parameters.segments
		).toBe( 24 );
	} );

	it( 'are drawn with the wheels, so a change of bearings swaps the wheels alone', () => {
		const before = scene();
		const after = scene();
		after.bearings = { part: 77, color: '#26272b', finish: 'black' };
		expect(
			SLOTS.filter(
				( slot ) =>
					drawnFrom( slot, before ) !== drawnFrom( slot, after )
			)
		).toEqual( [ 'wheels' ] );
	} );
} );

describe( 'risers', () => {
	it( 'is none without a riser, a truck, or any thickness', () => {
		expect( risers( scene() ) ).toBeNull();
		expect(
			risers( {
				...scene(),
				risers: { part: 9, thickness: 3175 },
				trucks: null,
			} )
		).toBeNull();
		expect(
			risers( { ...scene(), risers: { part: 9, thickness: 0 } } )
		).toBeNull();
	} );

	it( 'puts a pad the baseplate’s size under the deck at each truck', () => {
		const group = risers( {
			...scene(),
			risers: { part: 9, thickness: 3175 },
		} );
		expect( group?.userData ).toEqual( { slot: 'risers', part: 9 } );
		const two = meshes( group );
		expect( two ).toHaveLength( 2 );
		expect(
			( two[ 0 ]!.geometry as BoxGeometry ).parameters
		).toMatchObject( { width: 70, height: 55 } );
		expect(
			( two[ 0 ]!.geometry as BoxGeometry ).parameters.depth
		).toBeCloseTo( 3.175, 6 );
		expect( two[ 0 ]!.position.z ).toBeCloseTo( -11 - 3.175 / 2, 6 );
		expect( two[ 1 ]!.position.x ).toBeCloseTo( -207.963, 6 );
		expect( look( two[ 0 ] ).color.getHexString() ).toBe(
			COLOURS.riser.slice( 1 )
		);
	} );
} );

describe( 'bolts', () => {
	it( 'is none without bolts', () => {
		expect( bolts( { ...scene(), bolts: null } ) ).toBeNull();
	} );

	it( 'puts a head on the deck’s top and a shank down through it at each hole', () => {
		const board = scene();
		const group = bolts( board );
		expect( group?.userData ).toEqual( { slot: 'bolts', part: 404 } );
		const parts = meshes( group );
		expect( parts ).toHaveLength( 32 );
		const [ head, shank, fast, collar ] = parts;
		const top = surface( board.deck, 180.975, 20.638 );
		// Its nylock nut under the baseplate: the deck's 11 mm and the plate's, then the hex and its collar (D-2136).
		expect( fast!.name ).toBe( 'bolt-nut' );
		expect( fast!.position.x ).toBe( 180.975 );
		expect( fast!.position.y ).toBe( 20.638 );
		expect( fast!.position.z ).toBeCloseTo(
			top - 11 - TRUCK.plate - BOLT.hex / 2,
			9
		);
		expect( collar!.name ).toBe( 'bolt-collar' );
		expect( collar!.position.x ).toBe( 180.975 );
		expect( collar!.position.y ).toBe( 20.638 );
		expect( collar!.position.z ).toBeCloseTo(
			top - 11 - TRUCK.plate - BOLT.hex - BOLT.collar / 2,
			9
		);
		expect( collar!.rotation.x ).toBeCloseTo( Math.PI / 2, 9 );
		const ring = new Box3()
			.setFromObject( collar! )
			.getSize( new Vector3() );
		expect( ring.z ).toBeCloseTo( BOLT.collar, 6 );
		expect( ring.x ).toBeCloseTo( 2 * BOLT.ring, 6 );
		expect( fast!.rotation.x ).toBeCloseTo( Math.PI / 2, 9 );
		// A hex nut's flats are flat: each face its own points.
		expect( fast!.geometry.getIndex() ).toBeNull();
		expect(
			new Box3().setFromObject( fast! ).getSize( new Vector3() ).z
		).toBeCloseTo( BOLT.hex, 6 );
		expect( head!.position.toArray() ).toEqual( [
			180.975,
			20.638,
			top + BOLT.rise / 2,
		] );
		expect( shank!.position.z ).toBeCloseTo( top - 25.4 / 2, 6 );
		expect( head!.rotation.x ).toBeCloseTo( Math.PI / 2, 9 );
		expect( shank!.rotation.x ).toBeCloseTo( Math.PI / 2, 9 );
		expect(
			( shank!.geometry as CylinderGeometry ).parameters
		).toMatchObject( { radiusTop: BOLT.shank, radialSegments: 8 } );
		expect(
			( shank!.geometry as CylinderGeometry ).parameters.height
		).toBeCloseTo( 25.4, 9 );
		expect(
			( head!.geometry as CylinderGeometry ).parameters
		).toMatchObject( { radiusTop: BOLT.head, height: BOLT.rise } );
		expect( look( head ).color.getHexString() ).toBe(
			COLOURS.bolt.slice( 1 )
		);
		expect( look( head ).metalness ).toBe( 0.7 );
	} );

	// D-2121: a nut where the bolt reaches through to hold one, under whatever the bolt holds.
	it( 'holds a nut under the riser and the baseplate, the deck alone without trucks, and none on a bolt too short', () => {
		const nuts = ( given: Scene ) =>
			meshes( bolts( given ) ).filter(
				( one ) => 'bolt-nut' === one.name
			);
		const top = surface( scene().deck, 180.975, 20.638 );
		// A riser takes 1 1/4" bolts: a 1" bolt is too short to hold a nut under it.
		const risen = { ...scene(), risers: { part: 9, thickness: 6000 } };
		expect( nuts( risen ) ).toHaveLength( 0 );
		risen.bolts = { ...risen.bolts!, length: 31750 };
		expect( nuts( risen )[ 0 ]!.position.z ).toBeCloseTo(
			top - 11 - 6 - TRUCK.plate - BOLT.hex / 2,
			6
		);
		const bare = { ...scene(), trucks: null };
		expect( nuts( bare )[ 0 ]!.position.z ).toBeCloseTo(
			top - 11 - BOLT.hex / 2,
			6
		);
		// 21.8 mm reaches through the deck, the plate and a nylock nut; a little less holds none.
		const exact = scene();
		exact.bolts!.length = 21810;
		expect( nuts( exact ) ).toHaveLength( 8 );
		// Exactly as long as what it holds and its nut: it holds one (the 1.9.0 audit's TEST-4, D-2262).
		exact.bolts!.length = 21800;
		expect( nuts( exact ) ).toHaveLength( 8 );
		exact.bolts!.length = 21790;
		expect( nuts( exact ) ).toHaveLength( 0 );
		expect( meshes( bolts( exact ) ) ).toHaveLength( 16 );
	} );

	// L1-8 (D-1953, D-1860): the heads in the hardware's colour and finish, the usual where none.
	it( 'draws the hardware in the colour and finish its photo gives', () => {
		const given = scene();
		given.bolts!.color = '#c9a54e';
		given.bolts!.finish = 'gold';
		const [ head, shank ] = meshes( bolts( given ) );
		expect( look( head ).color.getHexString() ).toBe( 'c9a54e' );
		expect( look( head ) ).toMatchObject( FINISHES.gold );
		expect( look( shank ).color.getHexString() ).toBe( 'c9a54e' );
		given.bolts!.color = null;
		given.bolts!.finish = null;
		const [ plain ] = meshes( bolts( given ) );
		expect( look( plain ).color.getHexString() ).toBe(
			COLOURS.bolt.slice( 1 )
		);
		expect( look( plain ).metalness ).toBe( 0.7 );
	} );
} );

describe( 'part', () => {
	it( 'makes each slot’s group', () => {
		const full = { ...scene(), risers: { part: 9, thickness: 3175 } };
		for ( const slot of SLOTS ) {
			expect( part( slot, full, none )?.name ).toBe( slot );
		}
	} );
} );

describe( 'drawnFrom', () => {
	it( 'changes for a part’s own change, and for those it stands on, and no other', () => {
		const before = scene();
		const after = scene();
		after.wheels!.color = '#000000';
		const changed = SLOTS.filter(
			( slot ) => drawnFrom( slot, before ) !== drawnFrom( slot, after )
		);
		expect( changed ).toEqual( [ 'wheels' ] );
		const thicker = scene();
		thicker.deck.thickness = 12000;
		expect(
			SLOTS.filter(
				( slot ) =>
					drawnFrom( slot, before ) !== drawnFrom( slot, thicker )
			)
		).toEqual( [ 'deck', 'trucks', 'risers', 'bolts' ] );
		const gripped = { ...scene(), grip: { part: 5, texture: null } };
		expect(
			SLOTS.filter(
				( slot ) =>
					drawnFrom( slot, before ) !== drawnFrom( slot, gripped )
			)
		).toEqual( [ 'deck' ] );
		const raised = { ...scene(), risers: { part: 9, thickness: 3175 } };
		expect(
			SLOTS.filter(
				( slot ) =>
					drawnFrom( slot, before ) !== drawnFrom( slot, raised )
			)
		).toEqual( [ 'trucks', 'risers', 'bolts' ] );
		// The bolts' nuts hang under the riser and the baseplate (D-2121): a thicker riser, or no trucks, moves them.
		const deeper = { ...scene(), risers: { part: 9, thickness: 6350 } };
		expect(
			SLOTS.filter(
				( slot ) =>
					drawnFrom( slot, raised ) !== drawnFrom( slot, deeper )
			)
		).toEqual( [ 'trucks', 'risers', 'bolts' ] );
		// A graphic placed on the underside is the deck's alone: the bolts stand on neither it nor its texture.
		const placed = scene();
		placed.deck.art = { x: 0, y: 0, width: 1, height: 1, turn: 0 };
		expect(
			SLOTS.filter(
				( slot ) =>
					drawnFrom( slot, before ) !== drawnFrom( slot, placed )
			)
		).toEqual( [ 'deck' ] );
		expect( JSON.parse( drawnFrom( 'bolts', before ) ) ).toEqual( [
			before.bolts,
			{ ...before.deck, texture: null, art: null },
			0,
			true,
		] );
		expect(
			JSON.parse( drawnFrom( 'bolts', { ...scene(), trucks: null } ) ).at(
				-1
			)
		).toBe( false );
		const other = scene();
		other.trucks!.axle = 215000;
		expect(
			SLOTS.filter(
				( slot ) =>
					drawnFrom( slot, before ) !== drawnFrom( slot, other )
			)
		).toEqual( [ 'trucks', 'risers' ] );
		const longer = scene();
		longer.bolts!.length = 30000;
		expect(
			SLOTS.filter(
				( slot ) =>
					drawnFrom( slot, before ) !== drawnFrom( slot, longer )
			)
		).toEqual( [ 'bolts' ] );
	} );

	it( 'reads a missing slot as empty', () => {
		const bare = { deck: scene().deck };
		const empty = {
			deck: scene().deck,
			trucks: null,
			wheels: null,
			risers: null,
			bolts: null,
			grip: null,
		};
		for ( const slot of SLOTS ) {
			expect( drawnFrom( slot, bare ) ).toBe( drawnFrom( slot, empty ) );
		}
	} );
} );
