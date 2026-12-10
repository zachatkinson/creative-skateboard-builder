/**
 * Shows a view the route answered with: the store changed to it, crossed over or kept in place, said, and told to the
 * page once drawn.
 */
import { forgetSwap } from './board-swap';
import { crossOver, moments, priced, removes } from './moments';
import { photoBoxes } from './boxes';
import { cut } from './cut';
import type { Move } from './navigate';
import { keep, measureEstimate } from './held-room';
import { forgetUndo } from './press-undo';
import { root } from './root';
import { say } from './say';
import type { Config, Shown, State } from './shape';
import { steady } from './steady';
import { forgetSide, sided } from './turn';
import { tell } from './tell';

/**
 * Tell the page the builder has drawn a view (#143, D-376): `cbuild:rendered`, bubbling, with the kit and the step as
 * the build link names it, the review as `review`.
 *
 * @param builder The builder's element.
 * @param view    The view drawn.
 */
export function rendered( builder: Element | null, view: Shown ): void {
	tell(
		'cbuild:rendered',
		{
			kit: view.kit,
			step: true === view.isReview ? 'review' : view.step.slot,
		},
		builder
	);
}

/** A view the route answered with, as the navigator hands it over. */
interface Answer {
	/** The view. */
	shown: Shown;
	/** How the move that brought it treats history. */
	history: Move[ 'history' ];
	/** Help me choose's press that made the move, if one did (D-479). */
	guided: Move[ 'press' ];
	/** Whether the move was a pick's (#228, D-2213). */
	picked?: boolean;
}

/**
 * Show a view the route answered with: crossed over where it is a new step, and kept in place where it is the same.
 *
 * @param state  The store's state.
 * @param config The page's config.
 * @param answer The view, and the move that brought it.
 * @param ahead  What asks ahead for the step's Next once the view is drawn, if anything does.
 * @return How history treats the view as shown.
 */
export function show(
	state: State,
	config: Partial< Config >,
	answer: Answer,
	ahead: ( () => void ) | null
): Move[ 'history' ] {
	const { shown, history } = answer;
	// A pick that opens the change panel is a step: an entry of its own, which Back leaves for the step the pick was
	// made on, with focus on the panel's heading, as Next would have it (D-152).
	const turned =
		'replace' === history && shown.isChanges && ! state.view.isChanges
			? 'push'
			: history;
	const before = state.view;
	// A new answer ends whatever moment the last one started.
	cut();
	const moved =
		shown.step.slot !== before.step.slot ||
		shown.isChanges !== before.isChanges;
	// A new step opens on its own side: the shopper's turn was the last step's (F27, #127).
	if ( moved ) {
		forgetSide();
	}
	// The room a pick kept for its answer stays until the shopper's next press (#228, D-2213).
	keep( before, shown, moved && true === answer.picked );
	sided( shown );
	// A side shown that was not is a turn the shopper sees, where motion is allowed; the same side ends the last turn,
	// so a board shown again later is not turned.
	state.turning =
		undefined !== shown.picture &&
		undefined !== before.picture &&
		shown.picture.turned !== before.picture.turned;
	const was = photos( before, shown );
	// A deck drawn at its press, and a fold made at it, are the view's to confirm or put back from now (D-357).
	forgetSwap();
	forgetUndo();
	const change = changing(
		state,
		config,
		{ ...answer, history: turned },
		{
			before,
			was,
			ahead,
		}
	);
	// Only a new step crosses over (spec: Motion): a transition takes the screen's taps while it runs, so one for a view
	// on the same step would lose a Next tapped straight after a pick.
	if ( moved ) {
		crossOver( change, before, shown );
	} else {
		steady( change );
	}
	return turned;
}

/**
 * Where a part comes off the stage, its photos measured before the view changes, to close the gap after.
 *
 * @param before The view before.
 * @param after  The view now.
 */
function photos(
	before: Shown,
	after: Shown
): Map< Element, DOMRect > | undefined {
	return removes( before, after ) ? photoBoxes() : undefined;
}

/** What a view's change keeps from before it. */
interface Then {
	/** The view before. */
	before: Shown;
	/** Where the stage's photos were, where a part comes off. */
	was: Map< Element, DOMRect > | undefined;
	/** What asks ahead for the step's Next, if anything does. */
	ahead: ( () => void ) | null;
}

/**
 * What changes the store to a view, says it and plays its moments once it is drawn.
 *
 * @param state  The store's state.
 * @param config The page's config.
 * @param answer The view, how history treats it as shown, and the move's press.
 * @param then   The view before, its photos where a part comes off, and what asks ahead for Next.
 */
function changing(
	state: State,
	config: Partial< Config >,
	answer: Answer,
	then: Then
): () => void {
	const { shown, history, guided } = answer;
	const { before, was, ahead } = then;
	return () => {
		state.view = shown;
		state.added = false;
		state.limited = '';
		state.missing = '';
		// The editor's polite words are its own graphic's: where a view hides it, they go (D-2267).
		if ( true !== shown.graphic?.shown ) {
			state.graphicSaid = '';
		}
		say( state, shown, history, config, before, guided );
		priced( state, before, shown );
		// The Interactivity API draws the view in a microtask queued as it is set, so one queued after it finds the view
		// drawn, in the same task: what another plugin adds on the event is laid out with the answer, not a frame after
		// it, where it would move the cards (F39, D-517).
		void Promise.resolve()
			.then( () => undefined )
			.then( () => {
				rendered( root, shown );
				// The estimate as drawn, for the next press to keep without a layout of its own (D-2782).
				measureEstimate();
			} );
		window.requestAnimationFrame( () => {
			moments( state, before, shown, was );
			ahead?.();
		} );
	};
}
