/**
 * The builder's links in the store: a link on the builder, and Back and Forward, ask the route for their address.
 */
import { browser } from './forms';
import { getElement, withSyncEvent } from '@wordpress/interactivity';
import { narrows, nav } from './nav';
import { state } from './store-state';
import { swapPress } from './say';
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
		const url = new URL( link.href );
		if ( url.origin !== window.location.origin ) {
			return;
		}
		event.preventDefault();
		narrows( false );
		// A smart swap or its Undo, for where focus goes after it (#135, D-397).
		swapPress.pressed =
			link.classList.contains( 'cbuild-swap' ) ||
			link.classList.contains( 'cbuild-swapped__undo' );
		swapPress.undo = link.classList.contains( 'cbuild-swapped__undo' );
		if ( link.classList.contains( 'cbuild-swap' ) ) {
			swapPress.from = link.id;
		}
		nav( state ).go( {
			fields: [ ...url.searchParams ],
			history: 'push',
			fallback: () => browser.assign( url.href ),
			...( link.classList.contains( 'cbuild-guide__skip' )
				? { press: 'skip' as const }
				: {} ),
		} );
	} ),
	back(): void {
		narrows( false );
		nav( state ).go( {
			fields: [ ...new URLSearchParams( window.location.search ) ],
			fallback: () => browser.reload(),
		} );
	},
};
