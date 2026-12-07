/**
 * The builder's navigator, made once from the page's config: what it asks the state route, ahead of a press too (D-355).
 */
import { getConfig } from '@wordpress/interactivity';
import { arAnswered, arPicked } from './ar-view';
import { ready } from './board-image';
import { browser, fields } from './forms';
import { NAME } from './name';
import { Navigator } from './navigate';
import { undoPress } from './press-undo';
import { root } from './root';
import type { Config, Shown, State } from './shape';
import { show } from './show';

let navigator: Navigator | undefined;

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

/** Whether the answer being shown is a pick's: one that moves the builder on keeps the step's height (#228, D-2213). */
// Stryker disable next-line BooleanLiteral: equivalent, as every answer's end of the wait sets it before the answer is shown.
let answeredPick = false;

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
			show: ( view, history, guided ) =>
				show(
					state,
					config,
					{
						shown: view as Shown,
						history,
						guided,
						picked: answeredPick,
					},
					// A move that narrowed the shelf asks nothing ahead.
					narrowing ? null : () => foresee( state )
				),
			pending: ( on ) => {
				state.pending = on;
				state.drawing = on && picking;
				if ( ! on ) {
					answeredPick = picking;
					picking = false;
					arAnswered();
					// The answer is in, or failed: what the press foretold gives way to it.
					root?.removeAttribute( 'data-folded' );
					root?.removeAttribute( 'data-swapped' );
				}
			},
			settle: ( view ) => ready( state, view ),
			limited: ( message ) => {
				undoPress();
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
		fallback: () => browser.submit( form, null ),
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
 * A pick waits for its answer: only that wait says the picture is being drawn, and See it at real size opens nothing
 * until the answer is in (#257, D-2170).
 */
export function picks(): void {
	picking = true;
	arPicked();
}

/**
 * Forget the navigator and its waits: for tests, which give each its own page.
 */
export function resetNav(): void {
	navigator = undefined;
	picking = false;
	narrowing = undefined;
}
