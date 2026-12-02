/**
 * Copy link in the store: the build's shared link written to the clipboard, and said.
 */
import { copied } from './ar-view';
import { state } from './store-state';
export const shareActions = {
	async copy(): Promise< void > {
		if ( await copied( state.view.review.link, '.cbuild-share__link' ) ) {
			state.status = state.view.review.copied;
		}
	},
};
