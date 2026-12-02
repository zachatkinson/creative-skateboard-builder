/**
 * The store's Copy link actions: the review's and the QR dialog's, each said where the shopper hears it.
 */
import { copied } from './clipboard';
import { state } from './store-state';

export const copyActions = {
	/**
	 * The review's Copy link: the build's shared link written to the clipboard, and said.
	 */
	async copy(): Promise< void > {
		if ( await copied( state.view.review.link, '.cbuild-share__link' ) ) {
			state.status = state.view.review.copied;
		}
	},
	/**
	 * The QR dialog's Copy link: the link it carries, or, where the browser refuses, the link selected in its
	 * field for the shopper to copy (D-1046).
	 */
	async arCopy(): Promise< void > {
		// Said in the dialog's own status: showModal() makes the builder's, outside it, inert (D-1073).
		if ( await copied( state.ar.link, '.cbuild-3d__qr-link' ) ) {
			state.ar.copied = state.view.review.copied;
		}
	},
};
