/**
 * The 3D view's parts (M14, #139): the bearings, risers and bolts.
 */
import { describe, expect, it } from 'vitest';
import {
	Box3,
	BoxGeometry,
	CylinderGeometry,
	LatheGeometry,
	Mesh,
	Vector3,
	type Group,
} from 'three';
import { TRUCK } from '../../assets/src/builder/three/hardware';
import {
	BOLT,
	bolts,
	drawnFrom,
	risers,
	wheels,
} from '../../assets/src/builder/three/parts';
import { COLOURS, FINISHES } from '../../assets/src/builder/three/materials';
import { spot, surface } from '../../assets/src/builder/three/shapes';
import { SLOTS, type Scene } from '../../assets/src/builder/three/scene';
import { scene } from './support/scene';
import { look, meshes, none } from './support/three-parts';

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
		// Risers picked with no trucks are not drawn (they take the baseplate's size), so the nut sits under the deck,
		// not a riser's thickness below it with nothing there (the 1.14.0 audit's FRT-701).
		const unheld = {
			...scene(),
			trucks: null,
			risers: { part: 9, thickness: 6000 },
			bolts: { ...scene().bolts!, length: 31750 },
		};
		expect( nuts( unheld )[ 0 ]!.position.z ).toBeCloseTo(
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
