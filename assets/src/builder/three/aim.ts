/**
 * Where the 3D view's camera stands for each place: the side it looks from, through its lens, far enough back for the
 * deck to fit.
 */
import type { Place } from '../picture';
import { DEGREE } from './shapes';

/** The lens: a long one, so the board's proportions read true. */
export const FOV = 30;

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
		// Beyond the tail, three-quarters to the side and a little above the deck, looking along the board as the
		// reference builder's close-up does: the tail's truck and wheels close, the nose's truck behind them on the left,
		// and the deck running away to the nose, its grip showing past the kick and its underside over the trucks
		// (D-2136).
		case 'graphic':
			return { from: [ -1, 0.1, -0.55 ], at: -0.5, near: 0.24 };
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
	const vertical = FOV * DEGREE;
	const across = 2 * Math.atan( Math.tan( vertical / 2 ) * aspect );
	const fit = Math.min( vertical, across );
	return ( ( length / 2 ) * 1.2 ) / Math.tan( fit / 2 );
}
