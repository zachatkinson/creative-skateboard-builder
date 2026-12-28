<?php
/**
 * The sizing chart's own words, as the deck step's modal says them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The words of the sizing chart that "I don't know" opens on the deck step (#420, D-4124): its heading and its Close.
 * A class of its own, as `WidthHelpWords` shipped in 1.13.0 and gains no method (D-1351).
 *
 * @since 1.14.0
 */
final class SizingWords {

	/**
	 * The chart's heading, which names the dialog.
	 *
	 * @since 1.14.0
	 */
	public static function heading(): string {
		return __( 'Help me pick a width', 'creative-skateboard-builder' );
	}

	/**
	 * Its Close, back to the widths.
	 *
	 * @since 1.14.0
	 */
	public static function close(): string {
		return __( 'Close', 'creative-skateboard-builder' );
	}
}
