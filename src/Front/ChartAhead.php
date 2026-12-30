<?php
/**
 * The sizing chart, asked for ahead of its "I don't know".
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use CreativeBranding\SkateboardBuilder\Rest\RestNamespace;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The sizing chart's answer asked for before the shopper opens it (#434, D-4231): where the page's deck step offers
 * the chart closed, a `<link rel="prefetch">` to the state route's address the store will ask when "I don't know" is
 * pressed, written as the store writes it, so the browser fetches it while the shopper reads the step and the store's
 * ask is answered from the browser's cache, which the route's answer for the chart open allows (`ChartAnswer`). Not
 * for a signed-in shopper, whose store asks with a nonce the prefetch lacks.
 *
 * @since 1.15.0
 */
final class ChartAhead {

	/**
	 * Where the page's store asks for each view: the state route for the kit, the page, and its language (D-148).
	 *
	 * @since 1.15.0
	 *
	 * @param int $kit The kit product's ID.
	 * @return array{endpoint: string, page: int, locale: string}
	 */
	public static function where( int $kit ): array {
		return array(
			'endpoint' => rest_url( RestNamespace::NAME . '/kits/' . $kit . '/state' ),
			'page'     => is_singular() ? get_queried_object_id() : 0,
			'locale'   => determine_locale(),
		);
	}

	/**
	 * The link that asks for the chart ahead, or nothing: where the view offers no chart, offers it open, for a build
	 * with a part picked, or to a signed-in shopper.
	 *
	 * @since 1.15.0
	 *
	 * @param array<string, mixed>                               $view  The view the server drew.
	 * @param array{endpoint: string, page: int, locale: string} $where Where the store asks.
	 */
	public static function link( array $view, array $where ): string {
		$url = ChartRoute::offered( $view );
		// Only an address whose answer the browser may keep: a build with a part picked draws what the shopper has.
		if ( '' === $url || ! ChartRoute::keeps( $url ) || is_user_logged_in() ) {
			return '';
		}
		return '<link rel="prefetch" href="' . esc_url( ChartRoute::of( $where['endpoint'], $where['page'], $where['locale'], $url ) ) . '">';
	}
}
