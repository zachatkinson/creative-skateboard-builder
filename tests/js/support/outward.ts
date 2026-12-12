/**
 * Which way a mesh's triangles look (M14, D-505). three.js draws a triangle's front only, the side its points run
 * counter-clockwise round, and lights it by the normal on that side; a triangle wound the other way is culled from
 * outside and lit from inside. These count the triangles that look in, two ways:
 *
 * - **against a direction:** a triangle looks out where its normal and the outward direction at its centre agree;
 * - **by a ray:** a triangle of a closed mesh looks out where a ray from just in front of it crosses the mesh an even
 *   number of times, which holds for any closed shape, a wheel's bore among them. The ray walks a tree of boxes round
 *   the triangles, so it tries only the ones near its path (#305, D-2796).
 */
import { BufferGeometry, Vector3 } from 'three';

/** A triangle of a geometry: its corners, its centre and its normal, not made unit. */
export interface Triangle {
	corners: [ Vector3, Vector3, Vector3 ];
	centre: Vector3;
	normal: Vector3;
}

/** A triangle with less area than this, in square millimetres, is a point or a line and looks nowhere. */
const FLAT = 1e-9;

/**
 * A geometry's triangles, with their area, and each one's corners in its own order.
 *
 * @param made The geometry, indexed or not.
 */
export function triangles( made: BufferGeometry ): Triangle[] {
	const position = made.getAttribute( 'position' );
	const index = made.getIndex();
	const count = index ? index.count : position.count;
	const corner = ( at: number ): Vector3 =>
		new Vector3().fromBufferAttribute(
			position,
			index ? index.getX( at ) : at
		);
	const out: Triangle[] = [];
	for ( let at = 0; at + 2 < count; at += 3 ) {
		const a = corner( at );
		const b = corner( at + 1 );
		const c = corner( at + 2 );
		const normal = new Vector3()
			.subVectors( b, a )
			.cross( new Vector3().subVectors( c, a ) );
		if ( normal.length() / 2 < FLAT ) {
			continue;
		}
		const centre = new Vector3()
			.add( a )
			.add( b )
			.add( c )
			.divideScalar( 3 );
		out.push( { corners: [ a, b, c ], centre, normal } );
	}
	return out;
}

/**
 * The triangles that look in, against the outward direction at each one's centre.
 *
 * @param made    The geometry.
 * @param outward The outward direction at a point.
 */
export function inwardOf(
	made: BufferGeometry,
	outward: ( point: Vector3 ) => Vector3
): Triangle[] {
	return triangles( made ).filter(
		( one ) => one.normal.dot( outward( one.centre ) ) <= 0
	);
}

/** A triangle as plain numbers for the ray test: its first corner, a, and its two edges from it, ab and ac. */
interface Packed {
	ax: number;
	ay: number;
	az: number;
	bx: number;
	by: number;
	bz: number;
	cx: number;
	cy: number;
	cz: number;
}

/**
 * Each triangle as plain numbers. The ray test crosses every ray with every triangle, a few million times on the
 * deck, so it reads these and makes no vector: with a Vector3 made at each step it took 2.8 s alone, and over its
 * 5 s limit in a busy full run (#219).
 *
 * @param one The triangle.
 */
function packed( one: Triangle ): Packed {
	const [ a, b, c ] = one.corners;
	return {
		ax: a.x,
		ay: a.y,
		az: a.z,
		bx: b.x - a.x,
		by: b.y - a.y,
		bz: b.z - a.z,
		cx: c.x - a.x,
		cy: c.y - a.y,
		cz: c.z - a.z,
	};
}

/**
 * Whether a ray crosses a triangle, in front of its start (Möller and Trumbore's test).
 *
 * @param from  The ray's start.
 * @param along The ray's direction.
 * @param one   The triangle, from packed().
 */
function crosses( from: Vector3, along: Vector3, one: Packed ): boolean {
	const { ax, ay, az, bx, by, bz, cx, cy, cz } = one;
	// p = along × ac
	const px = along.y * cz - along.z * cy;
	const py = along.z * cx - along.x * cz;
	const pz = along.x * cy - along.y * cx;
	const det = bx * px + by * py + bz * pz;
	if ( Math.abs( det ) < 1e-12 ) {
		return false;
	}
	const tx = from.x - ax;
	const ty = from.y - ay;
	const tz = from.z - az;
	const u = ( tx * px + ty * py + tz * pz ) / det;
	if ( u < 0 || u > 1 ) {
		return false;
	}
	// q = t × ab
	const qx = ty * bz - tz * by;
	const qy = tz * bx - tx * bz;
	const qz = tx * by - ty * bx;
	const v = ( along.x * qx + along.y * qy + along.z * qz ) / det;
	if ( v < 0 || u + v > 1 ) {
		return false;
	}
	return ( cx * qx + cy * qy + cz * qz ) / det > 0;
}

/** A box round some triangles, padded a little so a ray that grazes one of them still meets it. */
interface Box {
	min: Vector3;
	max: Vector3;
}

/** A triangle in the tree: its number, its numbers for the crossing test and its box. */
interface Item {
	at: number;
	tri: Packed;
	box: Box;
}

/** A node of the tree the ray test walks: a box, and either the triangles in it or its two halves. */
interface Node extends Box {
	items: Item[];
	halves: Node[];
}

/** A leaf holds this many triangles at most. */
const LEAF = 8;

/** The pad on each box, in millimetres: far above rounding, far below any part's size. */
const PAD = 1e-6;

/**
 * A triangle's box.
 *
 * @param one The triangle, from packed().
 */
function boxOf( one: Packed ): Box {
	const a = new Vector3( one.ax, one.ay, one.az );
	const b = new Vector3( one.bx, one.by, one.bz ).add( a );
	const c = new Vector3( one.cx, one.cy, one.cz ).add( a );
	return {
		min: a.clone().min( b ).min( c ),
		max: a.clone().max( b ).max( c ),
	};
}

/**
 * The tree over some triangles: their box, halved at the median along its longest side until a leaf holds few.
 *
 * @param items The triangles.
 */
function tree( items: Item[] ): Node {
	const min = new Vector3( Infinity, Infinity, Infinity );
	const max = new Vector3( -Infinity, -Infinity, -Infinity );
	for ( const item of items ) {
		min.min( item.box.min );
		max.max( item.box.max );
	}
	min.subScalar( PAD );
	max.addScalar( PAD );
	if ( items.length <= LEAF ) {
		return { min, max, items, halves: [] };
	}
	const size = new Vector3().subVectors( max, min );
	const longest = Math.max( size.x, size.y, size.z );
	const axis = [ size.x, size.y, size.z ].indexOf( longest );
	const middle = ( item: Item ): number =>
		item.box.min.getComponent( axis ) + item.box.max.getComponent( axis );
	const sorted = [ ...items ].sort( ( a, b ) => middle( a ) - middle( b ) );
	const half = Math.floor( sorted.length / 2 );
	return {
		min,
		max,
		items: [],
		halves: [
			tree( sorted.slice( 0, half ) ),
			tree( sorted.slice( half ) ),
		],
	};
}

/**
 * Whether a ray meets a box anywhere in front of its start, edges and faces included (the slab test).
 *
 * @param from  The ray's start.
 * @param along The ray's direction.
 * @param box   The box.
 */
function meets( from: Vector3, along: Vector3, box: Box ): boolean {
	let near = -Infinity;
	let far = Infinity;
	for ( let axis = 0; axis < 3; axis++ ) {
		const start = from.getComponent( axis );
		const step = along.getComponent( axis );
		const low = box.min.getComponent( axis );
		const high = box.max.getComponent( axis );
		if ( 0 === step ) {
			if ( start < low || start > high ) {
				return false;
			}
			continue;
		}
		const one = ( low - start ) / step;
		const other = ( high - start ) / step;
		near = Math.max( near, Math.min( one, other ) );
		far = Math.min( far, Math.max( one, other ) );
	}
	return near <= far && far >= 0;
}

/**
 * How many triangles a ray crosses in front of its start, but one, walking only the boxes it meets. A triangle it
 * crosses lies in each box round it, so the count is the one every triangle tried in turn gives (#305, D-2796).
 *
 * @param root  The tree.
 * @param from  The ray's start.
 * @param along The ray's direction.
 * @param self  The triangle left out: the one the ray starts from.
 */
function crossings(
	root: Node,
	from: Vector3,
	along: Vector3,
	self: number
): number {
	let hits = 0;
	const stack = [ root ];
	for ( let node = stack.pop(); node; node = stack.pop() ) {
		if ( ! meets( from, along, node ) ) {
			continue;
		}
		stack.push( ...node.halves );
		for ( const item of node.items ) {
			if ( item.at !== self && crosses( from, along, item.tri ) ) {
				hits++;
			}
		}
	}
	return hits;
}

/**
 * The same count with every triangle tried in turn, for the self-test that holds the tree to it.
 *
 * @param tris  Every triangle, from packed().
 * @param from  The ray's start.
 * @param along The ray's direction.
 * @param self  The triangle left out.
 */
function crossingsOfEvery(
	tris: Packed[],
	from: Vector3,
	along: Vector3,
	self: number
): number {
	let hits = 0;
	tris.forEach( ( other, at ) => {
		if ( at !== self && crosses( from, along, other ) ) {
			hits++;
		}
	} );
	return hits;
}

/**
 * The triangles of a closed geometry that look in: from just in front of each, a ray out along its normal, turned a
 * little off it so it misses the grid's lines, crosses the mesh an odd number of times. Every ray crossed every
 * triangle in turn, a square of the count: 0.7 s alone for the wheels, and over Vitest's 5 s in a busy full run
 * (#305). The ray now walks a tree of boxes round the triangles and tries only those in the boxes it meets.
 *
 * @param made The geometry, or the geometries that close it between them.
 */
export function inwardByRay( ...made: BufferGeometry[] ): Triangle[] {
	return inwardBy( made, false );
}

/**
 * inwardByRay() with every triangle tried in turn, as it was before the tree: tests/js/outward-support.test.ts holds
 * the two to the same answer.
 *
 * @param made The geometry, or the geometries that close it between them.
 */
export function inwardByRayOfEvery( ...made: BufferGeometry[] ): Triangle[] {
	return inwardBy( made, true );
}

/**
 * The triangles that look in, counted by the tree or by every triangle.
 *
 * @param made  The geometries.
 * @param every Whether to try every triangle in turn.
 */
function inwardBy( made: BufferGeometry[], every: boolean ): Triangle[] {
	const all = made.flatMap( triangles );
	const tris = all.map( packed );
	const root = tree(
		tris.map( ( tri, at ) => ( { at, tri, box: boxOf( tri ) } ) )
	);
	return all.filter( ( one, self ) => {
		const along = one.normal
			.clone()
			.normalize()
			.add( new Vector3( 0.0131, 0.0173, 0.0197 ) )
			.normalize();
		const from = one.centre.clone().addScaledVector( along, 1e-4 );
		const hits = every
			? crossingsOfEvery( tris, from, along, self )
			: crossings( root, from, along, self );
		return hits % 2 === 1;
	} );
}
