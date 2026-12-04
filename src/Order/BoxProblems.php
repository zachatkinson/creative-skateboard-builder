<?php
/**
 * What the order's Build box lists as no longer matching.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The order's problems, then each build's, in one list. `BuildBox` gives it to the box's template, and the template
 * asks it itself where the caller is 1.6.0's `BuildBox`, which gave none (D-1611).
 *
 * @since 1.7.0
 */
final class BoxProblems {

	/**
	 * The box's problems.
	 *
	 * @since 1.7.0
	 *
	 * @param array{problems: list<string>, builds: list<array{problems: list<string>}>} $view What the box shows.
	 * @return list<string>
	 */
	public static function of( array $view ): array {
		return array_merge( $view['problems'], ...array_column( $view['builds'], 'problems' ) );
	}
}
