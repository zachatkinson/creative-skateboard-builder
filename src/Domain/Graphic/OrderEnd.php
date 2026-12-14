<?php
/**
 * The statuses in which an order has ended and holds no graphic.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

use function in_array;

/**
 * A cancelled, failed or refunded order lets its graphics go (D-2448). The one list of those statuses, which the
 * status change, the daily run's query and the print job's check each kept their own copy of (the release audit's
 * UPD-8 and P-3, D-2837). The bin is not among them: a binned order can be put back with its graphic, and holds it as
 * it did until the bin is emptied, when an order that is gone holds nothing.
 *
 * @since 1.10.0
 */
final class OrderEnd {

	/**
	 * The statuses, as WooCommerce names them without `wc-`.
	 *
	 * @since 1.10.0
	 */
	public const array STATUSES = array( 'cancelled', 'failed', 'refunded' );

	/**
	 * Whether a status, without `wc-`, is one an order has ended in.
	 *
	 * @since 1.10.0
	 *
	 * @param string $status The status.
	 */
	public static function is( string $status ): bool {
		return in_array( $status, self::STATUSES, true );
	}
}
