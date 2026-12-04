/**
 * The board's turn in the store (#46, F28): the Underside and Top buttons, and whether they show.
 */
import { solid } from './three-view';
import { state } from './store-state';
import { turnTo } from './turn';
export const turnState = {
	get turns(): boolean {
		// Where the board opens in 3D the turn shows only once the view has fallen back to the board (D-690).
		return (
			state.canTurn &&
			! state.three.open &&
			( state.three.failed || ! solid( state ) )
		);
	},
};

export const turnActions = {
	/**
	 * Show the underside: its button by the board, pressed while it is shown (F28, #128).
	 */
	under(): void {
		turnTo( state, false );
	},
	/**
	 * Show the top: its button by the board, pressed while it is shown (F28, #128).
	 */
	over(): void {
		turnTo( state, true );
	},
};
