/**
 * The 3D view's camera steps from the keyboard and the wheel (F49, F51, D-589): the arrow keys turn and tilt it, + and
 * − zoom, and the wheel zooms only once the canvas has focus, or with Ctrl or ⌘ held, as an embedded map does.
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

/** The step each key makes. */
const KEYED: Record< string, Step > = {
	ArrowLeft: 'left',
	ArrowRight: 'right',
	ArrowUp: 'up',
	ArrowDown: 'down',
	'+': 'in',
	'=': 'in',
	'-': 'out',
	'−': 'out',
};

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

/**
 * Listen on the canvas for the keys, and for the wheel ahead of the controls.
 *
 * @param canvas The canvas.
 * @param view   The canvas's window.
 * @param nudged What takes a step.
 * @return What takes the listeners off again.
 */
export function keyed(
	canvas: HTMLCanvasElement,
	view: Window,
	nudged: ( which: Step ) => void
): () => void {
	const keys = ( event: KeyboardEvent ): void => {
		const which = KEYED[ event.key ];
		if ( ! which || event.altKey || event.ctrlKey || event.metaKey ) {
			return;
		}
		event.preventDefault();
		nudged( which );
	};
	// Otherwise the wheel is kept from the controls, which listen on the canvas after this, and the page scrolls. A
	// pinch is touch, not the wheel, and still zooms.
	const wheel = ( event: WheelEvent ): void => {
		if (
			view.document.activeElement !== canvas &&
			! event.ctrlKey &&
			! event.metaKey
		) {
			event.stopImmediatePropagation();
		}
	};
	canvas.addEventListener( 'keydown', keys );
	canvas.addEventListener( 'wheel', wheel, { capture: true } );
	return () => {
		canvas.removeEventListener( 'keydown', keys );
		canvas.removeEventListener( 'wheel', wheel, { capture: true } );
	};
}
