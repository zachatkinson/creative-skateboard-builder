/**
 * The step's forms in the store: Next and the step's other buttons, the shelf's filters and its search, sent to the
 * route; and whether Next is dimmed (#100).
 */
import { type Move } from './navigate';
import { browser, fields, leaving } from './forms';
import { folding } from './press-fold';
import { ending } from './graphic-actions';
import { onward } from './press-onward';
import { getElement, withSyncEvent } from '@wordpress/interactivity';
import { narrowed, narrows, nav } from './nav';
import { sayAgain } from './say-again';
import { state } from './store-state';
import { steady } from './steady';

/**
 * How long search waits after the last key, in milliseconds.
 */
const SEARCH_WAIT = 150;

/**
 * The search waiting to be sent.
 */
let typing: number | undefined;

/**
 * Forget the search waiting to be sent: for a test, which gives each its own page (TEST-3, D-2023).
 */
export function forgetTyping(): void {
	window.clearTimeout( typing );
	typing = undefined;
}

export const formState = {
	get dimmed(): boolean {
		return state.live && false === state.view.bar?.next.ready;
	},
};

/**
 * Say what is missing beside the step's Next, pressed before the step has a pick (#100).
 */
function missed(): void {
	// Dimmed, the view has its bar; a bar from before 1.1.0 says nothing of what is missing.
	const missing =
		( state.view.bar as NonNullable< typeof state.view.bar > ).next
			.missing ?? '';
	state.missing = missing;
	// Heard once, in the builder's one status region, and again at a second press; the words beside Next are its
	// description.
	sayAgain( state, 'status', missing );
}

export const formActions = {
	submit: withSyncEvent( ( event: SubmitEvent ): void => {
		const form = getElement().ref;
		if ( leaving || ! ( form instanceof HTMLFormElement ) ) {
			return;
		}
		event.preventDefault();
		// The step's Next pressed before the step has a pick says what is missing beside it, and sends nothing:
		// the error summary the server would answer with is for a page with no script (#100).
		if (
			event.submitter?.hasAttribute( 'aria-disabled' ) &&
			state.dimmed
		) {
			missed();
			return;
		}
		// A search still waiting from the keys typed would go out after this and undo it, as Clear search was.
		// The form carries the box as it is, so nothing typed is lost.
		window.clearTimeout( typing );
		narrows( false );
		// The width pressed folds behind its line, which takes focus from it as an answer's fold does.
		const fold = folding( state.view, event.submitter );
		if ( fold ) {
			steady( fold );
		}
		// Next leaves the step, so nothing on it is held in place: the page's own scroll anchoring has the say.
		onward( state.view, event.submitter )?.();
		const move: Move = {
			fields: fields( form, event.submitter ),
			history: 'push',
			fallback: () => browser.submit( form, event.submitter ),
		};
		if ( form.classList.contains( 'cbuild-guide__form' ) ) {
			move.press = 'show';
		}
		// Next off the artwork state ends it first (#375, D-3881).
		ending( () => nav( state ).go( move ) );
	} ),
	narrow( event: Event ): void {
		const control = event.target;
		if (
			! (
				control instanceof HTMLInputElement ||
				control instanceof HTMLSelectElement
			) ||
			null === control.form
		) {
			return;
		}
		narrowed( state, control.form );
	},
	search( event: Event ): void {
		const input = event.target;
		if ( ! ( input instanceof HTMLInputElement ) || null === input.form ) {
			return;
		}
		const form = input.form;
		window.clearTimeout( typing );
		nav( state ).drop();
		// 150 ms after the last key (SPEC-CONFIGURATOR, Search); the navigator drops an answer a later one overtakes.
		typing = window.setTimeout(
			() => narrowed( state, form ),
			SEARCH_WAIT
		);
	},
};
