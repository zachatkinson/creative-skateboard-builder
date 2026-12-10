<?php
/**
 * The orders that hold a graphic.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

use function array_filter;
use function array_values;

/**
 * From 1.10.0 a graphic's list of orders, else the one order 1.9.0 kept (D-2507); a 1.9.0 graphic with no order kept
 * 0, which is no order (D-2747).
 *
 * @since 1.10.0
 */
final class HoldingOrders {

	/**
	 * The IDs of the orders that hold the graphic, none where none does.
	 *
	 * @since 1.10.0
	 *
	 * @param Graphic $graphic The graphic.
	 * @return list<int>
	 */
	public static function of( Graphic $graphic ): array {
		return array_values( array_filter( array() === $graphic->orders ? array( $graphic->order ) : $graphic->orders, static fn( int $order ): bool => $order > 0 ) );
	}
}
