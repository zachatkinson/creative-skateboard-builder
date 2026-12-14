/**
 * The truck's turned pieces as lathe profiles (D-2121): radius and height pairs in millimetres, each wound counter-
 * clockwise with the radius across and the height up, so a lathe of it looks out. A piece is centred on its height:
 * the bushings' barrel and cone, the cup washers, the hex nuts with their chamfers, the rounded seat, the threaded
 * kingpin and the pivot's tapered pin. Each is made from the sizes it is given, and none comes out wider or taller than them.
 */
import { BufferGeometry, LatheGeometry, type Object3D, Vector2 } from 'three';

/** A profile: radius and height pairs. */
export type Profile = [ number, number ][];

/**
 * Points on a quarter or part of a circle in the profile's plane, from one angle to another.
 *
 * @param r     The centre's radius.
 * @param y     The centre's height.
 * @param round The circle's radius.
 * @param from  The first angle, in radians from the radius's direction toward the height's.
 * @param to    The last angle.
 * @param steps How many steps between them.
 */
export function arc(
	r: number,
	y: number,
	round: number,
	from: number,
	to: number,
	steps = 4
): Profile {
	const points: Profile = [];
	for ( let at = 0; at <= steps; at++ ) {
		const angle = from + ( ( to - from ) * at ) / steps;
		points.push( [
			r + round * Math.cos( angle ),
			y + round * Math.sin( angle ),
		] );
	}
	return points;
}

/**
 * A solid of turning, its side bulging out by a share of its radius at the middle, its edges rounded: a bushing's
 * barrel, or with no bulge a rounded disc.
 *
 * @param radius The radius at its top and bottom edges, before the rounding.
 * @param height Its height.
 * @param round  How round its edges are, kept to half its height and its radius.
 * @param bulge  How far the middle of its side stands out, as a share of the radius.
 */
export function barrel(
	radius: number,
	height: number,
	round: number,
	bulge = 0
): Profile {
	const half = height / 2;
	const corner = Math.min( round, half, radius );
	const inner = radius - corner;
	const side: Profile = [];
	// A straight side needs no points between its rounded edges.
	const along = 0 === bulge ? 1 : 6;
	for ( let at = 1; at < along; at++ ) {
		const t = at / along;
		side.push( [
			radius * ( 1 + bulge * Math.sin( Math.PI * t ) ),
			-half + corner + ( height - 2 * corner ) * t,
		] );
	}
	// A round under a millimetre is too small to see as more than a chamfer.
	const steps = corner < 1 ? 1 : 4;
	return [
		[ 0, -half ],
		...arc( inner, -half + corner, corner, -Math.PI / 2, 0, steps ),
		...side,
		...arc( inner, half - corner, corner, 0, Math.PI / 2, steps ),
		[ 0, half ],
	];
}

/**
 * A boss hanging from a plate: wide where it meets the plate at its top, narrower at its foot, whose edge is rounded.
 *
 * @param top    Its radius at the top.
 * @param foot   Its radius at the foot, before the rounding.
 * @param height Its height.
 * @param round  How round its foot's edge is, kept to its height and its foot's radius.
 */
export function boss(
	top: number,
	foot: number,
	height: number,
	round: number
): Profile {
	const half = height / 2;
	const corner = Math.min( round, height, foot );
	return [
		[ 0, -half ],
		...arc( foot - corner, -half + corner, corner, -Math.PI / 2, 0 ),
		[ top, half ],
		[ 0, half ],
	];
}

/**
 * A cup washer: a ring whose rim turns up toward the bushing it holds, open on that side. Turned over, it opens down.
 *
 * @param radius Its radius.
 * @param height Its height, the rim's.
 * @param up     Whether it opens up.
 */
export function cup( radius: number, height: number, up: boolean ): Profile {
	const half = height / 2;
	const wall = Math.min( 0.9, radius / 4 );
	const floor = -half + Math.min( 1, height * 0.45 );
	const opening: Profile = [
		[ 0, -half ],
		...arc( radius - wall, -half + wall, wall, -Math.PI / 2, 0, 2 ),
		[ radius, half ],
		[ radius - wall, half ],
		[ radius - wall, floor ],
		[ 0, floor ],
	];
	// Turned over, it is the same points upside down, wound the other way round so they still look out.
	return up
		? opening
		: opening
				.map( ( [ r, y ] ): [ number, number ] => [ r, -y ] )
				.reverse();
}

/**
 * A hex nut's profile, chamfered at both faces: turned in six steps, it is the nut.
 *
 * @param radius Its corners' radius.
 * @param height Its thickness.
 */
export function nut( radius: number, height: number ): Profile {
	const half = height / 2;
	const chamfer = Math.min( height / 4, radius * 0.15 );
	return [
		[ 0, -half ],
		[ radius - chamfer, -half ],
		[ radius, -half + chamfer ],
		[ radius, half - chamfer ],
		[ radius - chamfer, half ],
		[ 0, half ],
	];
}

/**
 * A cone's profile with both edges rounded: wider at its top than at its foot, as a cone bushing is, or the other
 * way round.
 *
 * @param top    Its radius at the top.
 * @param foot   Its radius at the foot.
 * @param height Its height.
 * @param round  Its edges' radius, kept to half its height and to each end's radius.
 */
export function cone(
	top: number,
	foot: number,
	height: number,
	round: number
): Profile {
	const half = height / 2;
	const corner = Math.min( round, half, top, foot );
	return [
		[ 0, -half ],
		...arc( foot - corner, -half + corner, corner, -Math.PI / 2, 0 ),
		...arc( top - corner, half - corner, corner, 0, Math.PI / 2 ),
		[ 0, half ],
	];
}

/**
 * A threaded rod's profile: plain from its top down to its thread, then cut in a V every pitch down to its end,
 * chamfered: the kingpin, whose thread shows below its nut.
 *
 * @param radius Its radius.
 * @param length Its length.
 * @param pitch  The thread's pitch.
 * @param thread How far up from its end the thread runs.
 */
export function threaded(
	radius: number,
	length: number,
	pitch: number,
	thread: number
): Profile {
	const half = length / 2;
	const deep = Math.min( pitch / 3, radius / 4 );
	const end = -half + deep;
	// None where the thread is shorter than its end's chamfer: the count comes out below one, and no cut is made.
	const cuts = Math.floor( ( Math.min( thread, length ) - deep ) / pitch );
	const teeth: Profile = [];
	for ( let at = 0; at < cuts; at++ ) {
		const y = end + at * pitch;
		teeth.push( [ radius - deep, y + pitch / 2 ], [ radius, y + pitch ] );
	}
	return [
		[ 0, -half ],
		[ radius - deep, -half ],
		[ radius, end ],
		...teeth,
		[ radius, half ],
		[ 0, half ],
	];
}

/**
 * A pin tapering from its foot to a round tip, its foot at the height's zero: the hanger's pivot.
 *
 * @param foot   Its radius at the foot.
 * @param tip    Its radius at the tip, kept to its foot's.
 * @param length Its length, foot to tip.
 */
export function pin( foot: number, tip: number, length: number ): Profile {
	const end = Math.min( tip, foot, length / 2 );
	// The side runs straight from the foot to where the tip's round begins, at the tip's radius; the round closes it.
	return [
		[ 0, 0 ],
		[ foot, 0 ],
		...arc( 0, length - end, end, 0, Math.PI / 2 ),
	];
}

/**
 * A profile turned about its y: the one lathe the wheels, the bearings and the turned pieces are made by (the 1.10.0
 * audit's ALL-H-2).
 *
 * @param profile The profile.
 * @param sides   How many steps round.
 */
export function lathed( profile: Profile, sides: number ): LatheGeometry {
	return new LatheGeometry(
		profile.map( ( [ r, y ] ) => new Vector2( r, y ) ),
		sides
	);
}

/**
 * Stand a piece that stands on its y, as a lathe or a cylinder does, on the scene's z, as the bolts and the truck's
 * stack stand (ALL-H-2).
 *
 * @param piece The piece.
 * @return The piece, stood.
 */
export function stood< T extends Object3D >( piece: T ): T {
	piece.rotation.x = Math.PI / 2;
	return piece;
}

/**
 * A lathe of a profile, turned about its y.
 *
 * @param profile The profile.
 * @param sides   How many steps round.
 * @param flat    Whether its faces are flat, as a nut's are, rather than smooth.
 */
export function turned(
	profile: Profile,
	sides: number,
	flat = false
): BufferGeometry {
	const made = lathed( profile, sides );
	if ( ! flat ) {
		return made;
	}
	// Each face its own corners, so its normal is its own and the nut's flats read as flats.
	const faceted = made.toNonIndexed();
	made.dispose();
	faceted.computeVertexNormals();
	return faceted;
}
