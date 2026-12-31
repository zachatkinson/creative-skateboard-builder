/**
 * The builder's links in the store: a link on the builder, and Back and Forward, ask the route for their address.
 */
import { browser } from './forms';
import { getElement, withSyncEvent } from '@wordpress/interactivity';
import { ending } from './graphic-actions';
import { moved, narrows, nav } from './nav';
import { state } from './store-state';
import type { Move } from './navigate';
/**
 * The press a link on the builder makes, where focus after its answer depends on it: Help me choose's Skip, or a smart
 * swap or its Undo (#135, D-397).
 *
 * @param link The link.
 */
function pressed( link: HTMLAnchorElement ): Pick< Move, 'press' > {
	const { classList } = link;
	if ( classList.contains( 'cbuild-guide__skip' ) ) {
		return { press: 'skip' };
	}
	if ( classList.contains( 'cbuild-swap' ) ) {
		return { press: { swap: link.id } };
	}
	return classList.contains( 'cbuild-swapped__undo' )
		? { press: 'undo' }
		: {};
}

/**
 * A link's address where it is on the page's own origin, or null: another site's, or text that is no address, which a
 * theme or a plugin may write and the parser refuses (`https://`), is the browser's to follow (D-2644).
 *
 * @param href The link's address.
 */
function own( href: string ): URL | null {
	try {
		const url = new URL( href );
		return url.origin === location.origin ? url : null;
	} catch {
		return null;
	}
}

export const linkActions = {
	follow: withSyncEvent( ( event: MouseEvent ): void => {
		const link = getElement().ref;
		if (
			! ( link instanceof HTMLAnchorElement ) ||
			0 !== event.button ||
			event.metaKey ||
			event.ctrlKey ||
			event.shiftKey ||
			event.altKey
		) {
			return;
		}
		const url = own( link.href );
		if ( null === url ) {
			return;
		}
		event.preventDefault();
		// The error summary's link to a control on the page, the graphic's box, focuses it, as the browser does without
		// the script (D-4276).
		const to =
			link.closest( '.cbuild-errors' ) &&
			document.getElementById( url.hash.slice( 1 ) );
		if ( to ) {
			return to.focus();
		}
		// The sizing chart's Close, the one link the store follows in a dialog, closes it, as Escape does, which goes
		// where the chart's entry says (#425, D-4230).
		const dialog = link.closest( 'dialog' );
		if ( dialog ) {
			dialog.close();
			return;
		}
		narrows( false );
		// Choose a different deck or a step's link ends the artwork first (#375, D-3881).
		ending( () =>
			nav( state ).go( {
				fields: [ ...url.searchParams ],
				history: 'push',
				fallback: () => browser.assign( url.href ),
				...pressed( link ),
			} )
		);
	} ),
	back(): void {
		// A Back or Forward to an entry that differs only in its fragment, as the skip link makes, is the page shown.
		if ( ! moved() ) {
			return;
		}
		narrows( false );
		// The address is read now: the browser's Back has already moved it.
		const fields = [ ...new URLSearchParams( location.search ) ];
		ending( () =>
			nav( state ).go( {
				fields,
				fallback: () => browser.reload(),
			} )
		);
	},
};
