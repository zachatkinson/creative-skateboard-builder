/**
 * Turns the board over to the side the shopper chose (#46, F27, F28, #127), and keeps that side until the step
 * changes.
 */
import type { Shown, State } from './shape';
import { board, root } from './root';
import { calm, play } from './motion';

/**
 * Whether the shopper turned the board to its top with the button, once they have on the step shown: it then holds
 * over the step's own side until the step changes (F27, #127).
 */
let top: boolean | undefined;

/**
 * Show a view on the side the shopper chose, where it can draw it; a view whose board has no top shows its underside.
 *
 * @param view The view to be shown.
 */
export function sided( view: Shown ): void {
	if ( view.picture && undefined !== top ) {
		view.picture.turned = view.picture.turnable && top;
	}
}

/**
 * The board turns over like a card, to the side now shown (spec: Milestone 11, Show the top).
 *
 * @param toTop Whether the top is now shown.
 */
export function turnOver( toTop: boolean ): void {
	const shown = board( toTop );
	if ( shown ) {
		play(
			shown,
			'turn',
			[ { transform: 'scaleX(0.1)' }, { transform: 'none' } ],
			calm( root )
		);
	}
}

/**
 * Turn the board to a side, from the buttons by it (#46, F28): the side the shopper chose is kept until the step
 * changes (F27, #127). The side already shown, or a board with no top, is left as it is.
 *
 * @param state The store's state.
 * @param toTop Whether the top is to be shown.
 */
export function turnTo( state: State, toTop: boolean ): void {
	const picture = state.view.picture;
	if ( ! picture?.turnable || picture.turned === toTop ) {
		return;
	}
	top = toTop;
	state.turning = true;
	picture.turned = toTop;
	window.requestAnimationFrame( () => turnOver( toTop ) );
}

/**
 * A new step opens on its own side: the shopper's turn was the last step's (F27, #127).
 */
export function forgetSide(): void {
	top = undefined;
}
