<?php
/**
 * A number that is no whole one in its range.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Settings;

use CreativeBranding\SkateboardBuilder\Words\PlainNumber;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The problem with a setting that is not a whole number in its range, which the shop's rate, each graphics term and
 * each print term share: each wrote it (the 1.11.0 release audit's D-11, D-3565). A class of its own, as the previous
 * release ships its readers (docs/STANDARDS.md: Members across an update).
 *
 * @since 1.11.0
 */
final class WholeNumberWords {

	/**
	 * The problem.
	 *
	 * @since 1.11.0
	 *
	 * @param int $least The least it may be.
	 * @param int $most  The most it may be.
	 */
	public static function problem( int $least, int $most ): string {
		/* translators: 1: the least the number may be, such as 1. 2: the most it may be, such as 6000. */
		return sprintf( __( 'Type a whole number from %1$s to %2$s.', 'creative-skateboard-builder' ), PlainNumber::of( $least ), PlainNumber::of( $most ) );
	}
}
