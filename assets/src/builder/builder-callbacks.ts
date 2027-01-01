/**
 * The builder's hydration in the store (D-296): its element found and its listeners on, then marked ready, and busy
 * while an answer is awaited.
 */
import { fit } from './bar';
import { getElement } from '@wordpress/interactivity';
import { covered, reveal } from './clearance';
import { measure } from './bar-room';
import { press, release } from './held-control';
import { measureEstimate, roomGone } from './held-room';
import { settled } from './card-actions';
import { steadyPress } from './steady';
import { scrollReady } from './early-scroll';
import { rendered } from './show';
import { root, rooted } from './root';
import { state } from './store-state';
import { chartAhead, noteAddress } from './nav';

/**
 * What ends the listeners init put on the builder and its page: aborted by the next init, and by reset() for a test's
 * new page (ALL-L5-4, D-3450).
 */
let heard: AbortController | null = null;

/**
 * End the listeners init put on the builder and its page.
 */
export function forgetListeners(): void {
	heard?.abort();
	heard = null;
}

/**
 * Focus what the server marked autofocus, where nothing has focus yet. A browser gives an autofocus at a paint, and
 * skips one it can't focus: a page painted half read has the builder unseen until its markup is whole (#370,
 * D-3786), so the heading of a saved build that has changed went without focus on a busy machine.
 *
 * @param builder The builder's root.
 */
function autofocus( builder: Element ): void {
	const page = builder.ownerDocument;
	if ( page.activeElement !== page.body ) {
		return;
	}
	builder.querySelector< HTMLElement >( '[autofocus]' )?.focus();
}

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
			autofocus( builder );
		}
		rendered( builder ?? null, state.view );
	},
	init(): void {
		// The builder's pieces are regions of their own, each hydrated in its own task (D-296), so the root
		// is the builder around the one this runs in.
		rooted( getElement().ref?.closest< HTMLElement >( '.cbuild' ) ?? null );
		state.canCopy = 'function' === typeof navigator.clipboard?.writeText;
		// The button turns the board in the page; without the script the step's own side is shown.
		state.canTurn = true;
		state.live = true;
		// The address shown at the start, so a Back to it with a fragment added asks nothing (ROT-F-501, D-4133).
		noteAddress();
		// The sizing chart asked ahead, where the step offers it (#445, D-4278).
		chartAhead( state );
		// On a phone the cards come first, and the filters wait behind their button (spec: Phone).
		state.folded = true;
		forgetListeners();
		if ( root ) {
			heard = new AbortController();
			const listening = { signal: heard.signal };
			fit( root );
			measure( root, covered );
			root.addEventListener( 'focusin', reveal, listening );
			root.addEventListener( 'pointerdown', press, listening );
			// The estimate's height, for the first press to keep without a layout of its own (D-2782).
			measureEstimate();
			// The room a pick kept for its answer goes at the next press, inside the 500 ms CLS leaves out (#228, D-2213):
			// at its click, not as the pointer goes down, or the page would move under the pointer and the click land elsewhere.
			const gone = (): void => roomGone( state.view );
			root.addEventListener( 'click', gone, listening );
			root.addEventListener( 'keydown', gone, listening );
			root.addEventListener( 'mousedown', steadyPress, listening );
			// The card picked has settled: its mark goes, so the ended settle is not restyled at each press (#268, D-2472).
			root.addEventListener( 'animationend', settled, listening );
			root.addEventListener( 'animationcancel', settled, listening );
			root.ownerDocument.addEventListener(
				'pointerup',
				release,
				listening
			);
			root.ownerDocument.addEventListener(
				'pointercancel',
				release,
				listening
			);
		}
	},
};
