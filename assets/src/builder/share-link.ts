/**
 * The build's link to share, as AR's Share and the QR dialog send it (D-902; C-23).
 */
import type { State } from './shape';

/**
 * The link AR's Share sends (D-902): the build's where the kit offers Link to this build, and the builder page's
 * otherwise. From 1.8.0 the build's is the one the server wrote for AR, at the review once the build is ready and at
 * the step shown until then, so a phone never opens it as an error (F1, D-1850); a page a cache kept from 1.7.0 has
 * none, and sends the review's.
 *
 * @param state The store's state.
 */
export function shareable( state: State ): string {
	const review = state.view.review;
	if ( ! review ) {
		return window.location.href;
	}
	if ( false !== review.shares ) {
		const ar: unknown = review.arLink;
		return 'string' === typeof ar ? ar : review.link;
	}
	// Without the build's link, the builder page's address as the server writes it: on plain permalinks its query is
	// the page (`?page_id=N`), which the link's origin and path alone lose (S5-6, D-1136). A page a cache kept from
	// 1.6.0 has no `page`: its address is worked out from the link, as 1.6.0 did (D-1764).
	const page: string | undefined = review.page;
	if ( undefined !== page ) {
		return page;
	}
	const at = new URL( review.link, window.location.href );
	return at.origin + at.pathname;
}
