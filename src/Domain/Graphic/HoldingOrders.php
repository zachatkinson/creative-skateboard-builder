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
		return self::from( $graphic->orders, $graphic->order );
	}

	/**
	 * The same of a record's two fields as they are stored, for the adapter that changes the list on the record itself
	 * and so reads no `Graphic`: the rule was written there a second time (the 1.10.0 audit's ALL-E1, D-2974).
	 *
	 * @since 1.10.0
	 *
	 * @param list<int> $orders The list 1.10.0 keeps.
	 * @param int       $order  The one order 1.9.0 kept.
	 * @return list<int>
	 */
	public static function from( array $orders, int $order ): array {
		$listed = array_values( array_filter( $orders, static fn( int $held ): bool => $held > 0 ) );
		return array() === $listed && $order > 0 ? array( $order ) : $listed;
	}
}
