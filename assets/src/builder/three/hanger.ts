/**
 * The hanger's casting (D-2121): a body lofted across the board through sections, round at each axle housing and a
 * rounded box at the middle, its top sweeping up from the housings to the bushings' seat. Each section is a
 * superellipse about the axle's line, so its edges are rounded and its normals smooth where the casting is, and the
 * housing's end is chamfered. Everything is built from the truck's own sizes: its reach across, the axle's centre,
 * the seat's foot and the housing's radius, and stays inside them.
 */
import { BufferGeometry, Float32BufferAttribute } from 'three';

/**
 * The hanger's shape, as shares: where the round housing begins from the middle out, how far the section squares off
 * at the middle beyond a circle's power of two, how many steps round a section and across the body, and how far in
 * the housing's chamfer starts and how much of its radius is left at its end.
 */
export const HANGER = {
	housing: 0.55,
	square: 2,
	sides: 24,
	body: 10,
	chamfer: 0.96,
	end: 0.85,
} as const;

/** The hanger's sizes, in millimetres, in the scene's axes. */
export interface HangerSizes {
	/** The axle's centre along the board and across it, and its height. */
	x: number;
	y: number;
	axle: number;
	/** Half the hanger's reach across. */
	half: number;
	/** The top of its middle: the seat's foot. */
	high: number;
	/** The axle housing's radius. */
	radius: number;
	/** Half its thickness along the board at the middle. */
	thick: number;
}

/** A section through the hanger across the board: its middle's height, its half-sizes, and its power. */
export interface Section {
	z: number;
	along: number;
	up: number;
	power: number;
}

/**
 * Smoothstep: 0 to 1, flat at both ends.
 *
 * @param t From 0 to 1.
 */
export function smooth( t: number ): number {
	const clamped = Math.min( Math.max( t, 0 ), 1 );
	return clamped * clamped * ( 3 - 2 * clamped );
}

/**
 * The section a share of the way from the middle out to an end: the housing's circle about the axle from
 * `HANGER.housing` out, and toward the middle taller, thicker and squarer, its top rising to the seat's foot with a
 * smooth start at the housing and a flat run at the middle. Its bottom stays level with the housing's.
 *
 * @param out  From 0 at the middle to 1 at an end.
 * @param size The hanger's sizes.
 */
export function section( out: number, size: HangerSizes ): Section {
	const { axle, radius, high, thick } = size;
	const toward = ( HANGER.housing - Math.abs( out ) ) / HANGER.housing;
	// A little past full height before the middle, so the seat's foot has a flat run.
	const k = smooth( toward * 1.15 );
	const bottom = axle - radius;
	const top = axle + radius + Math.max( high - axle - radius, 0 ) * k;
	return {
		z: ( top + bottom ) / 2,
		up: ( top - bottom ) / 2,
		along: radius + Math.max( thick - radius, 0 ) * k,
		power: 2 + HANGER.square * k,
	};
}

/**
 * A point round a section, as its offset along the board from the axle's line and its height.
 *
 * @param cut   The section.
 * @param angle From along the board toward up, in radians.
 */
export function rim( cut: Section, angle: number ): [ number, number ] {
	const power = 2 / cut.power;
	return [
		cut.along * signed( Math.cos( angle ), power ),
		cut.z + cut.up * signed( Math.sin( angle ), power ),
	];
}

/**
 * A number's size to a power, keeping its sign.
 *
 * @param value The number.
 * @param power The power.
 */
export function signed( value: number, power: number ): number {
	return Math.sign( value ) * Math.abs( value ) ** power;
}

/**
 * Where the sections stand across, as shares from the middle out, from one end to the other, and how much of the
 * section each keeps: the body's steps, the housing's run, and its chamfered end.
 */
export function stations(): [ number, number ][] {
	const half: [ number, number ][] = [];
	for ( let at = 1; at <= HANGER.body; at++ ) {
		half.push( [ ( HANGER.housing * at ) / HANGER.body, 1 ] );
	}
	half.push( [ HANGER.chamfer, 1 ], [ 1, HANGER.end ] );
	return [
		...half
			.slice()
			.reverse()
			.map( ( [ out, keep ] ): [ number, number ] => [ -out, keep ] ),
		[ 0, 1 ],
		...half,
	];
}

/**
 * The hanger's body as a geometry: a ring of points at each station, joined to the next, with each end closed by a
 * fan. A ring runs from along the board toward up, and the stations from -y to +y, so each quad's faces look out.
 *
 * @param size The hanger's sizes.
 */
export function hangerGeometry( size: HangerSizes ): BufferGeometry {
	const { sides } = HANGER;
	const across = stations();
	const points: number[] = [];
	for ( const [ out, keep ] of across ) {
		const cut = section( out, size );
		for ( let at = 0; at < sides; at++ ) {
			const [ along, z ] = rim( cut, ( 2 * Math.PI * at ) / sides );
			points.push(
				size.x + along * keep,
				size.y + out * size.half,
				size.axle + ( z - size.axle ) * keep
			);
		}
	}
	const triangles: number[] = [];
	for ( let row = 0; row + 1 < across.length; row++ ) {
		for ( let at = 0; at < sides; at++ ) {
			const a = row * sides + at;
			const b = a + sides;
			const c = row * sides + ( ( at + 1 ) % sides );
			triangles.push( a, b, c, b, c + sides, c );
		}
	}
	capped( points, triangles, 0, false );
	capped( points, triangles, ( across.length - 1 ) * sides, true );
	const made = new BufferGeometry();
	made.setAttribute( 'position', new Float32BufferAttribute( points, 3 ) );
	made.setIndex( triangles );
	made.computeVertexNormals();
	return made;
}

/**
 * Close an end: its ring again, with its own points so the end's normal is its own, fanned from its middle.
 *
 * @param points    The points so far, added to.
 * @param triangles The triangles so far, added to.
 * @param first     The end ring's first point.
 * @param high      Whether it is the end toward +y.
 */
function capped(
	points: number[],
	triangles: number[],
	first: number,
	high: boolean
): void {
	const { sides } = HANGER;
	const start = points.length / 3;
	const ring = points.slice( first * 3, ( first + sides ) * 3 );
	points.push( ...ring );
	// The middle: the ring's points' mean on each axis.
	const mean = ( axis: number ) =>
		ring.reduce(
			( sum, value, at ) => ( axis === at % 3 ? sum + value : sum ),
			0
		) / sides;
	points.push( mean( 0 ), mean( 1 ), mean( 2 ) );
	const centre = start + sides;
	for ( let at = 0; at < sides; at++ ) {
		const a = start + at;
		const b = start + ( ( at + 1 ) % sides );
		triangles.push( ...( high ? [ centre, b, a ] : [ centre, a, b ] ) );
	}
}
