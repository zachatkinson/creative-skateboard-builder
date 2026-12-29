/**
 * The sizing chart "I don't know" opens on the deck step (#420, D-4124): a native dialog, modal while the view says it
 * is open and the width is asked, so focus stays inside it and Escape closes it. The server draws it open for a page
 * without the script; here it is opened as a modal, and closed as the view says, or by Escape, which goes to the step
 * with it closed as its Close link does.
 */
import { getElement } from '@wordpress/interactivity';
import { browser } from './forms';
import { nav } from './nav';
import { root } from './root';
import { state } from './store-state';

/**
 * Whether the chart was opened as a modal here: the server's open chart, shut at hydration where the view says it is
 * closed, says nothing of a close and takes no focus.
 */
let modal = false;

/**
 * Whether the view says the chart is open: the width asked, and the guide open.
 */
function shown(): boolean {
	const width = state.view.step.shelf?.width;
	return true === width?.asking && true === width.guide.open;
}

/**
 * Forget the chart opened as a modal: for tests, which give each its own page (D-2023's pattern; RR-J-7).
 */
export function forgetSizing(): void {
	modal = false;
}

export const sizingState = {
	/**
	 * What the chart's own status says: the builder's status while the chart is open as a modal, which makes the
	 * builder's region, outside it, inert; nothing while it is closed, so the page holds one region saying each message
	 * (RR-J-1, D-4227).
	 */
	get sizingStatus(): string {
		return shown() ? state.status : '';
	},
};

export const sizingCallbacks = {
	/**
	 * Open the chart as a modal where the view says, and close it where it no longer does.
	 */
	sizing(): void {
		const dialog = getElement().ref;
		if ( ! ( dialog instanceof HTMLDialogElement ) ) {
			return;
		}
		if ( ! shown() ) {
			dialog.close();
			return;
		}
		if ( ! dialog.matches( ':modal' ) ) {
			// Drawn open by the server, it is no modal yet: shut, then opened as one.
			dialog.close();
			dialog.showModal();
			modal = true;
		}
	},
};

export const sizingActions = {
	/**
	 * The chart closed: by Escape, the step goes to its address with the chart closed, as Close does. Focus goes back to
	 * "I don't know" while the width is asked; Safari gives a link no focus on its press, so the browser would give it
	 * none.
	 */
	sizingClosed(): void {
		// The close the server's open chart was shut with, before it opened as a modal, comes after: it is none.
		const dialog = getElement().ref;
		if (
			! modal ||
			( dialog instanceof HTMLDialogElement && dialog.open )
		) {
			return;
		}
		modal = false;
		// Back to "I don't know" while the width is still asked, by Escape or Close. A width chosen from the answer folds
		// it away, and the dialog's close hands focus back to it there, so the page's: focus goes to the width chosen,
		// as a width pressed on the step does (summarise(); RR-J-3, D-4223).
		const asked = true === state.view.step.shelf?.width?.asking;
		root?.querySelector< HTMLElement >(
			asked ? '.cbuild-width__ask a' : '.cbuild-width__chosen'
		)?.focus();
		const guide = state.view.step.shelf?.width?.guide;
		if ( ! guide || ! shown() || ! guide.close.url ) {
			return;
		}
		const url = new URL( guide.close.url, window.location.href );
		// Closed now, as the answer will have it, so nothing opens it again while the answer is awaited.
		guide.open = false;
		nav( state ).go( {
			fields: [ ...url.searchParams ],
			history: 'push',
			fallback: () => browser.assign( url.href ),
		} );
	},
};
