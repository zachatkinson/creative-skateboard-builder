<?php
/**
 * Whether an order line is the kit line of a build sold assembled.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A refused deck's build waits where its kit line says the build is assembled: `RefusedDeckBuild` and
 * `RefusedDeckRest` each wrote the reading (the 1.14.0 whole read's SRV-70). A class of its own, as those are earlier
 * releases' (D-1351).
 *
 * @since 1.14.0
 */
final class AssembledKitLine {

	/**
	 * Whether it is.
	 *
	 * @since 1.14.0
	 *
	 * @param array{kit: bool, assembled: bool} $line The line: whether it is a build's kit line, and for a kit line
	 *                                                whether its snapshot says the build is assembled.
	 */
	public static function is( array $line ): bool {
		return $line['kit'] && $line['assembled'];
	}
}
