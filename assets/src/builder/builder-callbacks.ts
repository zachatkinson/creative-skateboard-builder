/**
 * The builder's hydration in the store (D-296): its element found and its listeners on, then marked ready, and busy
 * while an answer is awaited.
 */
import { fit } from './bar';
import { getElement } from '@wordpress/interactivity';
import { measure, reveal } from './clearance';
import { press, release } from './held-control';
import { measureEstimate, roomGone } from './held-room';
import { settled } from './card-actions';
import { steadyPress } from './steady';
import { scrollReady } from './early-scroll';
import { rendered } from './show';
import { root, rooted } from './root';
import { state } from './store-state';
export const builderCallbacks = {
	/**
	 * Say on the builder whether an answer is awaited: its root is no region, so no directive binds it (D-296).
	 */
	busy(): void {
		const busy = String( state.pending );
		getElement()
			.ref?.closest( '.cbuild' )
			?.setAttribute( 'aria-busy', busy );
	},
	/**
	 * Mark the builder ready: run by the bar, its last region, so every piece has been hydrated before it
	 * (D-296). A press before then goes as the page would send it without the script.
	 */
	ready(): void {
		const builder = getElement().ref?.closest( '.cbuild' );
		if ( builder ) {
			builder.setAttribute( 'data-ready', '' );
			scrollReady( builder );
		}
		rendered( builder ?? null, state.view );
	},
	init(): void {
		// The builder's pieces are regions of their own, each hydrated in its own task (D-296), so the root
		// is the builder around the one this runs in.
		rooted( getElement().ref?.closest< HTMLElement >( '.cbuild' ) ?? null );
		state.canCopy =
			'function' === typeof window.navigator.clipboard?.writeText;
		// The button turns the board in the page; without the script the step's own side is shown.
		state.canTurn = true;
		state.live = true;
		// On a phone the cards come first, and the filters wait behind their button (spec: Phone).
		state.folded = true;
		if ( root ) {
			fit( root );
			measure( root );
			root.addEventListener( 'focusin', reveal );
			root.addEventListener( 'pointerdown', press );
			// The room a pick kept for its answer goes at the next press, inside the 500 ms CLS leaves out (#228, D-2213):
			// at its click, not as the pointer goes down, or the page would move under the pointer and the click land elsewhere.
			// The estimate's height, for the first press to keep without a layout of its own (D-2782).
			measureEstimate();
			const gone = (): void => roomGone( state.view );
			root.addEventListener( 'click', gone );
			root.addEventListener( 'keydown', gone );
			root.addEventListener( 'mousedown', steadyPress );
			// The card picked has settled: its mark goes, so the ended settle is not restyled at each press (#268, D-2472).
			root.addEventListener( 'animationend', settled );
			root.addEventListener( 'animationcancel', settled );
			root.ownerDocument.addEventListener( 'pointerup', release );
			root.ownerDocument.addEventListener( 'pointercancel', release );
		}
	},
};
