/**
 * Gates the shopper's input on the 3D view's canvas ahead of the controls (C-18):
 *
 * - **Keys** (F49, D-589): the arrow keys turn and tilt the camera, + and − zoom where the kit offers zoom, and with
 *   Shift held the arrow keys move the board where it offers pan (D-1951, D-1859).
 * - **The wheel** (F51) zooms only once the canvas has focus, or with Ctrl or ⌘ held, as an embedded map does.
 * - **Fingers** (F14): one finger turns the board about its upright alone.
 *
 * Fingers, in full: Chrome hands the controls a swipe's first moves before it takes the page's pan, which turned the
 * camera as the page scrolled. So under one finger the pitch is held, and a drag is the controls' only once it has gone
 * further sideways than up or down: until it has gone `SWIPE` pixels it is no one's, and one that goes up or down is
 * the page's to the end. Two fingers pinch as before.
 */
import type { OrbitControls } from 'three/addons/controls/OrbitControls.js';
import type { Moves } from './needs';
import type { Pan, Step } from './steps';

/** How far, in CSS pixels, one finger's drag goes before it is a turn of the board or the page's swipe (F14). */
export const SWIPE = 8;

/**
 * Listen for fingers on the canvas, ahead of the controls.
 *
 * @param canvas   The canvas.
 * @param controls The camera's controls.
 * @param view     The canvas's window.
 * @return What takes the listeners off again.
 */
export function fingers(
	canvas: HTMLCanvasElement,
	controls: OrbitControls,
	view: Window
): () => void {
	const on = new Map< number, { x: number; y: number } >();
	// Whether one finger's drag turns the board: not known until it has gone `SWIPE` pixels.
	let turning: boolean | undefined;
	const pitch = (): void => {
		const one = 1 === on.size;
		controls.minPolarAngle = one ? controls.getPolarAngle() : 0;
		controls.maxPolarAngle = one ? controls.getPolarAngle() : Math.PI;
		turning = undefined;
	};
	const down = ( event: PointerEvent ): void => {
		if ( 'touch' === event.pointerType ) {
			on.set( event.pointerId, {
				x: event.clientX,
				y: event.clientY,
			} );
			pitch();
		}
	};
	const up = ( event: PointerEvent ): void => {
		if ( on.delete( event.pointerId ) ) {
			pitch();
		}
	};
	// Ahead of the controls, which listen on the canvas itself: a move held here never reaches them.
	const sideways = ( event: PointerEvent ): void => {
		const from = on.get( event.pointerId );
		if ( ! from || 1 !== on.size ) {
			return;
		}
		const across = Math.abs( event.clientX - from.x );
		const along = Math.abs( event.clientY - from.y );
		if ( undefined === turning && Math.max( across, along ) >= SWIPE ) {
			turning = across > along;
		}
		if ( ! turning ) {
			event.stopPropagation();
		}
	};
	canvas.addEventListener( 'pointerdown', down );
	for ( const ended of [ 'pointerup', 'pointercancel' ] as const ) {
		canvas.addEventListener( ended, up );
	}
	view.addEventListener( 'pointermove', sideways, { capture: true } );
	return () => {
		canvas.removeEventListener( 'pointerdown', down );
		view.removeEventListener( 'pointermove', sideways, {
			capture: true,
		} );
		for ( const ended of [ 'pointerup', 'pointercancel' ] as const ) {
			canvas.removeEventListener( ended, up );
		}
	};
}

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

/** The move each arrow key makes with Shift held, where the kit offers pan (D-1859). */
const PANNED: Record< string, Pan > = {
	ArrowLeft: 'pan-left',
	ArrowRight: 'pan-right',
	ArrowUp: 'pan-up',
	ArrowDown: 'pan-down',
};

/** The zoom's steps, which no key makes where the kit turns zoom off. */
const ZOOMS: readonly Step[] = [ 'in', 'out' ];

/**
 * The step a key makes: with Shift held an arrow moves the board where the kit offers pan, and + and − zoom only where
 * it offers zoom (D-1951, D-1859).
 *
 * @param event The key's event.
 * @param moves Whether the view zooms and pans.
 */
function stepOf( event: KeyboardEvent, moves: Moves ): Step | undefined {
	const which =
		( moves.pan && event.shiftKey && PANNED[ event.key ] ) ||
		KEYED[ event.key ];
	return ! moves.zoom && which && ZOOMS.includes( which ) ? undefined : which;
}

/**
 * Listen on the canvas for the keys, and for the wheel ahead of the controls.
 *
 * @param canvas The canvas.
 * @param view   The canvas's window.
 * @param nudged What takes a step.
 * @param moves  Whether the view zooms and pans, the kit's switches (D-1951).
 * @return What takes the listeners off again.
 */
export function keyed(
	canvas: HTMLCanvasElement,
	view: Window,
	nudged: ( which: Step ) => void,
	moves: Moves
): () => void {
	const keys = ( event: KeyboardEvent ): void => {
		const which = stepOf( event, moves );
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
