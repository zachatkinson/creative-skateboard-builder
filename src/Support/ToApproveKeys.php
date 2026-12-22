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
}
