/**
 * The phone's layout in the store: the filters folded behind their button and the bar fitted to the theme (D-163).
 * The control in focus is kept clear of the bar by clearance.ts's `reveal`, which the builder's root listens with
 * (builder-callbacks.ts), not an action no template binds (COH-C-4, D-2357).
 */
import { fit } from './bar';
import { size } from './clearance';
import { root } from './root';
import { state } from './store-state';
export const phoneActions = {
	/**
	 * Open or fold the phone's filters behind their button.
	 */
	filters(): void {
		state.folded = ! state.folded;
	},
	/**
	 * The screen changed: fit the phone bar into the theme again (D-163).
	 */
	fit(): void {
		if ( root ) {
			fit( root );
			size( root );
		}
	},
};
