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
		return review.arLink ?? review.link;
	}
	// Without the build's link, the builder page's address as the server writes it: on plain permalinks its query is
	// the page (`?page_id=N`), which the link's origin and path alone lose (S5-6, D-1136). A page a cache kept from
	// 1.6.0 has no `page`: its address is worked out from the link, as 1.6.0 did (D-1764).
	const page: string | undefined = review.page;
	if ( undefined !== page ) {
		return page;
	}
	// A link that is no web address, one the parser refuses (`https://`) or of another scheme (`a:`, whose origin is
	// "null"), falls to the page's own origin and path, so Share and the QR dialog still send the builder page (D-2644).
	return (
		web( review.link ) ?? window.location.origin + window.location.pathname
	);
}

/**
 * A web address's origin and path, or null where the text is no `http:` or `https:` address on the page.
 *
 * @param link The text.
 */
// Stryker disable BlockStatement: equivalent, as an empty catch's undefined address falls to the page's as null does.
function web( link: string ): string | null {
	try {
		const at = new URL( link, window.location.href );
		return [ 'http:', 'https:' ].includes( at.protocol )
			? at.origin + at.pathname
			: null;
	} catch {
		return null;
	}
}
// Stryker restore BlockStatement
