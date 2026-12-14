<?php
/**
 * The name of the option that holds an order's graphic line while staff decide it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `cbuild_refusing_<order>_<line>`: a Unix time on the Clock, not autoloaded, which the repository takes and lets go
 * and uninstall deletes by its prefix (D-2691, D-2830). A class of its own, so 1.9.0's `Options` gains no member
 * (D-1351).
 *
 * @since 1.10.0
 */
final class ReviewLockKey {

	/**
	 * Every hold's name begins with it.
	 *
	 * @since 1.10.0
	 */
	public const PREFIX = 'cbuild_refusing_';

	/**
	 * The option that holds a line.
	 *
	 * @since 1.10.0
	 *
	 * @param int $order The order's ID.
	 * @param int $item  The line's ID.
	 */
	public static function of( int $order, int $item ): string {
		return self::PREFIX . $order . '_' . $item;
	}
}
