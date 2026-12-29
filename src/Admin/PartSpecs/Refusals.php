<?php
/**
 * What a part's last save refused, kept for its fields.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\PartSpecs;

use CreativeBranding\SkateboardBuilder\Admin\Form\Errors;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What a part's last save refused, by field, kept for the person who sent it until the panel is next drawn, where
 * the admin kit shows each on its field, then let go (D-621).
 *
 * What is kept and read is PartRefusals', by the part's ID (TEST-1, D-2141).
 *
 * @since 1.7.0 From 1.5.0 to 1.6.0, part of `PartSpecsPanel`.
 */
final class Refusals {

	/**
	 * Keep what a save refused, or let go of what an earlier one did where this one refused nothing.
	 *
	 * @since 1.7.0
	 * @api 1.12.0's part screen called it. 1.13.0's asks `PartRefusals` by the product's ID, but 1.13.0's container
	 *      still lists it (`tests/Fixtures/previous-release/services.json`), since its code calls a `keep()` on another
	 *      object (`tools/upgrade/calls.php`, D-1271), and `PreviousContainerTest` holds that list (D-208). It goes in
	 *      1.15.0 if 1.14.0's list no longer names it (the 1.13.0 release audit's ADM-13, D-3899).
	 *
	 * @param WC_Product            $product The product or variation saved.
	 * @param array<string, string> $refused Each refusal, by the field it is on.
	 */
	public static function keep( WC_Product $product, array $refused ): void {
		PartRefusals::keep( $product->get_id(), $refused );
	}

	/**
	 * What the part's last save refused, by field, once.
	 *
	 * @since 1.7.0
	 * @api 1.12.0's part screen called it. 1.13.0's asks `PartRefusals` by the product's ID, but 1.13.0's container
	 *      still lists it (`tests/Fixtures/previous-release/services.json`), since its code calls a `taken()` on another
	 *      object (`tools/upgrade/calls.php`, D-1271), and `PreviousContainerTest` holds that list (D-208). It goes in
	 *      1.15.0 if 1.14.0's list no longer names it (the 1.13.0 release audit's ADM-13, D-3899).
	 *
	 * @param WC_Product $product The product or variation.
	 */
	public static function taken( WC_Product $product ): Errors {
		return PartRefusals::taken( $product->get_id() );
	}
}
