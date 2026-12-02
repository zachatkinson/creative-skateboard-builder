/**
 * The builder's navigator: made once from the page's config, it asks the state route and shows each view it answers
 * with, and asks ahead for the step's Next (D-355).
 */
import { Navigator } from './navigate';
import { moments, motion, priced, removes } from './moments';
import { ready } from './board-image';
import { forgetSide, sided } from './turn';
import { steady } from './steady';
import { answered, unfolded } from './foretell';

import { type Config, type Shown, type State } from './shape';
import { NAME } from './name';
import { cut, measured } from './motion';
import { fields, send } from './forms';
import { getConfig } from '@wordpress/interactivity';
import { root } from './root';
import { say } from './say';

let navigator: Navigator | undefined;

/**
 * Tell the page the builder has drawn a view (#143, D-376): `cbuild:rendered`, bubbling, with the kit and the step as
 * the build link names it, the review as `review`.
 *
 * @param builder The builder's element.
 * @param view    The view drawn.
 */
export function rendered( builder: Element | null, view: Shown ): void {
	builder?.dispatchEvent(
		new CustomEvent( 'cbuild:rendered', {
			bubbles: true,
			detail: {
				kit: view.kit,
				step: true === view.isReview ? 'review' : view.step.slot,
			},
		} )
	);
}

/**
 * Ask ahead for the step's Next once it is lit, so the next step can be shown at the press of it (F20, #118; D-355):
 * on a real host its answer comes after the 500 ms CLS leaves out after a press, and the new step it brings would be
 * counted as layout shift. Its fields are the form's, sent by the bar's Next, as a press of it sends them. Not on a
 * view a search, a chip or Sort brought: a shopper narrowing the shelf asks often, and the route counts each request.
 *
 * @param state The store's state.
 */
function foresee( state: State ): void {
	const view = state.view;
	const next = view.bar?.next as
		| { ready?: boolean; onStep?: boolean; name?: string; value?: string }
		| undefined;
	const form = root?.querySelector< HTMLFormElement >( 'form.cbuild-step' );
	if (
		true !== next?.ready ||
		true !== next.onStep ||
		view.isChanges ||
		! form
	) {
		return;
	}
	const button = [ ...form.elements ].find(
		( control ): control is HTMLButtonElement =>
			control instanceof HTMLButtonElement &&
			control.classList.contains( 'cbuild-bar__next' ) &&
			control.name === next.name &&
			control.value === next.value
	);
	if ( button ) {
		nav( state ).prefetch( fields( form, button ) );
	}
}

/** Whether the last move narrowed the shelf: its answer asks nothing ahead. */
let narrowing: boolean | undefined;

/** Whether a pick waits for its answer: only that wait says the picture is being drawn. */
let picking = false;

/**
 * The navigator, made on first use from the page's config.
 *
 * @param state The store's state.
 */
export function nav( state: State ): Navigator {
	if ( undefined === navigator ) {
		const config = getConfig( NAME ) as Partial< Config >;
		navigator = new Navigator( {
			endpoint: String( config.endpoint ),
			page: Number( config.page ?? 0 ),
			locale: String( config.locale ?? '' ),
			late: String( config.late ?? '' ),
			fetch: ( input, init ) => window.fetch( input, init ),
			show: ( view, history, guided ) => {
				const shown = view as Shown;
				// A pick that opens the change panel is a step: an entry of its own, which Back leaves for the step
				// the pick was made on, with focus on the panel's heading, as Next would have it (D-152).
				const turned =
					'replace' === history &&
					shown.isChanges &&
					! state.view.isChanges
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
				sided( shown );
				// A side shown that was not is a turn the shopper sees, where motion is allowed; the same side ends the
				// last turn, so a board shown again later is not turned.
				state.turning =
					undefined !== shown.picture &&
					undefined !== before.picture &&
					shown.picture.turned !== before.picture.turned;
				// Where a part comes off the stage, its photos are measured before, to close the gap after.
				const was =
					root && removes( before, shown )
						? measured( [
								...root.querySelectorAll(
									'.cbuild-picture .cbuild-picture__item'
								),
							] )
						: undefined;
				// A deck drawn at its press is the view's to confirm or put back from now (D-357).
				answered();
				const ahead = ! narrowing;
				const change = () => {
					state.view = shown;
					state.added = false;
					state.limited = '';
					state.missing = '';
					say( state, shown, turned, config, before, guided );
					priced( state, before, shown );
					// The Interactivity API draws the view in a microtask queued as it is set, so one queued after it finds the
					// view drawn, in the same task: what another plugin adds on the event is laid out with the answer, not a
					// frame after it, where it would move the cards (F39, D-517).
					void Promise.resolve()
						.then( () => undefined )
						.then( () => rendered( root, shown ) );
					window.requestAnimationFrame( () => {
						moments( state, before, shown, was );
						if ( ahead ) {
							foresee( state );
						}
					} );
				};
				// Only a new step crosses over (spec: Motion): a transition takes the screen's taps while it
				// runs, so one for a view on the same step would lose a Next tapped straight after a pick.
				if ( moved ) {
					motion( change, before, shown );
				} else {
					steady( change );
				}
				return turned;
			},
			pending: ( on ) => {
				state.pending = on;
				state.drawing = on && picking;
				if ( ! on ) {
					picking = false;
					// The answer is in, or failed: what the press foretold gives way to it.
					root?.removeAttribute( 'data-folded' );
					root?.removeAttribute( 'data-swapped' );
				}
			},
			settle: ( view ) => ready( state, view ),
			limited: ( message ) => {
				unfolded();
				state.limited = message;
				state.status = message;
			},
			push: ( url ) => window.history.pushState( null, '', url ),
			replace: ( url ) => window.history.replaceState( null, '', url ),
		} );
	}
	return navigator;
}

/**
 * Lists the step again as its shelf's fields now ask: its search, chips and sort, on the step it is on. The
 * address is replaced, not pushed, so Back leaves the step rather than undoing each chip.
 *
 * @param state The store's state.
 * @param form  The step's form.
 */
export function narrowed( state: State, form: HTMLFormElement ): void {
	narrowing = true;
	nav( state ).go( {
		fields: [ ...fields( form ), [ 'cbuild[step]', state.view.step.slot ] ],
		history: 'replace',
		fallback: () => send( form ),
	} );
}

/**
 * Say whether the move about to be made narrows the shelf: its answer then asks nothing ahead.
 *
 * @param on Whether it does.
 */
export function narrows( on: boolean ): void {
	narrowing = on;
}

/**
 * A pick waits for its answer: only that wait says the picture is being drawn.
 */
export function picks(): void {
	picking = true;
}

/**
 * Forget the navigator and its waits: for tests, which give each its own page.
 */
export function resetNav(): void {
	navigator = undefined;
	picking = false;
	narrowing = undefined;
}
