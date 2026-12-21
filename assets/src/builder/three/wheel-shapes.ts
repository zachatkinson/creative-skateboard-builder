/**
 * A wheel's and its bearings' lathe profiles, from the scene's sizes alone (M14, #139; apart from the deck's shapes
 * since the 1.13.0 audit's F1-1, D-3930): plain arithmetic, in millimetres, with no three.js in it, as shapes.ts is.
 *
 * - **A wheel:** a lathe profile, the face to the contact band and back, with the 608 bearing's seat and the axle's
 *   hole, split in two where its face takes a photo.
 * - **A bearing:** its races and its shield in the wheel's outer seat.
 */
import type { Wheels } from './scene';
import { mm } from './shapes';

/** A 608 bearing, which every skateboard wheel takes: 22 mm across and 7 mm deep. */
export const BEARING = { radius: 11, depth: 7 } as const;

/** The 8 mm axle's hole through the wheel. */
export const AXLE_RADIUS = 4;

/**
 * A street wheel's turning: its lip a third of the way from the seat to the tread, its face dished in by up to a millimetre
 * at the seat, and the steps round its shoulder.
 */
export const WHEEL = { lip: 0.35, dish: 1, shoulder: 12 } as const;

/**
 * A wheel's profile for a lathe, as radius and width pairs in millimetres, from one face round to the other: the
 * bearing's seat and the axle's hole inside, the face dished from its lip in to the seat, a round shoulder out to
 * the flat contact band, and the same back, as a street wheel is turned (D-2121). The width and the band are the
 * wheel's own; where the scene has no band, half the width is.
 *
 * @param wheels The scene's wheels.
 */
export function profile( wheels: Wheels ): [ number, number ][] {
	const radius = mm( wheels.diameter ) / 2;
	const contact = mm( wheels.contact );
	const { half, seat, depth, hole, dish } = seated( wheels );
	const band = Math.min( contact > 0 ? contact : half, 2 * half ) / 2;
	// The lip where the face meets the shoulder: a third of the way out from the seat, so the shoulder's round is broad.
	const lip = seat + ( radius - seat ) * WHEEL.lip;
	const shoulder: [ number, number ][] = [];
	for ( let at = 0; at <= WHEEL.shoulder; at++ ) {
		const angle = ( Math.PI / 2 ) * ( at / WHEEL.shoulder );
		shoulder.push( [
			lip + ( radius - lip ) * Math.sin( angle ),
			-half + ( half - band ) * ( 1 - Math.cos( angle ) ),
		] );
	}
	const one: [ number, number ][] = [
		[ hole, -half + depth ],
		[ seat, -half + depth ],
		[ seat, -half + dish ],
		...shoulder,
	];
	const other = one
		.slice()
		.reverse()
		.map( ( [ r, y ] ): [ number, number ] => [ r, -y ] );
	return [ ...one, ...other, one[ 0 ]! ];
}

/**
 * A wheel's bearing seats, in millimetres: half its width, the seat's radius and depth in from each face, the axle's
 * hole through it, and how far the face is dished in at the seat's edge. The profile is cut to these, and a bearing
 * fills them.
 *
 * @param wheels The wheels.
 */
export function seated( wheels: Wheels ): {
	half: number;
	seat: number;
	depth: number;
	hole: number;
	dish: number;
} {
	const radius = mm( wheels.diameter ) / 2;
	const half = mm( wheels.width ) / 2;
	const seat = Math.min( BEARING.radius, radius * 0.6 );
	const depth = Math.min( BEARING.depth, half * 0.8 );
	return {
		half,
		seat,
		depth,
		hole: Math.min( AXLE_RADIUS, seat * 0.5 ),
		dish: Math.min( WHEEL.dish, depth / 4 ),
	};
}

/**
 * A bearing's front in a wheel's outer seat, set up to 1.5 mm into it so the seat's wall shows round it (D-2136), and
 * the radii of its races and its shield: the inner race round the axle's hole, the outer race just inside the seat,
 * and the shield between, set in behind the races.
 *
 * @param wheels The wheels.
 */
function races( wheels: Wheels ): {
	front: number;
	back: number;
	outer: number;
	hole: number;
	inner: number;
	rim: number;
	shield: number;
} {
	const { half, seat, depth, hole, dish } = seated( wheels );
	const outer = seat * 0.96;
	const wide = outer - hole;
	const front = -half + dish + Math.min( 1.5, depth / 4 );
	return {
		front,
		back: -half + depth,
		outer,
		hole,
		inner: hole + wide * 0.3,
		rim: outer - wide * 0.18,
		shield: front + Math.min( 0.6, ( depth - dish ) / 4 ),
	};
}

/**
 * A bearing's shield in a wheel's outer seat, as a lathe's profile about the axle: a thin ring between the races, set
 * in behind their faces, in the bearings' colour (L1-8, D-1860, D-2121). Wound counter-clockwise, so its faces look
 * out of the ring.
 *
 * @param wheels The wheels.
 */
export function bearingRing( wheels: Wheels ): [ number, number ][] {
	const { front, shield, inner, rim } = races( wheels );
	const shown = ( front + shield ) / 2;
	return [
		[ rim, shown ],
		[ rim, shield ],
		[ inner, shield ],
		[ inner, shown ],
		[ rim, shown ],
	];
}

/**
 * A bearing's races in a wheel's outer seat, as a lathe's profile: the outer ring from just inside the seat to the
 * axle's hole and the bearing's back, its face cut away between the races, where the shield sits (D-2121).
 *
 * @param wheels The wheels.
 */
export function bearingRaces( wheels: Wheels ): [ number, number ][] {
	const { front, back, outer, hole, inner, rim, shield } = races( wheels );
	return [
		[ outer, front ],
		[ outer, back ],
		[ hole, back ],
		[ hole, front ],
		[ inner, front ],
		[ inner, shield ],
		[ rim, shield ],
		[ rim, front ],
		[ outer, front ],
	];
}

/**
 * The profile split for the wheels' faces (M15): its outer half, the face and its shoulder out to the contact band,
 * mapped from the wheel's photo; and the rest, from where the outer half ends, round the band and the inner face, in
 * the tread's colour. The two share the point where they meet, so the lathes join.
 *
 * @param points The profile, as profile() gives it.
 */
export function halves( points: [ number, number ][] ): {
	outer: [ number, number ][];
	rest: [ number, number ][];
} {
	const at = points.findIndex( ( [ , y ] ) => y >= 0 );
	const end = at < 1 ? points.length : at;
	return { outer: points.slice( 0, end ), rest: points.slice( end - 1 ) };
}

/**
 * Where a point on a wheel's outer half falls on its photo, seen along the axle: the photo's face box, in
 * ten-thousandths of its sides from its top left, spans the wheel's diameter. A texture's v runs up from its foot, and
 * the photo's top is up, so z up is the box's top. A box's width and height are each in its own side's
 * ten-thousandths, so a pack's face split from a row of four is a quarter of the photo wide and all of it high
 * (D-1954, D-1860).
 *
 * @param x      Across the face, in millimetres from the axle.
 * @param z      Up the face, in millimetres from the axle.
 * @param radius The wheel's radius in millimetres.
 * @param box    The face's box in its photo.
 * @param box.x  Its left.
 * @param box.y  Its top.
 * @param box.w  Its width.
 * @param box.h  Its height.
 */
export function photoUv(
	x: number,
	z: number,
	radius: number,
	box: { x: number; y: number; w: number; h: number }
): [ number, number ] {
	return [
		( box.x + box.w * ( 0.5 + x / ( 2 * radius ) ) ) / 10000,
		1 - ( box.y + box.h * ( 0.5 - z / ( 2 * radius ) ) ) / 10000,
	];
}
