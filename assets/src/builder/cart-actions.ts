/**
 * Add to cart in the store: the build posted to the Store API, the carts told, and the add said (D-155).
 */
import { type Config } from './shape';
import { NAME } from './name';
import { add, body } from './cart';
import { board, root } from './root';
import { carted } from './boxes';
import { calm } from './motion';
import { browser, fields, leaving } from './forms';
import { getConfig, getElement, withSyncEvent } from '@wordpress/interactivity';
import { state } from './store-state';
import { told } from './say';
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
		const sent = fields( form, event.submitter );
		const config = getConfig( NAME ) as Partial< Config >;
		state.pending = true;
		const added = await add(
			{
				cart: String( config.cart ?? '' ),
				fetch: ( input, init ) => window.fetch( input, init ),
			},
			sent
		);
		state.pending = false;
		adding = false;
		if ( ! added ) {
			browser.submit( form, event.submitter );
			return;
		}
		const item = body( sent );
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
