<?php
/**
 * The orders holding graphics that ended, where the orders' adapter can say.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Port\GraphicOrderEnds;
use CreativeBranding\SkateboardBuilder\Port\GraphicOrders;
use DateTimeImmutable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The daily run holds its orders as `GraphicOrders`, which 1.9.0 shipped and which gains no member (D-1351): it asks
 * here, and the adapter answers through `GraphicOrderEnds` where it does, as 1.10.0's does (A4's audit, A-5, D-2690).
 * One that doesn't, as 1.9.0's loaded in the request that updates the plugin, says none ended, and the next day's run
 * reads them.
 *
 * @since 1.10.0
 */
final class EndedOrders {

	/**
	 * The orders that ended, each with when it was last changed, or none where the adapter can't say.
	 *
	 * @since 1.10.0
	 *
	 * @param GraphicOrders $orders The orders' adapter.
	 * @param list<int>     $ids    The orders' IDs.
	 * @return array<int, DateTimeImmutable>
	 */
	public static function of( GraphicOrders $orders, array $ids ): array {
		return $orders instanceof GraphicOrderEnds && array() !== $ids ? self::read( $orders, $ids ) : array();
	}

	/**
	 * The orders that ended, from an adapter that says.
	 *
	 * @param GraphicOrderEnds $ends The adapter.
	 * @param list<int>        $ids  The orders' IDs.
	 * @return array<int, DateTimeImmutable>
	 */
	private static function read( GraphicOrderEnds $ends, array $ids ): array {
		return $ends->ended( $ids );
	}
}
