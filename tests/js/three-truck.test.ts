/**
 * The detailed truck (M18, L1-5, D-1854): each piece built from the scene's sizes, and none past them: across the
 * axle's width, between the deck's underside (or the riser's) and the axle's underside, and along the baseplate. The
 * axle's ends alone stand past its width, by a speed washer and a nylock nut outside each wheel (D-2136).
 */
import { describe, expect, it } from 'vitest';
import {
	Box3,
	type LatheGeometry,
	MeshStandardMaterial,
	Vector3,
	type Mesh,
} from 'three';
import {
	HARDWARE,
	STACK,
	TRUCK,
} from '../../assets/src/builder/three/hardware';
import {
	framed,
	plate,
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
 * and the baseplate's length along the board; past the width at each end by as much again as a piece may stand out.
 *
 * @param size The truck's sizes.
 * @param past How far past the axle's width at each end.
 */
function room( size: TruckSizes, past = 0 ): Box3 {
	const fudge = 1e-3 + past;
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
				const frame = framed( size );
				// The axle and what is on it stand past its width by a washer, the nut, its collar and a millimetre.
				const ends =
					HARDWARE.washerThick + frame.nut + frame.collar + 1;
				for ( const [ name, box ] of boxes(
					truckMeshes( size, looks )
				) ) {
					const inside = room(
						size,
						name.startsWith( 'axle' ) ? ends : 0
					);
					expect(
						inside.containsBox( box ),
						`${ name }: ${ JSON.stringify( box ) } in ${ JSON.stringify( inside ) }`
					).toBe( true );
				}
			}
		}
	);

	it( 'builds the baseplate with its boss, rib and pivot cup, the kingpin and its nylock nut, two bushings with their washers, the hanger and the axle with its washers and nylock nuts', () => {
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
				'axle-collar',
				'axle-nut',
				'axle-washer',
				'baseplate',
				'boss',
				'cup',
				'bushing',
				'hanger',
				'kingpin',
				'nut',
				'nut-collar',
				'pivot',
				'rib',
				'washer',
			].sort()
		);
		const count = ( name: string ) =>
			names.filter( ( one ) => one === name ).length;
		expect( [ count( 'bushing' ), count( 'washer' ) ] ).toEqual( [ 2, 2 ] );
		expect(
			[ 'axle-nut', 'axle-collar', 'axle-washer' ].map( count )
		).toEqual( [ 2, 2, 4 ] );
	} );

	it( 'reads its sizes from the scene, the axle at the server’s centre', () => {
		const given = scene();
		given.risers = { part: 404, thickness: 6000 };
		const read = sized( given, given.trucks!, [ 207963, 0, -63000 ] );
		expect( { ...read, holes: [] } ).toEqual( {
			x: 207.963,
			y: 0,
			axle: -63,
			under: -17,
			width: 209.55,
			hanger: 140,
			length: 70,
			across: 55,
			inward: -1,
			holes: [],
		} );
		// The nose truck's four holes, from its centre, and none of the tail's.
		expect(
			read.holes.map( ( point ) =>
				point.map( ( one ) => Math.round( one * 1000 ) / 1000 )
			)
		).toEqual( [
			[ -26.988, 20.638 ],
			[ -26.988, -20.638 ],
			[ 26.987, 20.638 ],
			[ 26.987, -20.638 ],
		] );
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
		expect( top( 'boss' ) ).toBeCloseTo( base, 6 );
		expect( top( 'washer' ) ).toBeLessThan( top( 'boss' ) );
		// The top washer reaches down past the bushing's top, so the bushing sits in its cup.
		expect( top( 'bushing' ) ).toBeLessThan( top( 'washer' ) );
		expect( found.get( 'washer' )!.min.z ).toBeLessThan( top( 'bushing' ) );
		// The bottom bushing meets the top one, with no ring of the hanger's between them (D-2136).
		const [ upper, lower ] = boxes( truckMeshes( size, looks ) )
			.filter( ( [ name ] ) => 'bushing' === name )
			.map( ( [ , box ] ) => box );
		expect( lower!.max.z ).toBeCloseTo( upper!.min.z, 6 );
		expect( found.has( 'seat' ) ).toBe( false );
		expect( top( 'nut' ) ).toBeLessThan( lower!.min.z );
		expect( top( 'nut-collar' ) ).toBeCloseTo(
			found.get( 'nut' )!.min.z,
			6
		);
		const collar = found.get( 'nut-collar' )!.min.z;
		expect( collar ).toBeGreaterThan( size.axle );
		// The kingpin's threaded end shows below its nut.
		expect( found.get( 'kingpin' )!.min.z ).toBeLessThan( collar );
		expect( STACK.kingpin[ 1 ] ).toBeLessThan( 1 );
	} );

	it( 'draws the hanger, its web and the pivot in the hanger’s metal, the bushings in theirs, and the rest in steel or the baseplate’s', () => {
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
			boss: 'baseplate',
			cup: 'baseplate',
			rib: 'baseplate',
			kingpin: 'steel',
			washer: 'steel',
			bushing: 'bushings',
			nut: 'steel',
			'nut-collar': 'steel',
			pivot: 'hanger',
			hanger: 'hanger',
			arm: 'hanger',
			axle: 'steel',
			'axle-nut': 'steel',
			'axle-collar': 'steel',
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

	// The fixture's truck, piece by piece (D-2121): each one's box in the scene's axes, to a hundredth of a millimetre,
	// and its triangles, 8676 in all. The model is ours, so these are its design.
	it( 'draws the fixture’s truck piece by piece to its design', () => {
		const given = scene();
		const size = sized( given, given.trucks!, given.trucks!.centres[ 0 ]! );
		const round = ( value: number ) => Math.round( value * 100 ) / 100;
		const drawn = boxes( truckMeshes( size, looks ) ).map(
			( [ name, box ] ) => [
				name,
				box.min.toArray().map( round ),
				box.max.toArray().map( round ),
			]
		);
		const triangles = truckMeshes( size, looks ).map(
			( piece ) =>
				(
					piece.geometry.index ??
					piece.geometry.getAttribute( 'position' )
				).count / 3
		);
		expect(
			drawn.map( ( row, at ) => [ ...row, triangles[ at ] ] )
		).toEqual( [
			[ 'baseplate', [ 172.96, -27.5, -17 ], [ 242.96, 27.5, -11 ], 844 ],
			[ 'boss', [ 180.07, -12.49, -22.52 ], [ 205.06, 12.49, -17 ], 448 ],
			[ 'cup', [ 214.36, -9, -28.04 ], [ 232.36, 9, -17 ], 336 ],
			[ 'rib', [ 189.56, -3, -21 ], [ 226.36, 3, -15 ], 168 ],
			[ 'kingpin', [ 187.96, -4.6, -61.16 ], [ 197.16, 4.6, -17 ], 576 ],
			[
				'washer',
				[ 176.39, -16.17, -24.36 ],
				[ 208.73, 16.17, -21.6 ],
				448,
			],
			[
				'bushing',
				[ 176.69, -15.88, -38.16 ],
				[ 208.44, 15.88, -22.52 ],
				1024,
			],
			[
				'bushing',
				[ 177.86, -14.7, -50.12 ],
				[ 207.26, 14.7, -38.16 ],
				704,
			],
			[
				'washer',
				[ 179.33, -13.23, -51.04 ],
				[ 205.79, 13.23, -48.28 ],
				448,
			],
			[ 'nut', [ 185.42, -8.25, -55.64 ], [ 199.71, 8.25, -51.04 ], 60 ],
			[
				'nut-collar',
				[ 185.76, -6.8, -58.4 ],
				[ 199.36, 6.8, -55.64 ],
				528,
			],
			[ 'hanger', [ 194.96, -70, -73 ], [ 220.96, 70, -40 ], 1200 ],
			[ 'arm', [ 182.98, -8.09, -64.94 ], [ 209.46, 8.09, -37 ], 44 ],
			[
				'pivot',
				[ 203.52, -9.55, -45.65 ],
				[ 231.66, 9.55, -15.95 ],
				240,
			],
			[ 'axle', [ 203.96, -114.95, -67 ], [ 211.96, 114.95, -59 ], 48 ],
			[
				'axle-washer',
				[ 201.46, -71.2, -69.5 ],
				[ 214.46, -70, -56.5 ],
				240,
			],
			[
				'axle-washer',
				[ 201.46, -105.98, -69.5 ],
				[ 214.46, -104.77, -56.5 ],
				240,
			],
			[
				'axle-nut',
				[ 201.47, -111.47, -70.5 ],
				[ 214.46, -105.97, -55.5 ],
				60,
			],
			[
				'axle-collar',
				[ 201.76, -113.95, -69.2 ],
				[ 214.16, -111.48, -56.8 ],
				240,
			],
			[
				'axle-washer',
				[ 201.46, 70, -69.5 ],
				[ 214.46, 71.2, -56.5 ],
				240,
			],
			[
				'axle-washer',
				[ 201.46, 104.77, -69.5 ],
				[ 214.46, 105.98, -56.5 ],
				240,
			],
			[
				'axle-nut',
				[ 201.47, 105.98, -70.5 ],
				[ 214.46, 111.48, -55.5 ],
				60,
			],
			[
				'axle-collar',
				[ 201.76, 111.48, -69.2 ],
				[ 214.16, 113.95, -56.8 ],
				240,
			],
		] );
	} );

	// Where the fixture's sizes leave a choice untested: a narrow axle's nuts thinner than 5 mm, a short baseplate's
	// bushings sized from its length, a hanger as wide as its axle kept short of its speed washers, and a truck on
	// the board's middle line counted the tail's.
	it( 'sizes the nuts, the bushings and the hanger’s reach from a narrow, short truck', () => {
		const given = scene();
		given.trucks!.axle = 150000;
		given.trucks!.hanger = 150000;
		given.trucks!.baseplate = { length: 50000, width: 60000 };
		const size = sized( given, given.trucks!, [ 0, 0, -63000 ] );
		expect( size.inward ).toBe( 1 );
		const frame = framed( size );
		expect( frame.nut ).toBeCloseTo( 4.5, 6 );
		expect( frame.bushing ).toBeCloseTo( 50 * 0.21, 6 );
		expect( frame.nut ).toBeLessThan( 5.5 );
		expect( frame.collar ).toBeCloseTo( 4.5 * 0.45, 6 );
		expect( frame.reach ).toBeCloseTo( 150 - 2 * 1.2, 6 );
		const pieces = truckMeshes( size, looks );
		const of = ( name: string ) =>
			new Box3()
				.setFromObject(
					pieces.find( ( piece ) => piece.name === name )!
				)
				.getSize( new Vector3() );
		expect( of( 'axle-nut' ).y ).toBeCloseTo( 4.5, 6 );
		expect( of( 'hanger' ).y ).toBeCloseTo( 150 - 2 * 1.2, 4 );
		// The bushing bulges past its radius by its share at the middle.
		expect( of( 'bushing' ).x ).toBeGreaterThan( 2 * 50 * 0.21 );
		expect( of( 'bushing' ).x ).toBeLessThan( 2 * 50 * 0.21 * 1.09 );
		// A wide baseplate's bushings are sized from its width instead, about 30 mm across.
		given.trucks!.baseplate = { length: 90000, width: 55000 };
		expect(
			framed( sized( given, given.trucks!, [ 0, 0, -63000 ] ) ).bushing
		).toBeCloseTo( 55 * 0.27, 6 );
	} );

	// D-2131: the holes through a baseplate are the scene's that lie wholly inside it, short of its edge, from its centre.
	it( 'takes the holes that lie inside the baseplate, short of its edge, from its centre', () => {
		const given = scene();
		given.trucks!.holes = [
			[ 20000, 20000 ], // inside: 20 along, 15 across from the centre
			[ 31000, 5000 ], // 4 mm short of the end: too near it
			[ 0, 29000 ], // 3.5 mm short of the side: too near it
			[ 0, 45000 ], // past the side
			[ 60000, 5000 ], // past the end
		];
		const size = sized( given, given.trucks!, [ 0, 5000, -63000 ] );
		expect(
			size.holes.map( ( point ) =>
				point.map( ( one ) => Math.round( one * 1000 ) / 1000 )
			)
		).toEqual( [ [ 20, 15 ] ] );
	} );

	// The 1.9.0 audit's TEST-4 (D-2262): a hole exactly at the edge's room is kept, along the board and across it.
	it( 'keeps a hole exactly at the edge’s room, at the end and at the side', () => {
		const given = scene();
		given.trucks!.holes = [
			[ 29800, 5000 ], // 29.8 along: the 70 mm baseplate's half less 5.2
			[ 0, 27300 ], // 22.3 across: the 55 mm baseplate's half less 5.2
			[ 29801, 5000 ], // a micrometre past it
		];
		const size = sized( given, given.trucks!, [ 0, 5000, -63000 ] );
		expect( size.holes ).toEqual( [
			[ 29.8, 0 ],
			[ 0, 22.3 ],
		] );
	} );

	it( 'rounds the baseplate’s corners to a quarter of its shorter half, and cuts each hole through it', () => {
		const given = scene();
		const corner = ( length: number, across: number ) => {
			given.trucks!.baseplate = {
				length: length * 1000,
				width: across * 1000,
			};
			const made = plate(
				sized( given, given.trucks!, [ 0, 0, -63000 ] )
			);
			const at = made.getAttribute( 'position' );
			let most = -Infinity;
			for ( let one = 0; one < at.count; one++ ) {
				if ( Math.abs( at.getZ( one ) - 3 ) < 1e-4 ) {
					most = Math.max( most, at.getX( one ) + at.getY( one ) );
				}
			}
			return most;
		};
		// The cap is the outline itself, 1.5 mm in for the rounded edge: a quadratic corner's middle is a quarter of its
		// rounding in from each side.
		expect( corner( 16, 20 ) ).toBeCloseTo( 6.5 + 8.5 - 3.25 / 2, 4 );
		expect( corner( 20, 16 ) ).toBeCloseTo( 8.5 + 6.5 - 3.25 / 2, 4 );
		expect( corner( 70, 55 ) ).toBeCloseTo( 33.5 + 26 - 6 / 2, 4 );
		// The fixture's holes, 3.2 mm plus the edge's 1.5 mm round each centre on the cap.
		const size = sized(
			scene(),
			scene().trucks!,
			scene().trucks!.centres[ 0 ]!
		);
		const made = plate( size );
		const at = made.getAttribute( 'position' );
		const [ hx, hy ] = size.holes[ 0 ]!;
		let nearest = Infinity;
		for ( let one = 0; one < at.count; one++ ) {
			if ( Math.abs( at.getZ( one ) - 3 ) < 1e-4 ) {
				nearest = Math.min(
					nearest,
					Math.hypot( at.getX( one ) - hx, at.getY( one ) - hy )
				);
			}
		}
		expect( nearest ).toBeCloseTo( TRUCK.hole + 1.5, 4 );
		expect(
			new Box3()
				.setFromBufferAttribute( at as never )
				.getSize( new Vector3() ).z
		).toBeCloseTo( TRUCK.plate, 4 );
	} );

	it( 'opens each cup washer toward its bushing, and draws the nuts with flat faces', () => {
		const size = sized(
			scene(),
			scene().trucks!,
			scene().trucks!.centres[ 0 ]!
		);
		const pieces = truckMeshes( size, looks );
		// The points on the kingpin's line are the washer's floor: above its middle for the top one, which opens down.
		const floor = ( one: Mesh ) => {
			one.updateMatrixWorld( true );
			const at = one.geometry.getAttribute( 'position' );
			const middle = new Box3()
				.setFromObject( one )
				.getCenter( new Vector3() ).z;
			const heights: number[] = [];
			for ( let point = 0; point < at.count; point++ ) {
				const where = new Vector3()
					.fromBufferAttribute( at, point )
					.applyMatrix4( one.matrixWorld );
				if (
					Math.hypot(
						where.x - one.position.x,
						where.y - one.position.y
					) < 1e-6
				) {
					heights.push( where.z - middle );
				}
			}
			return heights;
		};
		const [ top, bottom ] = pieces.filter(
			( one ) => 'washer' === one.name
		);
		// Each washer has a floor to read, or every() holds on nothing (ALL-L5-3).
		expect( floor( top! ).length ).toBeGreaterThan( 0 );
		expect( floor( bottom! ).length ).toBeGreaterThan( 0 );
		expect( floor( top! ).every( ( z ) => z > 0 ) ).toBe( true );
		expect( floor( bottom! ).every( ( z ) => z < 0 ) ).toBe( true );
		for ( const name of [ 'nut', 'axle-nut' ] ) {
			expect(
				pieces.find( ( one ) => name === one.name )!.geometry.getIndex()
			).toBeNull();
		}
	} );

	// D-2136: as on a real truck, the wheel sits between two speed washers, and the nylock nut stands outside it.
	it( 'stands a speed washer, the nylock nut and its collar past each end of the axle’s width, outside the wheel', () => {
		const size = sized(
			scene(),
			scene().trucks!,
			scene().trucks!.centres[ 0 ]!
		);
		const frame = framed( size );
		const half = size.width / 2;
		const out = ( name: string ) =>
			boxes( truckMeshes( size, looks ) )
				.filter( ( [ one ] ) => name === one )
				.map( ( [ , box ] ) => [ box.min.y, box.max.y ] );
		// From -y: the -y wheel's outer washer, its hanger washer, then the +y side's hanger washer and outer washer.
		const [ outside, , against ] = out( 'axle-washer' ).sort(
			( a, b ) => a[ 0 ]! - b[ 0 ]!
		);
		expect( out( 'axle-washer' ) ).toHaveLength( 4 );
		// Outside the wheel's outer face at the width's end, and against the hanger's end.
		expect( outside![ 0 ] ).toBeCloseTo( -half - HARDWARE.washerThick, 4 );
		expect( against![ 0 ] ).toBeCloseTo( frame.reach / 2, 4 );
		const [ nut ] = out( 'axle-nut' ).filter( ( [ low ] ) => low! > 0 );
		const [ collar ] = out( 'axle-collar' ).filter(
			( [ low ] ) => low! > 0
		);
		expect( nut![ 0 ] ).toBeCloseTo( half + HARDWARE.washerThick, 4 );
		expect( nut![ 1 ] ).toBeCloseTo(
			half + HARDWARE.washerThick + frame.nut,
			4
		);
		expect( collar![ 1 ] ).toBeCloseTo(
			half + HARDWARE.washerThick + frame.nut + frame.collar,
			4
		);
		// The axle's end shows a millimetre past the collar.
		expect( out( 'axle' )[ 0 ]![ 1 ] ).toBeCloseTo( collar![ 1 ]! + 1, 4 );
	} );

	it( 'draws the top bushing as a barrel and the bottom one as a cone narrowing to its nut', () => {
		const size = sized(
			scene(),
			scene().trucks!,
			scene().trucks!.centres[ 0 ]!
		);
		const frame = framed( size );
		const [ top, bottom ] = truckMeshes( size, looks )
			.filter( ( one ) => 'bushing' === one.name )
			.map(
				( one ) => ( one.geometry as LatheGeometry ).parameters.points
			);
		const widest = ( points: { x: number }[] ) =>
			Math.max( ...points.map( ( point ) => point.x ) );
		expect( widest( top! ) ).toBeCloseTo( frame.bushing * 1.08, 4 );
		expect( widest( bottom! ) ).toBeCloseTo( frame.bushing, 4 );
		// The cone's foot, at its lowest point off the axis, is four fifths of its top.
		expect( bottom![ 1 ]!.x ).toBeLessThan( bottom!.at( -2 )!.x );
	} );

	// Soft urethane: a bushing's edges round over 30 % of its height, to 4 mm at most on a tall truck.
	it( 'rounds each bushing’s edges to 30 % of its height, 4 mm at most', () => {
		const given = scene();
		const rounds = ( axle: number ) => {
			const size = sized( given, given.trucks!, [ 207963, 0, axle ] );
			const frame = framed( size );
			const drop = size.under - TRUCK.plate - size.axle;
			return truckMeshes( size, looks )
				.filter( ( one ) => 'bushing' === one.name )
				.map( ( one, at ) => {
					const points = ( one.geometry as LatheGeometry ).parameters
						.points;
					const span = at ? STACK.bushingBottom : STACK.bushingTop;
					const tall = ( span[ 1 ] - span[ 0 ] ) * drop;
					// The foot's round starts at the foot's radius less the round: the barrel's at the bushing's, the
					// cone's at four fifths of it.
					const foot = at ? frame.bushing * 0.8 : frame.bushing;
					return [ foot - points[ 1 ]!.x, tall ] as const;
				} );
		};
		// Both bushings, the top's and the bottom's (ALL-L5-3).
		expect( rounds( -50000 ) ).toHaveLength( 2 );
		expect( rounds( -110000 ) ).toHaveLength( 2 );
		// A 33 mm drop: both bushings under 13.4 mm tall, so 30 % of each.
		for ( const [ round, tall ] of rounds( -50000 ) ) {
			expect( tall ).toBeLessThan( 13.4 );
			expect( round ).toBeCloseTo( tall * 0.3, 4 );
		}
		for ( const [ round ] of rounds( -110000 ) ) {
			expect( round ).toBeCloseTo( 4, 4 );
		}
	} );

	it( 'thins the pivot’s pin on a short truck, so its tip stays in its cup', () => {
		const given = scene();
		const pinOf = ( axle: number ) => {
			const size = sized( given, given.trucks!, [ 207963, 0, axle ] );
			const made = truckMeshes( size, looks ).find(
				( one ) => 'pivot' === one.name
			)!;
			return ( made.geometry as LatheGeometry ).parameters.points;
		};
		// A 13 mm drop: the pin runs 44 % of it up, 0.4 of that at its foot and 0.22 at its tip.
		const short = pinOf( -30000 );
		expect( short[ 1 ]!.x ).toBeCloseTo( 13 * 0.44 * 0.4, 6 );
		expect( short[ 2 ]!.x ).toBeCloseTo( 13 * 0.44 * 0.22, 6 );
		// A street truck's 46 mm drop: 7 mm at the foot and 4.5 at the tip at most.
		const street = pinOf( -63000 );
		expect( street[ 1 ]!.x ).toBe( 7 );
		expect( street[ 2 ]!.x ).toBeCloseTo(
			Math.min( 4.5, 46 * 0.44 * 0.22 ),
			6
		);
		const tall = pinOf( -90000 );
		expect( tall[ 2 ]!.x ).toBe( 4.5 );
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
