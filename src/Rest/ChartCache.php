<?php
/**
 * The state route's answer for the sizing chart open, kept by the shopper's browser.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Rest;

use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\ChartRoute;
use WP_HTTP_Response;
use WP_REST_Request;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The state route's answer for the deck step of a build with no part picked, the sizing chart open and nothing asked in
 * it (`cbuild[step]` and `cbuild[_fit]=open` alone, `cbuild[_on]` beside them), may be kept by the shopper's own
 * browser for a minute (#434, D-4231), where every other answer of the route says `no-store` (D-2287). With no part
 * picked the answer holds nothing of the shopper's that its address does not: no picture, graphic or graphic nonce (a
 * graphic needs a deck), no saved build (`_saved`), no undo (`_undo`), no total, no review; what it holds that changes
 * without its address is the shop's, stock and prices, which a page cache already serves the builder's first view
 * with, and which the cart and checkout check again. So the store's ask ahead after the chart closes is answered from
 * the browser's cache where the host's headers allow; the first open takes the store's own answer asked ahead, kept in
 * memory, which no host's headers change (#445, D-4278). Only an answer that is a
 * view: a refusal, or the rate limit's, is kept by no one. Only a visitor's: a signed-in customer's answer carries the
 * width remembered from their saved builds (`Builder::remembering()`), which is theirs, and a browser that kept it
 * would give it to the next person at a shared computer once they had signed out (the 1.15.0 audit's X-1, D-4254).
 * Named for its job, not `ChartAnswer`, the name the spec tables' class has had since before it (the 1.15.0 audit's
 * A-6, D-4259).
 *
 * @since 1.15.0
 */
final class ChartCache {

	/**
	 * What the answer says of caches: the shopper's own browser, a minute, as long as an answer the store asks ahead
	 * stands for the move it was asked for (`FRESH`, D-355).
	 *
	 * @since 1.15.0
	 */
	public const string CACHE = 'private, max-age=60';

	/**
	 * Whether an answer is a visitor's view of the chart open, for a build with no part picked.
	 *
	 * @since 1.15.0
	 *
	 * @param WP_HTTP_Response                      $response The answer.
	 * @param WP_REST_Request<array<string, mixed>> $request  What it answers.
	 */
	public static function ours( WP_HTTP_Response $response, WP_REST_Request $request ): bool {
		return ! is_user_logged_in() && ChartRoute::kept( $response->get_status(), $request->get_param( BuildLink::PARAM ) );
	}
}
