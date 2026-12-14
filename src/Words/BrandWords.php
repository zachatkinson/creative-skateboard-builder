<?php
/**
 * The brand facet's name.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The one home of the brand facet's legend, which the step's filters and the shelf's chips both show (the 1.11.0
 * audit's ALL-D-5, D-3407).
 *
 * @since 1.11.0
 */
final class BrandWords {

	/**
	 * The legend of the brand facet: "Brand".
	 *
	 * @since 1.11.0
	 */
	public static function legend(): string {
		return __( 'Brand', 'creative-skateboard-builder' );
	}
}
