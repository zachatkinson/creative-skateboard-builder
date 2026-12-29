/**
 * The phone's layout in the store: the filters folded behind their button and the bar fitted to the theme (D-163).
 * The control in focus is kept clear of the bar by clearance.ts's `reveal`, which the builder's root listens with
 * (builder-callbacks.ts), not an action no template binds (COH-C-4, D-2357).
 */
import { fit } from './bar';
import { size } from './bar-room';
import { root } from './root';
import { state } from './store-state';

/** The frame the screen's change is fitted in, while it waits for it. */
let fitting = 0;

/**
 * Forget the fit waiting for its frame: for a test, which gives each its own page (FRT-609, D-2023).
 */
export function forgetFitting(): void {
	window.cancelAnimationFrame( fitting );
	fitting = 0;
}

export const phoneActions = {
	/**
	 * Open or fold the phone's filters behind their button.
	 */
	filters(): void {
		state.folded = ! state.folded;
	},
	/**
	 * The screen changed: fit the phone bar into the theme again (D-163), and keep its size, which the resize observer
	 * does not hear where only the window's height crosses the third that makes the bar tall (D-3841). Once in the next
	 * frame, however many changes came in it: iOS Safari fires `resize` as its toolbars collapse while the shopper
	 * scrolls, and each fit reads the theme's styles and hit-tests the page (F3-6).
	 */
	fit(): void {
		window.cancelAnimationFrame( fitting );
		fitting = window.requestAnimationFrame( () => {
			if ( root ) {
				fit( root );
				size( root );
			}
		} );
	},
};
