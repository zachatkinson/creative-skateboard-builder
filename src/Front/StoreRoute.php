<?php
/**
 * Where the builder page's store asks for each view.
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
 * Where the page's store asks for each view: the state route for the kit, the page, and its language (D-148). The
 * store's config spreads it (`BuilderPage`) and the chart asked ahead writes its address from it (`ChartAhead`), so
 * both ask at the one address. Out of `ChartAhead`, where it stood as `where()` before 1.15.0 shipped, into a class
 * named for its job (the 1.15.0 audit's P-6, D-4259).
 *
 * @since 1.15.0
 */
final class StoreRoute {

	/**
	 * The store's endpoint, page and language for a kit.
	 *
	 * @since 1.15.0
	 *
	 * @param int $kit The kit product's ID.
	 * @return array{endpoint: string, page: int, locale: string}
	 */
	public static function of( int $kit ): array {
		return array(
			'endpoint' => rest_url( RestNamespace::NAME . '/kits/' . $kit . '/state' ),
			'page'     => is_singular() ? get_queried_object_id() : 0,
			'locale'   => determine_locale(),
		);
	}
}
