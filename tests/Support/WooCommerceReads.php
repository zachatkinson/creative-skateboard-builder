<?php
/**
 * The queries WooCommerce asks for itself, which a count of a request's queries holds beside the plugin's own.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

/**
 * One home for what a count of all a request asks adds for WooCommerce's own reads (D-3691, D-3699), so a benchmark
 * holds the plugin's share and a third copy of the version test is not written.
 */
final class WooCommerceReads {

	/**
	 * The reads a request pays when the first data store loads, beyond the plugin's own: from WooCommerce 11.4 the
	 * fulfillments feature reads `woocommerce_fulfillments_db_tables_created` beside `woocommerce_feature_fulfillments_enabled`
	 * (`FulfillmentsController::register_data_stores()`, src/Admin/Features/Fulfillments/FulfillmentsController.php:68;
	 * :55 alone in 11.2.0 and 11.3.1). The one read is in every job that loads a data store: a placement, a print file.
	 *
	 * @param string $woocommerce WooCommerce's version, `WC()->version`.
	 */
	public static function on_first_data_store( string $woocommerce ): int {
		return version_compare( $woocommerce, '11.4', '>=' ) ? 1 : 0;
	}
}
