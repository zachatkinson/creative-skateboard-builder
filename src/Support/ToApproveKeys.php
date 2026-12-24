<?php
/**
 * The names the graphics waiting for staff go by.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * #391 (D-4065, D-4070): the order meta flag a graphic's review sets and clears, which the Overview and the Orders list
 * read, and the Orders list's query parameter that filters on it. A class of its own, as no class the previous release
 * shipped takes a new constant (D-1351).
 *
 * @since 1.14.0
 */
final class ToApproveKeys {

	/**
	 * The order's meta: `'1'` while a deck line of the order waits for staff's review, and none once none does. Not
	 * under `_cbuild_graphic_waiting`, which a search by prefix would mix with the email's `_cbuild_graphic_waiting_sent`.
	 *
	 * @since 1.14.0
	 */
	public const string META = '_cbuild_graphic_to_approve';

	/**
	 * The Orders list's query parameter: `cbuild_to_approve=1` lists the orders with a graphic to approve.
	 *
	 * @since 1.14.0
	 */
	public const string PARAM = 'cbuild_to_approve';

	/**
	 * The flag's value while a graphic waits.
	 *
	 * @since 1.14.0
	 */
	public const string YES = '1';

	/**
	 * The one read of the flag for `wc_get_orders()`, the Overview's count and the Orders list's view with HPOS on
	 * alike (the 1.14.0 audit's SRV-1 and DOM-6, D-4143): the statuses given, which are `ToApprove::listed()`'s, and
	 * the orders that bear the flag. The shortcut, not `meta_query`, which the posts table's store refuses
	 * (includes/data-stores/class-wc-order-data-store-cpt.php:1151 in WooCommerce 11.4.0); HPOS reads it as one
	 * (src/Internal/DataStores/Orders/OrdersTableQuery.php:323).
	 *
	 * @since 1.14.0
	 *
	 * @param list<string> $statuses The statuses to read.
	 * @return array{status: list<string>, meta_key: string, meta_value: string, meta_compare: string}
	 */
	public static function query( array $statuses ): array {
		return array(
			'status'       => $statuses,
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- A key few orders carry, and only while staff owe a decision.
			'meta_key'     => self::META,
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- As the key.
			'meta_value'   => self::YES,
			'meta_compare' => '=',
		);
	}

	/**
	 * The flag as a clause of a posts list's `meta_query`, the Orders list's with HPOS off.
	 *
	 * @since 1.14.0
	 *
	 * @return array{key: string, value: string}
	 */
	public static function clause(): array {
		return array(
			'key'   => self::META,
			'value' => self::YES,
		);
	}
}
