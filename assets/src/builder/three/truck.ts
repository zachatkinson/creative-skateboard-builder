/**
 * The detailed truck (M18, L1-5): each truck built in code from the scene's sizes, our own procedural model with no
 * asset loaded (D-1854). From the deck down: the baseplate, the kingpin through two bushings with a washer each and
 * its nut, the hanger's triangle with its pivot and the seat the bushings hold, and the axle out to its width, a
 * washer and a nut at each end. Every piece stays inside the sizes the scene gives: across the axle's width, between
 * the deck's underside and the axle's underside, and along the baseplate's length.
 */
import {
	BoxGeometry,
	CylinderGeometry,
	ExtrudeGeometry,
	type Material,
	Matrix4,
	Mesh,
	Shape,
	Vector3,
} from 'three';
import { mm, spot } from './shapes';
import type { Scene, Trucks } from './scene';

/** A baseplate's thickness, and the hanger's and the axle's radii, in millimetres: the shapes' own, not measured. */
export const TRUCK = { plate: 6, hanger: 9, axle: 4 } as const;

/**
 * Where each piece of the kingpin's stack sits, as fractions of the drop from the baseplate's underside to the
 * axle's centre, top and bottom: so a short truck and a tall one keep the same order, all above the axle.
 */
export const STACK = {
	washerTop: [ 0, 0.05 ],
	bushingTop: [ 0.05, 0.3 ],
	seat: [ 0.3, 0.48 ],
	bushingBottom: [ 0.48, 0.7 ],
	washerBottom: [ 0.7, 0.75 ],
	nut: [ 0.75, 0.86 ],
	kingpin: [ 0, 0.9 ],
	pivot: [ 0.04, 0.4 ],
} as const;

/** The materials a truck is drawn in: its metal, the baseplate's, the bushings' urethane and the steel of its nuts. */
export interface TruckLooks {
	hanger: Material;
	baseplate: Material;
	bushings: Material;
	steel: Material;
}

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
	return {
		x,
		y,
		axle,
		under: -( mm( scene.deck.thickness ) + mm( scene.risers?.thickness ) ),
		width: mm( truck.axle ),
		hanger: Math.min( mm( truck.hanger ), mm( truck.axle ) ),
		length: mm( truck.baseplate.length ),
		across: mm( truck.baseplate.width ),
		inward: x > 0 ? -1 : 1,
	};
}

/**
 * A cylinder standing on the scene's z, from one height down to another.
 *
 * @param radius The radius.
 * @param top    Its top.
 * @param bottom Its bottom.
 * @param sides  How many sides: six for a nut.
 */
function upright(
	radius: number,
	top: number,
	bottom: number,
	sides = 20
): { geometry: CylinderGeometry; z: number } {
	return {
		geometry: new CylinderGeometry(
			radius,
			radius,
			Math.max( top - bottom, 0.01 ),
			sides
		),
		z: ( top + bottom ) / 2,
	};
}

/**
 * The hanger's triangle as seen from the front, its base along the axle and its apex at the pivot, thick along the
 * board: a shape in y and z, extruded along x.
 *
 * @param half  Half the hanger's width.
 * @param low   The base's height, the axle's centre.
 * @param high  The apex's height.
 * @param thick Its thickness along the board.
 */
function triangle(
	half: number,
	low: number,
	high: number,
	thick: number
): ExtrudeGeometry {
	const shape = new Shape();
	// Counter-clockwise in y and z, so the extrusion's faces point out.
	shape.moveTo( -half, low - TRUCK.hanger );
	shape.lineTo( half, low - TRUCK.hanger );
	shape.lineTo( half, low + TRUCK.hanger );
	shape.lineTo( TRUCK.hanger * 1.2, high );
	shape.lineTo( -TRUCK.hanger * 1.2, high );
	// The last point joins the first: an extruded shape's outline is closed by its own.
	shape.lineTo( -half, low + TRUCK.hanger );
	const made = new ExtrudeGeometry( shape, {
		depth: thick,
		bevelEnabled: false,
	} );
	// Extruded along its z: the shape's x becomes the scene's y, its y the scene's z and its depth x, centred on the
	// axle. A cyclic swap of the axes keeps each face's winding, so the faces still point out.
	made.applyMatrix4(
		new Matrix4()
			.makeBasis(
				new Vector3( 0, 1, 0 ),
				new Vector3( 0, 0, 1 ),
				new Vector3( 1, 0, 0 )
			)
			.setPosition( -thick / 2, 0, 0 )
	);
	return made;
}

/** A truck's places worked out once from its sizes, for its pieces to share. */
interface Frame {
	/** A span of the drop from the baseplate's underside to the axle's centre, as heights: top, bottom. */
	at: ( span: readonly [ number, number ] ) => readonly [ number, number ];
	/** Where the kingpin and the pivot stand along the board. */
	kingpin: number;
	pivot: number;
	/** The top bushing's radius. */
	bushing: number;
	/** The hanger's width, short of the axle's nuts and washers, and the nuts' thickness. */
	reach: number;
	nut: number;
}

/**
 * A truck's frame: the drop shared out, the kingpin toward the board's middle and the pivot toward its end, both on
 * the baseplate, and the hanger short of the axle's nuts and washers however wide the scene says it is.
 *
 * @param size The truck's sizes.
 */
function framed( size: TruckSizes ): Frame {
	const { x, axle, under, width, hanger, length, across, inward } = size;
	const base = under - TRUCK.plate;
	const drop = Math.max( base - axle, 0 );
	const nut = Math.min( 5, width * 0.03 );
	return {
		at: ( [ top, bottom ] ) => [ base - top * drop, base - bottom * drop ],
		kingpin: x + inward * length * 0.22,
		pivot: x - inward * length * 0.22,
		bushing: Math.min( across * 0.2, length * 0.18 ),
		reach: Math.max( Math.min( hanger, width - 4 * nut - 2 ), 0 ),
		nut,
	};
}

/**
 * A piece standing on the scene's z, at a place along the board.
 *
 * @param name           The piece's name.
 * @param shape          Its upright cylinder.
 * @param shape.geometry Its geometry.
 * @param shape.z        Its middle's height.
 * @param material       Its material.
 * @param along          Where it stands along the board.
 * @param y              Where across.
 */
function standing(
	name: string,
	shape: { geometry: CylinderGeometry; z: number },
	material: Material,
	along: number,
	y: number
): Mesh {
	const mesh = new Mesh( shape.geometry, material );
	// A cylinder stands on its y; the truck's stack stands on the scene's z.
	mesh.rotation.x = Math.PI / 2;
	mesh.position.set( along, y, shape.z );
	mesh.name = name;
	return mesh;
}

/**
 * The baseplate, and the kingpin's stack under it: the kingpin, a washer, the top bushing, the hanger's seat, the
 * bottom bushing, a washer and the nut, with the pivot toward the board's end.
 *
 * @param size  The truck's sizes.
 * @param looks Its materials.
 * @param frame Its frame.
 */
function stack( size: TruckSizes, looks: TruckLooks, frame: Frame ): Mesh[] {
	const { at, kingpin, bushing } = frame;
	const plate = new Mesh(
		new BoxGeometry( size.length, size.across, TRUCK.plate ),
		looks.baseplate
	);
	plate.position.set( size.x, size.y, size.under - TRUCK.plate / 2 );
	plate.name = 'baseplate';
	const pieces: [ string, number, readonly [ number, number ], Material ][] =
		[
			[ 'kingpin', TRUCK.axle * 0.9, STACK.kingpin, looks.steel ],
			[ 'washer', bushing * 1.15, STACK.washerTop, looks.steel ],
			[ 'bushing', bushing, STACK.bushingTop, looks.bushings ],
			[ 'seat', bushing * 1.1, STACK.seat, looks.hanger ],
			[ 'bushing', bushing * 0.9, STACK.bushingBottom, looks.bushings ],
			[ 'washer', bushing * 1.05, STACK.washerBottom, looks.steel ],
		];
	return [
		plate,
		...pieces.map( ( [ name, radius, span, material ] ) =>
			standing(
				name,
				upright( radius, ...at( span ) ),
				material,
				kingpin,
				size.y
			)
		),
		standing(
			'nut',
			upright( TRUCK.axle * 1.8, ...at( STACK.nut ), 6 ),
			looks.steel,
			kingpin,
			size.y
		),
		standing(
			'pivot',
			upright( TRUCK.hanger * 0.7, ...at( STACK.pivot ) ),
			looks.hanger,
			frame.pivot,
			size.y
		),
	];
}

/**
 * The hanger: its triangle from the axle up to the seat, as thick as the axle's casting, and the arm along the board
 * from the seat to the pivot.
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
	const body = new Mesh(
		triangle( frame.reach / 2, axle, high, TRUCK.hanger * 2 ),
		looks.hanger
	);
	body.position.set( x, y, 0 );
	body.name = 'hanger';
	const arm = new Mesh(
		new BoxGeometry(
			Math.abs( frame.kingpin - frame.pivot ),
			TRUCK.hanger * 2,
			( high - axle ) * 0.5
		),
		looks.hanger
	);
	arm.position.set( x, y, high - ( high - axle ) * 0.25 );
	arm.name = 'arm';
	return [ body, arm ];
}

/**
 * The axle across, to its full width, with a nut at each end and a washer against the hanger: a cylinder's axis is
 * its y, as the axle's is the scene's.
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
	const { nut, reach } = frame;
	const rod = new Mesh(
		new CylinderGeometry( TRUCK.axle, TRUCK.axle, width, 12 ),
		looks.steel
	);
	rod.position.set( x, y, axle );
	rod.name = 'axle';
	const made = [ rod ];
	for ( const side of [ -1, 1 ] ) {
		const end = new Mesh(
			new CylinderGeometry( TRUCK.axle * 1.8, TRUCK.axle * 1.8, nut, 6 ),
			looks.steel
		);
		end.position.set( x, y + side * ( width / 2 - nut / 2 ), axle );
		end.name = 'axle-nut';
		const washer = new Mesh(
			new CylinderGeometry( TRUCK.axle * 2, TRUCK.axle * 2, 1, 20 ),
			looks.steel
		);
		washer.position.set( x, y + side * ( reach / 2 + 0.5 ), axle );
		washer.name = 'axle-washer';
		made.push( end, washer );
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
