<?php
/**
 * The statuses of what a shop has.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Every post status but the bin's and an auto-draft's, which WordPress made and nobody saved: what a shop has (D-2770).
 * `DeckFilter`, `WooWheelPacks` and `WooKitMeta` each wrote the list (the 1.14.0 whole read's SRV-50); a class of its
 * own, as those are earlier releases' (D-1351).
 *
 * @since 1.14.0
 */
final class LiveStatuses {

	/**
	 * The statuses left out.
	 *
	 * @since 1.14.0
	 */
	public const array LEFT_OUT = array( 'trash', 'auto-draft' );

	/**
	 * The statuses, by name.
	 *
	 * @since 1.14.0
	 *
	 * @return list<string>
	 */
	public static function of(): array {
		return array_values( array_diff( array_keys( get_post_stati() ), self::LEFT_OUT ) );
	}
}
