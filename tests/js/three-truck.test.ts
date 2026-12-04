/**
 * The detailed truck (M18, L1-5, D-1854): each piece built from the scene's sizes, and none past them: across the
 * axle's width, between the deck's underside (or the riser's) and the axle's underside, and along the baseplate.
 */
import { describe, expect, it } from 'vitest';
import { Box3, MeshStandardMaterial, Vector3, type Mesh } from 'three';
import {
	STACK,
	TRUCK,
	sized,
	truckMeshes,
	type TruckSizes,
} from '../../assets/src/builder/three/truck';
import { trucks } from '../../assets/src/builder/three/parts';
import type { Scene } from '../../assets/src/builder/three/scene';
import { scene } from './support/scene';

const looks = {
	hanger: new MeshStandardMaterial( { name: 'hanger' } ),
	baseplate: new MeshStandardMaterial( { name: 'baseplate' } ),
	bushings: new MeshStandardMaterial( { name: 'bushings' } ),
	steel: new MeshStandardMaterial( { name: 'steel' } ),
};

/**
 * Each piece's box, in the scene's axes, with its name.
 *
 * @param pieces The truck's meshes.
 */
function boxes( pieces: Mesh[] ): [ string, Box3 ][] {
	return pieces.map( ( piece ) => {
		piece.updateMatrixWorld( true );
		return [ piece.name, new Box3().setFromObject( piece ) ];
	} );
}

/**
 * The box a truck must stay in: the axle's width across, from the deck's underside down to the axle's underside,
 * and the baseplate's length along the board.
 *
 * @param size The truck's sizes.
 */
function room( size: TruckSizes ): Box3 {
	const fudge = 1e-3;
	return new Box3()
		.set(
			{
				x: size.x - size.length / 2 - fudge,
				y: size.y - size.width / 2 - fudge,
				z: size.axle - TRUCK.hanger - fudge,
			} as never,
			{
				x: size.x + size.length / 2 + fudge,
				y: size.y + size.width / 2 + fudge,
				z: size.under + fudge,
			} as never
		)
		.clone();
}

/** The fixture with its trucks' sizes changed, as a shop's parts might give them. */
function varied(): [ string, Scene ][] {
	const tall = scene();
	tall.trucks!.centres = tall.trucks!.centres.map( ( [ x, y ] ) => [
		x ?? 0,
		y ?? 0,
		-75000,
	] );
	const short = scene();
	short.trucks!.centres = short.trucks!.centres.map( ( [ x, y ] ) => [
		x ?? 0,
		y ?? 0,
		-30000,
	] );
	const risen = scene();
	risen.risers = { part: 404, thickness: 6350 };
	const narrow = scene();
	narrow.trucks!.axle = 180000;
	narrow.trucks!.hanger = 200000;
	const off = scene();
	off.trucks!.centres = [ [ 100000, 5000, -63000 ] ];
	return [
		[ 'the fixture', scene() ],
		[ 'a tall truck', tall ],
		[ 'a short truck', short ],
		[ 'on risers', risen ],
		[ 'a hanger wider than its axle', narrow ],
		[ 'a centre off the line', off ],
	];
}

describe( 'the detailed truck', () => {
	it.each( varied() )(
		'keeps every piece inside the sizes the scene gives: %s',
		( _case, given ) => {
			for ( const centre of given.trucks!.centres ) {
				const size = sized( given, given.trucks!, centre );
				const inside = room( size );
				for ( const [ name, box ] of boxes(
					truckMeshes( size, looks )
				) ) {
					expect(
						inside.containsBox( box ),
						`${ name }: ${ JSON.stringify( box ) } in ${ JSON.stringify( inside ) }`
					).toBe( true );
				}
			}
		}
	);

	it( 'builds the baseplate, the kingpin and its nut, two bushings with their washers, the hanger and the axle with its nuts', () => {
		const size = sized(
			scene(),
			scene().trucks!,
			scene().trucks!.centres[ 0 ]!
		);
		const names = truckMeshes( size, looks ).map( ( piece ) => piece.name );
		expect( [ ...new Set( names ) ].sort() ).toEqual(
			[
				'arm',
				'axle',
				'axle-nut',
				'axle-washer',
				'baseplate',
				'bushing',
				'hanger',
				'kingpin',
				'nut',
				'pivot',
				'seat',
				'washer',
			].sort()
		);
		const count = ( name: string ) =>
			names.filter( ( one ) => one === name ).length;
		expect( [ count( 'bushing' ), count( 'washer' ) ] ).toEqual( [ 2, 2 ] );
		expect( [ count( 'axle-nut' ), count( 'axle-washer' ) ] ).toEqual( [
			2, 2,
		] );
	} );

	it( 'reads its sizes from the scene, the axle at the server’s centre', () => {
		const given = scene();
		given.risers = { part: 404, thickness: 6000 };
		expect( sized( given, given.trucks!, [ 207963, 0, -63000 ] ) ).toEqual(
			{
				x: 207.963,
				y: 0,
				axle: -63,
				under: -17,
				width: 209.55,
				hanger: 140,
				length: 70,
				across: 55,
				inward: -1,
			}
		);
		expect(
			sized( given, given.trucks!, [ -207963, 0, -63000 ] ).inward
		).toBe( 1 );
	} );

	it( 'stacks the kingpin’s pieces from the baseplate down, each above the axle', () => {
		const size = sized(
			scene(),
			scene().trucks!,
			scene().trucks!.centres[ 0 ]!
		);
		const found = new Map< string, Box3 >();
		for ( const [ name, box ] of boxes( truckMeshes( size, looks ) ) ) {
			if ( ! found.has( name ) ) {
				found.set( name, box );
			}
		}
		const top = ( name: string ) => found.get( name )!.max.z;
		const base = size.under - TRUCK.plate;
		expect( top( 'washer' ) ).toBeCloseTo( base, 6 );
		expect( top( 'bushing' ) ).toBeLessThan( top( 'washer' ) );
		expect( top( 'seat' ) ).toBeLessThan( top( 'bushing' ) );
		expect( top( 'nut' ) ).toBeLessThan( top( 'seat' ) );
		expect( found.get( 'nut' )!.min.z ).toBeGreaterThan( size.axle );
		expect( STACK.kingpin[ 1 ] ).toBeLessThan( 1 );
	} );

	it( 'draws the hanger, the seat and the pivot in the hanger’s metal, the bushings in theirs, and the rest in steel or the baseplate’s', () => {
		const size = sized(
			scene(),
			scene().trucks!,
			scene().trucks!.centres[ 0 ]!
		);
		const of = Object.fromEntries(
			truckMeshes( size, looks ).map( ( piece ) => [
				piece.name,
				( piece.material as MeshStandardMaterial ).name,
			] )
		);
		expect( of ).toEqual( {
			baseplate: 'baseplate',
			kingpin: 'steel',
			washer: 'steel',
			bushing: 'bushings',
			seat: 'hanger',
			nut: 'steel',
			pivot: 'hanger',
			hanger: 'hanger',
			arm: 'hanger',
			axle: 'steel',
			'axle-nut': 'steel',
			'axle-washer': 'steel',
		} );
	} );

	it( 'puts the kingpin toward the board’s middle and the pivot toward its end, on either truck', () => {
		const given = scene();
		for ( const centre of given.trucks!.centres ) {
			const size = sized( given, given.trucks!, centre );
			const at = Object.fromEntries(
				truckMeshes( size, looks ).map( ( piece ) => [
					piece.name,
					piece.position.x,
				] )
			);
			expect( Math.abs( at.kingpin! ) ).toBeLessThan(
				Math.abs( size.x )
			);
			expect( Math.abs( at.pivot! ) ).toBeGreaterThan(
				Math.abs( size.x )
			);
		}
	} );

	// The fixture's truck, piece by piece: each one's place, whether it stands on the scene's z, and its shape's sizes
	// (a box's width, height and depth; a cylinder's radii, height and sides; the hanger's section, front on, and its
	// thickness along the board). The model is ours, so these are its design.
	it( 'draws the fixture’s truck piece by piece to its design', () => {
		const given = scene();
		const size = sized( given, given.trucks!, given.trucks!.centres[ 0 ]! );
		const round = ( value: number ) => Math.round( value * 1000 ) / 1000;
		const drawn = truckMeshes( size, looks ).map( ( piece ) => {
			const made = piece.geometry as unknown as {
				parameters: Record< string, number >;
				type: string;
			};
			const sizes = made.parameters;
			let shape: unknown;
			if ( 'CylinderGeometry' === made.type ) {
				shape = [
					sizes.radiusTop,
					sizes.radiusBottom,
					sizes.height,
					sizes.radialSegments,
				].map( ( one ) => round( one! ) );
			} else if ( 'BoxGeometry' === made.type ) {
				shape = [ sizes.width, sizes.height, sizes.depth ].map(
					( one ) => round( one! )
				);
			} else {
				const at = piece.geometry.getAttribute( 'position' );
				const section = new Set< string >();
				const along = new Set< number >();
				for ( let index = 0; index < at.count; index++ ) {
					section.add(
						`${ round( at.getY( index ) ) },${ round( at.getZ( index ) ) }`
					);
					along.add( round( at.getX( index ) ) );
				}
				shape = {
					section: [ ...section ].sort(),
					along: [ ...along ].sort( ( a, b ) => a - b ),
				};
			}
			return [
				piece.name,
				piece.position.toArray().map( round ),
				round( piece.rotation.x ),
				shape,
			];
		} );
		expect( drawn ).toEqual( [
			[ 'baseplate', [ 207.963, 0, -14 ], 0, [ 70, 55, 6 ] ],
			[ 'kingpin', [ 192.563, 0, -37.7 ], 1.571, [ 3.6, 3.6, 41.4, 20 ] ],
			[
				'washer',
				[ 192.563, 0, -18.15 ],
				1.571,
				[ 12.65, 12.65, 2.3, 20 ],
			],
			[ 'bushing', [ 192.563, 0, -25.05 ], 1.571, [ 11, 11, 11.5, 20 ] ],
			[ 'seat', [ 192.563, 0, -34.94 ], 1.571, [ 12.1, 12.1, 8.28, 20 ] ],
			[
				'bushing',
				[ 192.563, 0, -44.14 ],
				1.571,
				[ 9.9, 9.9, 10.12, 20 ],
			],
			[
				'washer',
				[ 192.563, 0, -50.35 ],
				1.571,
				[ 11.55, 11.55, 2.3, 20 ],
			],
			[ 'nut', [ 192.563, 0, -54.03 ], 1.571, [ 7.2, 7.2, 5.06, 6 ] ],
			[ 'pivot', [ 223.363, 0, -27.12 ], 1.571, [ 6.3, 6.3, 16.56, 20 ] ],
			[
				'hanger',
				[ 207.963, 0, 0 ],
				0,
				{
					section: [
						'-10.8,-39.08',
						'-70,-54',
						'-70,-72',
						'10.8,-39.08',
						'70,-54',
						'70,-72',
					],
					along: [ -9, 9 ],
				},
			],
			[ 'arm', [ 207.963, 0, -45.06 ], 0, [ 30.8, 18, 11.96 ] ],
			[ 'axle', [ 207.963, 0, -63 ], 0, [ 4, 4, 209.55, 12 ] ],
			[ 'axle-nut', [ 207.963, -102.275, -63 ], 0, [ 7.2, 7.2, 5, 6 ] ],
			[ 'axle-washer', [ 207.963, -70.5, -63 ], 0, [ 8, 8, 1, 20 ] ],
			[ 'axle-nut', [ 207.963, 102.275, -63 ], 0, [ 7.2, 7.2, 5, 6 ] ],
			[ 'axle-washer', [ 207.963, 70.5, -63 ], 0, [ 8, 8, 1, 20 ] ],
		] );
	} );

	// Where the fixture's sizes leave a choice untested: a narrow axle's nuts thinner than 5 mm, a short baseplate's
	// bushings sized from its length, a hanger as wide as its axle kept short of the nuts and washers, and a truck on
	// the board's middle line counted the tail's.
	it( 'sizes the nuts, the bushings and the hanger’s reach from a narrow, short truck', () => {
		const given = scene();
		given.trucks!.axle = 150000;
		given.trucks!.hanger = 150000;
		given.trucks!.baseplate = { length: 50000, width: 60000 };
		const size = sized( given, given.trucks!, [ 0, 0, -63000 ] );
		expect( size.inward ).toBe( 1 );
		const pieces = truckMeshes( size, looks );
		const sizes = ( name: string ) =>
			(
				pieces.find( ( piece ) => piece.name === name )!
					.geometry as unknown as {
					parameters: Record< string, number >;
				}
			 ).parameters;
		expect( sizes( 'axle-nut' ).height ).toBeCloseTo( 4.5, 6 );
		expect( sizes( 'bushing' ).radiusTop ).toBeCloseTo( 9, 6 );
		const hanger = new Box3()
			.setFromObject(
				pieces.find( ( piece ) => piece.name === 'hanger' )!
			)
			.getSize( new Vector3() );
		expect( hanger.y ).toBeCloseTo( 150 - 4 * 4.5 - 2, 6 );
	} );

	it( 'is what the trucks’ group draws at each centre', () => {
		const group = trucks( scene() );
		const size = sized(
			scene(),
			scene().trucks!,
			scene().trucks!.centres[ 0 ]!
		);
		expect( group!.children ).toHaveLength(
			2 * truckMeshes( size, looks ).length
		);
	} );
} );
