<?php
/**
 * The state route's answer for the sizing chart open, kept by the shopper's browser.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Rest;

use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\LinkKeys;
use CreativeBranding\SkateboardBuilder\Front\WidthHelp;
use CreativeBranding\SkateboardBuilder\Support\Cast;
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
 * with, and which the cart and checkout check again. So the chart opens from the browser's cache at a second
 * "I don't know", and at the first where the page asked for it ahead (`Front\ChartAhead`). Only an answer that is a
 * view: a refusal, or the rate limit's, is kept by no one.
 *
 * @since 1.15.0
 */
final class ChartAnswer {

	/**
	 * What the answer says of caches: the shopper's own browser, a minute, as long as an answer the store asks ahead
	 * stands for the move it was asked for (`FRESH`, D-355).
	 *
	 * @since 1.15.0
	 */
	public const string CACHE = 'private, max-age=60';

	/**
	 * The build's fields the answer's address may hold: the step, the chart open, and the step it was on.
	 *
	 * @since 1.15.0
	 */
	public const array FIELDS = array( 'step', WidthHelp::KEY, LinkKeys::ON );

	/**
	 * Whether an answer is a view of the chart open, for a build with no part picked.
	 *
	 * @since 1.15.0
	 *
	 * @param WP_HTTP_Response                      $response The answer.
	 * @param WP_REST_Request<array<string, mixed>> $request  What it answers.
	 */
	public static function ours( WP_HTTP_Response $response, WP_REST_Request $request ): bool {
		$build = Cast::map( $request->get_param( BuildLink::PARAM ) );
		return 200 === $response->get_status() && WidthHelp::OPEN === ( $build[ WidthHelp::KEY ] ?? null ) && array() === array_diff( array_keys( $build ), self::FIELDS );
	}
}
