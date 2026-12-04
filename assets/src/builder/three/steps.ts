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
} as const;

/** A camera step: a turn and zoom button's, or a tilt the arrow keys alone make. */
export type Step = Nudge | 'up' | 'down';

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
	};
}
