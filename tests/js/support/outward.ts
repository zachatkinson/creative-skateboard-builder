/**
 * Which way a mesh's triangles look (M14, D-505). three.js draws a triangle's front only, the side its points run
 * counter-clockwise round, and lights it by the normal on that side; a triangle wound the other way is culled from
 * outside and lit from inside. These count the triangles that look in, two ways:
 *
 * - **against a direction:** a triangle looks out where its normal and the outward direction at its centre agree;
 * - **by a ray:** a triangle of a closed mesh looks out where a ray from just in front of it crosses the mesh an even
 *   number of times, which holds for any closed shape, a wheel's bore among them.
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

/**
 * The triangles of a closed geometry that look in: from just in front of each, a ray out along its normal, turned a
 * little off it so it misses the grid's lines, crosses the mesh an odd number of times.
 *
 * @param made The geometry, or the geometries that close it between them.
 */
export function inwardByRay( ...made: BufferGeometry[] ): Triangle[] {
	const all = made.flatMap( triangles );
	const tris = all.map( packed );
	return all.filter( ( one, self ) => {
		const along = one.normal
			.clone()
			.normalize()
			.add( new Vector3( 0.0131, 0.0173, 0.0197 ) )
			.normalize();
		const from = one.centre.clone().addScaledVector( along, 1e-4 );
		let hits = 0;
		tris.forEach( ( other, at ) => {
			if ( at !== self && crosses( from, along, other ) ) {
				hits++;
			}
		} );
		return hits % 2 === 1;
	} );
}
