<?php
/**
 * The line a shop that offers no shopper's graphic sees.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Said on the settings' Shoppers' own graphics and printing cards while no deck takes a graphic and none is stored
 * (D-2770).
 *
 * @since 1.10.0
 */
final class NoGraphicDeckWords {

	/**
	 * The line.
	 *
	 * @since 1.10.0
	 */
	public static function line(): string {
		return __( 'No deck takes a shopper\'s own graphic yet. Tick Takes your own graphic in a blank deck\'s Part specs to offer one.', 'creative-skateboard-builder' );
	}
}
