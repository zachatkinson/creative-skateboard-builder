<?php
/**
 * The order kits are offered in.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use CreativeBranding\SkateboardBuilder\Support\Cast;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Kits in the shop's order: by menu order, then by ID. The start button and the start address choose the first kit by
 * it, so the two cannot drift (the M17 second pass's FRONT-5, D-1636).
 *
 * @since 1.7.0
 */
final class KitOrder {

	/**
	 * The kits, first to last.
	 *
	 * @since 1.7.0
	 *
	 * @param list<int> $kits The kits' IDs.
	 * @return list<int>
	 */
	public static function sort( array $kits ): array {
		$rank = array();
		foreach ( $kits as $kit ) {
			$rank[ $kit ] = array( Cast::int( get_post_field( 'menu_order', $kit ) ), $kit );
		}
		asort( $rank );
		return array_keys( $rank );
	}
}
