/**
 * The builder's navigator, made once from the page's config: what it asks the state route, ahead of a press too (D-355).
 */
import { getConfig } from '@wordpress/interactivity';
import { arAnswered, arPicked } from './ar-view';
import { ready } from './board-image';
import { unswap } from './board-swap';
import { drawn } from './drawn';
import { browser, fields } from './forms';
import { NAME } from './name';
import { Navigator } from './navigate';
import { unfold } from './press-fold';
import { undoPress } from './press-undo';
import { root } from './root';
import { sayAgain } from './say-again';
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
	const next = view.bar?.next;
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
 * The address the builder shows, as its path and query and its fragment apart: noted at the start and at each entry
 * the navigator makes, so a Back or Forward that changes the fragment alone, to or from the skip link's entry, asks
 * nothing (ROT-F-501, D-4133). Unknown until then, when every Back asks.
 */
let shownAt: { page: string; fragment: string } | undefined;

/**
 * Note the address the builder shows now.
 *
 * @return The address noted.
 */
export function noteAddress(): { page: string; fragment: string } {
	shownAt = {
		page: window.location.pathname + window.location.search,
		fragment: window.location.hash,
	};
	return shownAt;
}

/**
 * Whether a Back or Forward is to another page of the builder than the one it shows, noting the address: not where the
 * fragment alone has changed.
 */
export function moved(): boolean {
	const was = shownAt;
	const now = noteAddress();
	return (
		undefined === was ||
		was.page !== now.page ||
		was.fragment === now.fragment
	);
}

/**
 * The page's config, as the server wrote it for the builder: the navigator's and the add's (F3-10).
 */
export function pageConfig(): Partial< Config > {
	return getConfig( NAME ) as Partial< Config >;
}

/**
 * The page's fetch, called as the window's own, so a test or a shop's wrapper of `window.fetch` is the one asked.
 *
 * @param input The address.
 * @param init  What it is asked with.
 */
export function pageFetch(
	input: string,
	init?: RequestInit
): Promise< Response > {
	return window.fetch( input, init );
}

/**
 * The step's fields as a form sends them, with the step it is on, by the name the server gives it (F3-15).
 *
 * @param state The store's state.
 * @param form  The step's form.
 */
export function stepFields(
	state: State,
	form: HTMLFormElement
): Array< [ string, string ] > {
	return [
		...fields( form ),
		[ state.view.step.stepName, state.view.step.slot ],
	];
}

/**
 * The navigator, made on first use from the page's config.
 *
 * @param state The store's state.
 */
export function nav( state: State ): Navigator {
	if ( undefined === navigator ) {
		const config = pageConfig();
		navigator = new Navigator( {
			endpoint: String( config.endpoint ),
			page: Number( config.page ?? 0 ),
			locale: String( config.locale ?? '' ),
			rest: String( config.rest ?? '' ),
			late: String( config.late ?? '' ),
			fetch: pageFetch,
			show: ( view, history, guided, picked ) =>
				show(
					state,
					config,
					{
						shown: view as Shown,
						history,
						guided,
						picked,
					},
					// A move that narrowed the shelf asks nothing ahead.
					narrowing ? null : () => foresee( state )
				),
			pending: ( on ) => {
				state.pending = on;
				state.drawing = on && picking;
				if ( ! on ) {
					picking = false;
					arAnswered();
					// The answer is in, or failed: what the press foretold gives way to it.
					unfold();
					unswap();
				}
			},
			settle: ( view ) => ready( state, view ),
			drawn: ( view ) => drawn( view as Shown ),
			limited: ( message ) => {
				undoPress();
				state.limited = message;
				// The same words twice, a second late answer's, are said again (F3-3).
				sayAgain( state, 'status', message );
			},
			push: ( url ) => {
				window.history.pushState( null, '', url );
				noteAddress();
			},
			replace: ( url ) => {
				window.history.replaceState( null, '', url );
				noteAddress();
			},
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
		fields: stepFields( state, form ),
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
	shownAt = undefined;
	narrowing = undefined;
}
