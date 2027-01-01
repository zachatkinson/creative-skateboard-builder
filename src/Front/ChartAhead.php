<?php
/**
 * The sizing chart, asked for ahead of its "I don't know".
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The sizing chart's answer asked for before the shopper opens it (#434, D-4231): where the page's deck step offers
 * the chart closed, a `<link rel="prefetch">` to the state route's address the store will ask when "I don't know" is
 * pressed, written as the store writes it, so the browser fetches it while the shopper reads the step and the store's
 * ask is answered from the browser's cache, which the route's answer for the chart open allows (`ChartCache`). Not
 * for a signed-in shopper, whose store asks with a nonce the prefetch lacks.
 *
 * @since 1.15.0
 * @deprecated 1.16.0 The store asks for the chart ahead itself and keeps the answer (`nav.ts`'s `chartAhead()`, #445,
 *             D-4278): a host's `Vary: Cookie` kept the browser from reusing the prefetch. 1.15.0's `BuilderPage` calls
 *             `link()`, so it stays, unchanged, while an update runs (D-208); it goes in 1.17.0 if 1.16.0's code no
 *             longer reaches it (D-3686).
 */
final class ChartAhead {

	/**
	 * The link that asks for the chart ahead, or nothing: where the view offers no chart, offers it open, for a build
	 * with a part picked, or to a signed-in shopper.
	 *
	 * @since 1.15.0
	 * @deprecated 1.16.0 Nothing replaces it: the store asks ahead (#445, D-4278).
	 * @api 1.15.0's `BuilderPage` calls it, so a request that began on 1.15.0 may run it while an update runs (D-208).
	 *
	 * @param array<string, mixed>                               $view  The view the server drew.
	 * @param array{endpoint: string, page: int, locale: string} $where Where the store asks (`StoreRoute::of()`).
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
