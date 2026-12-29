/**
 * Add to cart in the store: the build posted to the Store API, the carts told, and the add said (D-155).
 */
import { add, body } from './cart';
import { board, root } from './root';
import { carted } from './boxes';
import { calm } from './motion';
import { browser, fields, leaving } from './forms';
import { getElement, withSyncEvent } from '@wordpress/interactivity';
import { pageFetch } from './nav';
import { pageConfig } from './name';
import { SLOW } from './navigate';
import { state } from './store-state';
import { told } from './say';
import { sayAgain } from './say-again';
import { tell } from './tell';
import { offerAgain } from './ar-view';

/**
 * Whether an add is on its way: a second press while it is would put a second build in the cart.
 */
let adding = false;

/**
 * Forget an add on its way: for a test, which gives each its own page (TEST-3, D-2023).
 */
export function forgetAdding(): void {
	adding = false;
}

export const cartActions = {
	add: withSyncEvent( async ( event: SubmitEvent ): Promise< void > => {
		const form = getElement().ref;
		if ( leaving || ! ( form instanceof HTMLFormElement ) ) {
			return;
		}
		event.preventDefault();
		if ( adding ) {
			return;
		}
		adding = true;
		state.status = '';
		const item = body( fields( form, event.submitter ) );
		// Pending once the shopper has waited SLOW, as a step's answer: a quick add never mutes the total (ROT-F-503).
		const slow = setTimeout( () => {
			state.pending = true;
		}, SLOW );
		const added = await add(
			{
				cart: String( pageConfig().cart ?? '' ),
				fetch: pageFetch,
			},
			item
		);
		clearTimeout( slow );
		state.pending = false;
		adding = false;
		// Given up past LIMIT: said as the step says a late answer, and not sent, as the add may have reached the cart
		// (ROT-F-502, D-4130). A page cached before its words were in the config has none to say.
		if ( null === added ) {
			sayAgain( state, 'status', String( pageConfig().late ?? '' ) );
			return;
		}
		if ( ! added ) {
			browser.submit( form, event.submitter );
			return;
		}
		// The Mini-Cart listens on the document, as for any product added (D-155).
		form.ownerDocument.body.dispatchEvent(
			new CustomEvent( 'wc-blocks_added_to_cart', {
				bubbles: true,
				cancelable: true,
			} )
		);
		tell( 'cbuild:added', {
			kit: item.id,
			picks: item.cbuild.picks,
			assembly: item.cbuild.assembly ?? false,
		} );
		state.added = true;
		// Quick Look's banner goes with the build in the cart (F4, D-1853).
		offerAgain( state );
		told( state, form.ownerDocument );
		carted( board( true === state.view.picture?.turned ), calm( root ) );
	} ),
};
