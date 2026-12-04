/**
 * The store's Copy link actions: the review's and the QR dialog's, each said where the shopper hears it, or, where the
 * browser refuses, the link selected in its field for the shopper to copy (C-32).
 */
import { root } from './root';
import { sayAgain } from './say-again';
import { state } from './store-state';

/**
 * Copy a link, for the review's Copy link and the QR dialog's (the milestone 16 review, A2): where the browser refuses,
 * as one may without a secure page or the shopper's leave, the link is selected in its field for the shopper to copy.
 *
 * @param link  The link.
 * @param field The selector of the field that shows it.
 * @return Whether it was copied.
 */
async function copied( link: string, field: string ): Promise< boolean > {
	try {
		await window.navigator.clipboard.writeText( link );
		return true;
	} catch {
		const shown = root?.querySelector< HTMLInputElement >( field );
		shown?.focus();
		shown?.select();
		return false;
	}
}

export const copyActions = {
	/**
	 * The review's Copy link: the build's shared link written to the clipboard, and said.
	 */
	async copy(): Promise< void > {
		if ( await copied( state.view.review.link, '.cbuild-share__link' ) ) {
			sayAgain( state, 'status', state.view.review.copied );
		}
	},
	/**
	 * The QR dialog's Copy link: the link it carries, or, where the browser refuses, the link selected in its
	 * field for the shopper to copy (D-1046).
	 */
	async arCopy(): Promise< void > {
		// Said in the dialog's own status: showModal() makes the builder's, outside it, inert (D-1073).
		if ( await copied( state.ar.link, '.cbuild-3d__qr-link' ) ) {
			sayAgain( state.ar, 'copied', state.view.review.copied );
		}
	},
};
