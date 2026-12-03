/**
 * Plays what a new view changes on the page: the crossing to a new step, each part new to the board, the photos
 * closing over a part removed, the board's turn, and the total counting to its new amount (spec: Milestone 11).
 */
import { turnOver } from './turn';
import { build, outline } from './board-moments';
import { close } from './boxes';
import { count } from './count';
import { type Currency } from './money';
import { calm, cross, play } from './motion';
import type { Shown, State } from './shape';
import { board, root } from './root';

/**
 * Where a view is among the steps: the current step's place on the rail, or -1 with none.
 *
 * @param view The view.
 */
function railPlace( view: Shown ): number {
	const rail = ( view as { progress?: Array< { current?: boolean } > } )
		.progress;
	// Stryker disable next-line ArrayDeclaration: a word is no step, so a list of one finds none, as an empty one.
	return ( rail ?? [] ).findIndex( ( step ) => true === step.current );
}

/**
 * Show a new step: crossed over with a view transition, the panel sliding the way the shopper is going, or faded where
 * moments only fade (D-256); at once where the browser has none. The transition waits for the Interactivity API's
 * render, which runs on a microtask, before it takes the new picture; the stylesheet sets its timing.
 *
 * @param change What changes the view.
 * @param before The view before.
 * @param after  The view now.
 */
export function crossOver(
	change: () => void,
	before: Shown,
	after: Shown
): void {
	// A step drawn with a part already picked shows it as it is: the card settles at a pick alone.
	root?.removeAttribute( 'data-picked' );
	cross( change, railPlace( after ) >= railPlace( before ), calm( root ) );
}

/**
 * Whether a view takes a part off the stage that the last one had.
 *
 * @param before The view before.
 * @param after  The view now.
 */
export function removes( before: Shown, after: Shown ): boolean {
	const now = new Set( after.picture?.items?.map( ( item ) => item.key ) );
	return ( before.picture?.items ?? [] ).some(
		( item ) => ! now.has( item.key )
	);
}

/**
 * Play what a new view shows on the stage, once it is drawn: each part new to the board or swapped, the grip on its
 * top, the photos closing over a part removed, and the board turning to a side shown that was not.
 *
 * @param state  The store's state.
 * @param before The view before.
 * @param after  The view now.
 * @param was    Where the stage's photos were, where a part was removed.
 */
export function moments(
	state: State,
	before: Shown,
	after: Shown,
	was: Map< Element, DOMRect > | undefined
): void {
	const quiet = calm( root );
	// The side shown alone: the top has a deck and wheels of its own, keyed as the underside's are.
	const upper = true === after.picture?.turned;
	const side = upper ? 'top' : 'board';
	const from =
		before.picture?.turned === after.picture?.turned ? before : after;
	// Stryker disable next-line ArrayDeclaration: a word is no layer, so a list of one cues nothing, as an empty one.
	const then = from.picture?.[ side ]?.layers ?? [];
	const now = after.picture?.[ side ]?.layers ?? [];
	build( board( upper ), then, now, quiet );
	// The part picked, outlined on the board for the eye (#138, D-413).
	outline( board( upper ), then, now, quiet );
	if ( was ) {
		close( was, quiet );
	}
	if ( state.turning ) {
		turnOver( upper );
	}
}

/**
 * The total counts from the old amount to the new, each frame in the bar, and ends on the server's string; the
 * estimate under it fades in when it changes (spec: Milestone 11, Price changes; D-257). The status region says the
 * total once, as before: the bar's amount is hidden from screen readers.
 *
 * @param state  The store's state.
 * @param before The view before.
 * @param after  The view now, just shown.
 */
export function priced( state: State, before: Shown, after: Shown ): void {
	const quiet = calm( root );
	if ( before.money && after.money && after.bar ) {
		const bar = after.bar;
		count(
			before.money.amount,
			after.money.amount,
			bar.amount,
			after.money.currency as unknown as Currency,
			( text ) => {
				state.view.bar!.amount = text;
			},
			quiet
		);
	}
	const estimate = root?.querySelector( '.cbuild-bar__estimate' );
	const was = ( before.bar as { estimate?: string } | undefined )?.estimate;
	const now = ( after.bar as { estimate?: string } | undefined )?.estimate;
	if ( estimate && was !== now ) {
		play(
			estimate,
			'total',
			[ { opacity: 0 }, { opacity: 1 } ],
			quiet,
			0,
			'none'
		);
	}
}
