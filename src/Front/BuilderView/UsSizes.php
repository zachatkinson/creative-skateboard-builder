<?php
/**
 * Whether a size guide's shoe sizes are the plugin's, which are US sizes.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SizeGuide;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The plugin's rows are US sizes; a shop's own say which sizes they are in their own words. Three places word a shoe
 * size's label by it, each in its own words (the 1.13.0 whole read's F5-2). A class of its own, as `SizeGuide` shipped
 * (D-1351).
 *
 * @since 1.13.0
 */
final class UsSizes {

	/**
	 * Whether the guide's shoe sizes are the plugin's, and so US sizes: a guide with no rows of the shop's, or none.
	 *
	 * @since 1.13.0
	 *
	 * @param SizeGuide|null $guide The kit's size guide, or none.
	 */
	public static function of( ?SizeGuide $guide ): bool {
		return null === $guide?->rows;
	}
}
