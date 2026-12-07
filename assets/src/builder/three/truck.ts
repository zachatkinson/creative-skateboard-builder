/**
 * The detailed truck (M18, L1-5; D-2121, D-2136): each truck built in code from the scene's sizes, our own procedural
 * model with no asset loaded (D-1854). From the deck down: the baseplate cast with rounded edges and its bolt holes,
 * the kingpin's boss and the pivot's cup under it and a rib between; the threaded kingpin through a barrel bushing and
 * a cone bushing held in cup washers, with its nylock nut (hardware.ts); the hanger's casting, lofted from round axle
 * housings up to the seat the bushings meet round, the web under the seat and the pivot's pin up into its cup; and
 * the axle across, a speed washer each side of each wheel and a nylock nut past each end of the axle's width, outside
 * the wheels. Every other piece stays inside the sizes the scene gives: across the axle's width, between the deck's
 * underside and the hanger's underside, and along the baseplate's length.
 */
import {
	type BufferGeometry,
	CapsuleGeometry,
	CylinderGeometry,
	ExtrudeGeometry,
	type Material,
	Matrix4,
	Mesh,
	Path,
	Shape,
	Vector3,
} from 'three';
import { hangerGeometry } from './hanger';
import { mm, spot } from './shapes';
import {
	HARDWARE,
	kingpinTurns,
	STACK,
	TRUCK,
	type TruckLooks,
} from './hardware';
import { barrel, boss, nut, pin, turned } from './turned';
import type { Scene, Trucks } from './scene';

export { HARDWARE, STACK, TRUCK, type TruckLooks } from './hardware';

/** A truck's sizes, in millimetres, as one truck reads them from the scene. */
export interface TruckSizes {
	/** The axle's centre. */
	x: number;
	y: number;
	axle: number;
	/** The deck's underside, or the riser's: the baseplate's top. */
	under: number;
	/** The axle's width, end to end, and the hanger's. */
	width: number;
	hanger: number;
	/** The baseplate's length along the board, and its width across it. */
	length: number;
	across: number;
	/** Which way the board's middle lies along x from this truck: -1 for the nose's, 1 for the tail's. */
	inward: -1 | 1;
	/** The bolt holes through this truck's baseplate, from its centre, along and across. */
	holes: [ number, number ][];
}

/**
 * The holes of the scene's trucks that go through one baseplate, from its centre: those that lie wholly inside it,
 * short of its rounded edge.
 *
 * @param truck  The trucks.
 * @param x      The baseplate's centre along the board.
 * @param y      Across.
 * @param length Its length.
 * @param across Its width.
 */
function through(
	truck: Trucks,
	x: number,
	y: number,
	length: number,
	across: number
): [ number, number ][] {
	const room = TRUCK.hole + 2;
	return truck.holes
		.map( ( point ): [ number, number ] => [
			mm( point[ 0 ] ) - x,
			mm( point[ 1 ] ) - y,
		] )
		.filter(
			// Stryker disable EqualityOperator: a hole exactly at the edge's room, to the micrometre, is chance.
			( [ along, side ] ) =>
				Math.abs( along ) <= length / 2 - room &&
				Math.abs( side ) <= across / 2 - room
			// Stryker restore EqualityOperator
		);
}

/**
 * One truck's sizes from the scene, at one of its centres.
 *
 * @param scene  The scene.
 * @param truck  The trucks.
 * @param centre The truck's axle centre.
 */
export function sized(
	scene: Scene,
	truck: Trucks,
	centre: Trucks[ 'centres' ][ number ]
): TruckSizes {
	const [ x, y, axle ] = spot( centre );
	const length = mm( truck.baseplate.length );
	const across = mm( truck.baseplate.width );
	return {
		x,
		y,
		axle,
		under: -( mm( scene.deck.thickness ) + mm( scene.risers?.thickness ) ),
		width: mm( truck.axle ),
		hanger: Math.min( mm( truck.hanger ), mm( truck.axle ) ),
		length,
		across,
		inward: x > 0 ? -1 : 1,
		holes: through( truck, x, y, length, across ),
	};
}

/** A truck's places worked out once from its sizes, for its pieces to share. */
export interface Frame {
	/** A span of the drop from the baseplate's underside to the axle's centre, as heights: top, bottom. */
	at: ( span: readonly [ number, number ] ) => readonly [ number, number ];
	/** Where the kingpin and the pivot stand along the board. */
	kingpin: number;
	pivot: number;
	/** The bushings' radius. */
	bushing: number;
	/** The hanger's width, short of its speed washers, the axle nuts' thickness, and their collars'. */
	reach: number;
	nut: number;
	collar: number;
}

/**
 * A truck's frame: the drop shared out, the kingpin toward the board's middle and the pivot toward its end, both on
 * the baseplate, the bushings about 30 mm across as a street truck's where the baseplate has room, and the hanger
 * short of its speed washers however wide the scene says it is. The axle's nuts stand past its ends, outside the
 * wheels, as on a real truck (D-2136).
 *
 * @param size The truck's sizes.
 */
export function framed( size: TruckSizes ): Frame {
	const { x, axle, under, width, hanger, length, across, inward } = size;
	const base = under - TRUCK.plate;
	const drop = Math.max( base - axle, 0 );
	const thick = Math.min( 5.5, width * 0.03 );
	return {
		at: ( [ top, bottom ] ) => [ base - top * drop, base - bottom * drop ],
		kingpin: x + inward * length * 0.22,
		pivot: x - inward * length * 0.22,
		bushing: Math.min( across * 0.27, length * 0.21 ),
		reach: Math.max(
			Math.min( hanger, width - 2 * HARDWARE.washerThick ),
			0
		),
		nut: thick,
		collar: thick * 0.45,
	};
}

/**
 * A piece named for what it is.
 *
 * @param name     Its name.
 * @param shape    Its geometry.
 * @param material Its material.
 * @param at       Where it stands.
 */
function piece(
	name: string,
	shape: BufferGeometry,
	material: Material,
	at: [ number, number, number ]
): Mesh {
	const mesh = new Mesh( shape, material );
	mesh.position.set( ...at );
	mesh.name = name;
	return mesh;
}

/**
 * The height between a span's top and bottom, never none.
 *
 * @param span Its top and bottom.
 */
function tall( span: readonly [ number, number ] ): number {
	return Math.max( span[ 0 ] - span[ 1 ], 0.01 );
}

/**
 * A turned piece of the kingpin's stack: its lathe from a profile as tall as its span, standing on the scene's z at
 * a place along the board, its middle at its span's.
 *
 * @param name     Its name.
 * @param material Its material.
 * @param along    Where it stands along the board.
 * @param y        Where across.
 * @param span     Its top and bottom.
 * @param shaped   Its lathe, from its height.
 */
function standing(
	name: string,
	material: Material,
	along: number,
	y: number,
	span: readonly [ number, number ],
	shaped: ( height: number ) => BufferGeometry
): Mesh {
	const mesh = piece( name, shaped( tall( span ) ), material, [
		along,
		y,
		( span[ 0 ] + span[ 1 ] ) / 2,
	] );
	// A lathe stands on its y; the truck's stack stands on the scene's z.
	mesh.rotation.x = Math.PI / 2;
	return mesh;
}

/**
 * The baseplate: a plate with rounded corners, its edges rounded all round and the truck's bolt holes through it,
 * centred on its own thickness, as a cast plate is.
 *
 * @param size The truck's sizes.
 */
export function plate( size: TruckSizes ): ExtrudeGeometry {
	const bevel = 1.5;
	const a = size.length / 2 - bevel;
	const b = size.across / 2 - bevel;
	const round = Math.min( 6, a / 2, b / 2 );
	const outline = new Shape();
	outline.moveTo( -a + round, -b );
	outline.lineTo( a - round, -b );
	outline.quadraticCurveTo( a, -b, a, -b + round );
	outline.lineTo( a, b - round );
	outline.quadraticCurveTo( a, b, a - round, b );
	outline.lineTo( -a + round, b );
	outline.quadraticCurveTo( -a, b, -a, b - round );
	outline.lineTo( -a, -b + round );
	outline.quadraticCurveTo( -a, -b, -a + round, -b );
	for ( const [ along, side ] of size.holes ) {
		outline.holes.push(
			new Path().absarc( along, side, TRUCK.hole + bevel, 0, 2 * Math.PI )
		);
	}
	const depth = TRUCK.plate - bevel - bevel;
	const made = new ExtrudeGeometry( outline, {
		depth,
		bevelEnabled: true,
		bevelThickness: bevel,
		bevelSize: bevel,
		bevelSegments: 3,
		curveSegments: 4,
	} );
	made.translate( 0, 0, -depth / 2 );
	return made;
}

/**
 * The baseplate as a casting: the plate, the kingpin's boss and the pivot's cup under it, and the rib between them;
 * then the kingpin's stack.
 *
 * @param size  The truck's sizes.
 * @param looks Its materials.
 * @param frame Its frame.
 */
function stack( size: TruckSizes, looks: TruckLooks, frame: Frame ): Mesh[] {
	const { at, kingpin, pivot, bushing } = frame;
	const { y } = size;
	const [ base ] = at( STACK.boss );
	const rib = piece(
		'rib',
		new CapsuleGeometry( 3, Math.abs( pivot - kingpin ), 3, 12 ),
		looks.baseplate,
		[ ( pivot + kingpin ) / 2, y, base - 1 ]
	);
	// A capsule stands on its y: laid along the board.
	rib.rotation.z = Math.PI / 2;
	return [
		piece( 'baseplate', plate( size ), looks.baseplate, [
			size.x,
			y,
			size.under - TRUCK.plate / 2,
		] ),
		standing(
			'boss',
			looks.baseplate,
			kingpin,
			y,
			at( STACK.boss ),
			( h ) => turned( boss( bushing * 0.85, bushing * 0.7, h, 2 ), 32 )
		),
		standing( 'cup', looks.baseplate, pivot, y, at( STACK.cup ), ( h ) =>
			turned( boss( 9, 6.5, h, 2.5 ), 24 )
		),
		rib,
		...kingpinTurns( looks, bushing ).map(
			( [ name, material, span, shaped ] ) =>
				standing( name, material, kingpin, y, at( span ), shaped )
		),
	];
}

/**
 * The web under the seat: a bevelled plate from the casting's middle out under the kingpin, up to the seat's foot
 * inside the bottom bushing, so the bushings sit on the casting rather than on a ring of their own (D-2136). Its
 * outline is in the scene's x, from the axle's line, and z; it is thick across, about the axle's line.
 *
 * @param size  The truck's sizes.
 * @param frame Its frame.
 */
export function web( size: TruckSizes, frame: Frame ): ExtrudeGeometry {
	const bevel = 1.5;
	const [ , high ] = frame.at( STACK.seat );
	const reach = frame.kingpin - size.x + size.inward * frame.bushing * 0.55;
	const outline = new Shape();
	outline.moveTo( 0, size.axle );
	outline.lineTo( reach, high - bevel );
	outline.lineTo( reach, high + bevel );
	outline.lineTo( 0, high + bevel );
	const depth = Math.max( frame.bushing * 1.1 - 2 * bevel, 0.01 );
	const made = new ExtrudeGeometry( outline, {
		depth,
		bevelEnabled: true,
		bevelThickness: bevel,
		bevelSize: bevel,
		bevelSegments: 2,
	} );
	// The outline's x along the board, its y up and its depth across, toward -y: a turn, not a mirror, so the faces
	// still look out. Centred across on the axle's line.
	made.applyMatrix4(
		new Matrix4()
			.makeBasis(
				new Vector3( 1, 0, 0 ),
				new Vector3( 0, 0, 1 ),
				new Vector3( 0, -1, 0 )
			)
			.setPosition( 0, depth / 2, 0 )
	);
	return made;
}

/**
 * The pivot's pin, from just inside the top of the casting's middle up and out into the baseplate's cup.
 *
 * @param size  The truck's sizes.
 * @param looks Its materials.
 * @param frame Its frame.
 */
function pivotPin( size: TruckSizes, looks: TruckLooks, frame: Frame ): Mesh {
	const { x, y } = size;
	const [ tip, foot ] = frame.at( STACK.pivot );
	const from = new Vector3( x + ( frame.pivot - x ) * 0.25, y, foot );
	const to = new Vector3( frame.pivot, y, tip );
	// As thick as a street truck's where the drop has room, and thinner on a short truck, so the tip stays in its cup.
	const drop = tip - foot;
	const made = piece(
		'pivot',
		turned(
			pin(
				Math.min( 7, drop * 0.4 ),
				Math.min( 4.5, drop * 0.22 ),
				from.distanceTo( to )
			),
			20
		),
		looks.hanger,
		[ from.x, from.y, from.z ]
	);
	// A lathe's axis is its y: turned to run from the foot to the tip.
	made.quaternion.setFromUnitVectors(
		new Vector3( 0, 1, 0 ),
		to.sub( from ).normalize()
	);
	return made;
}

/**
 * The hanger: its casting lofted from housing to housing, the web under the seat, and the pivot's pin.
 *
 * @param size  The truck's sizes.
 * @param looks Its materials.
 * @param frame Its frame.
 */
function hangerMeshes(
	size: TruckSizes,
	looks: TruckLooks,
	frame: Frame
): Mesh[] {
	const { x, y, axle } = size;
	const [ , high ] = frame.at( STACK.seat );
	const body = piece(
		'hanger',
		hangerGeometry( {
			x: 0,
			y: 0,
			axle,
			half: frame.reach / 2,
			high,
			radius: TRUCK.hanger,
			thick: TRUCK.hanger * 1.3,
		} ),
		looks.hanger,
		[ x, y, 0 ]
	);
	return [
		body,
		piece( 'arm', web( size, frame ), looks.hanger, [ x, y, 0 ] ),
		pivotPin( size, looks, frame ),
	];
}

/**
 * The axle across, past its width at each end by a speed washer and a nylock nut, outside the wheels, as on a real
 * truck (D-2136): a speed washer against the hanger and one outside the wheel, then the nut's hex and its collar, the
 * axle's end just showing past it. A lathe's and a cylinder's axis is its y, as the axle's is the scene's.
 *
 * @param size  The truck's sizes.
 * @param looks Its materials.
 * @param frame Its frame.
 */
function axleMeshes(
	size: TruckSizes,
	looks: TruckLooks,
	frame: Frame
): Mesh[] {
	const { x, y, axle, width } = size;
	const { nut: thick, collar } = frame;
	const step = HARDWARE.washerThick;
	const half = width / 2;
	const reach = half + step + thick + collar + 1;
	const made = [
		piece(
			'axle',
			new CylinderGeometry( TRUCK.axle, TRUCK.axle, 2 * reach, 12 ),
			looks.steel,
			[ x, y, axle ]
		),
	];
	const hex = turned( nut( HARDWARE.axleNut, thick ), 6, true );
	const ring = turned( barrel( HARDWARE.axleCollar, collar, 0.8 ), 24 );
	const washer = turned( barrel( HARDWARE.washer, step, 0.4 ), 24 );
	const along = ( name: string, shape: BufferGeometry, at: number ): Mesh =>
		piece( name, shape, looks.steel, [ x, y + at, axle ] );
	for ( const side of [ -1, 1 ] ) {
		made.push(
			along(
				'axle-washer',
				washer,
				side * ( frame.reach / 2 + step / 2 )
			),
			along( 'axle-washer', washer, side * ( half + step / 2 ) ),
			along( 'axle-nut', hex, side * ( half + step + thick / 2 ) ),
			along(
				'axle-collar',
				ring,
				side * ( half + step + thick + collar / 2 )
			)
		);
	}
	return made;
}

/**
 * One truck's meshes, each named for its piece, in the scene's axes and millimetres.
 *
 * @param size  The truck's sizes.
 * @param looks Its materials.
 */
export function truckMeshes( size: TruckSizes, looks: TruckLooks ): Mesh[] {
	const frame = framed( size );
	return [
		...stack( size, looks, frame ),
		...hangerMeshes( size, looks, frame ),
		...axleMeshes( size, looks, frame ),
	];
}
