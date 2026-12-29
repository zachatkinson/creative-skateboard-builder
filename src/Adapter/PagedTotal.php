<?php
/**
 * How many a paginated WooCommerce query found.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The total a `wc_get_products()` or `wc_get_orders()` asked with `paginate` gives, read once: 0 where the answer is no
 * paginated result. `WooShopStanding` and `WooGraphicsToApprove` each read it (the 1.14.0 whole read's SRV-51).
 *
 * @since 1.14.0
 */
final class PagedTotal {

	/**
	 * The total.
	 *
	 * @since 1.14.0
	 *
	 * @param mixed $found What the query gave.
	 */
	public static function of( mixed $found ): int {
		$total = is_object( $found ) ? ( $found->total ?? null ) : null;
		return is_numeric( $total ) ? (int) $total : 0;
	}
}
