/**
 * The build's link to share, as AR's Share and the QR dialog send it (D-902; C-23).
 */
import type { State } from './shape';

/**
 * The link AR's Share sends (D-902): the build's where the kit offers Link to this build, and the builder page's
 * otherwise.
 *
 * @param state The store's state.
 */
export function shareable( state: State ): string {
	const review = state.view.review;
	if ( ! review ) {
		return window.location.href;
	}
	// Without the build's link, the builder page's address as the server writes it: on plain permalinks its query is
	// the page (`?page_id=N`), which the link's origin and path alone lose (S5-6, D-1136).
	return false === review.shares ? review.page : review.link;
}
