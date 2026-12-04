/**
 * The 3D view's camera steps (F49, D-589): what a turn, a tilt or a zoom does to the controls, for the keys and the
 * turn and zoom buttons alike. Which key makes which step is `input.ts`'s.
 */
import type { OrbitControls } from 'three/addons/controls/OrbitControls.js';
import type { Nudge } from '../picture';

/** How far the arrow keys turn the camera, and how far + and − zoom. */
export const KEYS = {
	turn: Math.PI / 12,
	tilt: Math.PI / 18,
	zoom: 1.2,
	/** How far, in CSS pixels, Shift and an arrow key move the board, where the kit offers pan (D-1859). */
	pan: 40,
} as const;

/** A move of the board, Shift and an arrow key's, where the kit offers pan (D-1859). */
export type Pan = 'pan-left' | 'pan-right' | 'pan-up' | 'pan-down';

/** A camera step: a turn and zoom button's, a tilt the arrow keys alone make, or a move Shift and an arrow make. */
export type Step = Nudge | 'up' | 'down' | Pan;

/**
 * The camera's steps, the keys' and the turn and zoom buttons' alike (F49, D-589). The controls' dolly out brings the
 * camera in (examples/jsm/controls/OrbitControls.js, `_dollyOut`).
 *
 * @param controls The camera's controls.
 */
export function steps( controls: OrbitControls ): Record< Step, () => void > {
	return {
		left: () => controls.rotateLeft( KEYS.turn ),
		right: () => controls.rotateLeft( -KEYS.turn ),
		up: () => controls.rotateUp( KEYS.tilt ),
		down: () => controls.rotateUp( -KEYS.tilt ),
		in: () => controls.dollyOut( KEYS.zoom ),
		out: () => controls.dollyIn( KEYS.zoom ),
		// The board goes the way the arrow points, as a drag carries it: the controls' pixels are a drag's, right and
		// down positive (OrbitControls, `_pan`). Their own keys move the camera that way instead, the board the other.
		'pan-left': pan( controls, -KEYS.pan, 0 ),
		'pan-right': pan( controls, KEYS.pan, 0 ),
		'pan-up': pan( controls, 0, -KEYS.pan ),
		'pan-down': pan( controls, 0, KEYS.pan ),
	};
}

/**
 * A move of the board by pixels on the canvas, across and up the camera as it is now: the controls read the camera's
 * matrix, which is otherwise brought up to date only as a frame is drawn, so two keys before a frame would move it along
 * the camera as it was. The controls measure a pixel by the canvas's height, so on a canvas with none it moves nothing,
 * where the controls would move the camera to no place at all (NaN).
 *
 * @param controls The camera's controls.
 * @param x        Across, in CSS pixels.
 * @param y        Up, in CSS pixels.
 */
function pan( controls: OrbitControls, x: number, y: number ): () => void {
	return () => {
		// Stryker disable next-line OptionalChaining: the controls are made on the canvas, so their element is never null; the type allows it.
		if ( ( controls.domElement?.clientHeight ?? 0 ) > 0 ) {
			controls.object.updateMatrix();
			controls.pan( x, y );
		}
	};
}
