/**
 * Where the 3D view's camera looks from at each place, how far back it stands for the deck to fit, and how it
 * moves there: eased, in a set time, by the keys' and buttons' steps.
 */
import type { Place } from '../picture';

/** How long a camera move takes where motion is allowed, in milliseconds. */
export const MOVE = 500;

/** The lens: a long one, so the board's proportions read true. */
export const FOV = 30;

/** How far the arrow keys turn the camera, and how far + and − zoom. */
export const KEYS = {
	turn: Math.PI / 12,
	tilt: Math.PI / 18,
	zoom: 1.2,
} as const;

/**
 * An ease in and out, from 0 to 1.
 *
 * @param t The time, from 0 to 1.
 */
export function ease( t: number ): number {
	// Stryker disable next-line EqualityOperator: both halves meet at 0.5, where each gives 0.5.
	return t < 0.5 ? 2 * t * t : 1 - ( -2 * t + 2 ) ** 2 / 2;
}

/**
 * Where the camera looks from at a place, as a direction from the board in three's axes (y up, the nose toward +x),
 * and the point it looks at as a share of the deck's half-length toward the nose. Every place looks from the -x and -z
 * side, so the nose is on the screen's left, where the flat board on a phone has it (its image turned a quarter to the
 * left), and the board keeps its ends as the view opens and from place to place (F43, D-583).
 *
 * @param place The place.
 * @param top   Whether the step shows the top, for the reset.
 */
export function aim(
	place: Place,
	top: boolean
): { from: [ number, number, number ]; at: number; near: number } {
	switch ( place ) {
		case 'top':
			return { from: [ 0, 1, -0.0001 ], at: 0, near: 1 };
		case 'under':
			return { from: [ 0, -1, -0.0001 ], at: 0, near: 1 };
		// Level with the deck's edge, turned 17 degrees toward the nose: both wheels on the near side, and the truck
		// and the riser between each and the deck, show (#171, D-518).
		case 'side':
			return { from: [ -0.3, 0, -1 ], at: 0, near: 1 };
		case 'graphic':
			return { from: [ -0.25, -1, -0.35 ], at: 0.45, near: 0.5 };
		case 'reset':
			return { from: [ -0.55, top ? 0.6 : -0.6, -0.75 ], at: 0, near: 1 };
	}
}

/**
 * How far away the camera must be for the whole deck to fit the canvas, in millimetres, with a margin.
 *
 * @param length The deck's length, in millimetres.
 * @param aspect The canvas's width over its height.
 */
export function distance( length: number, aspect: number ): number {
	const vertical = ( FOV * Math.PI ) / 180;
	const across = 2 * Math.atan( Math.tan( vertical / 2 ) * aspect );
	const fit = Math.min( vertical, across );
	return ( ( length / 2 ) * 1.2 ) / Math.tan( fit / 2 );
}
