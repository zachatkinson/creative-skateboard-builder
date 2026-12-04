/**
 * The phone's layout in the store: the filters folded behind their button, the bar fitted to the theme, and the
 * control in focus kept clear of it (D-160, D-163).
 */
import { fit } from './bar';
import { reveal, size } from './clearance';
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
	/**
	 * A control took focus: kept clear of the phone bar.
	 */
	reveal,
};
