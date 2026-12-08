<?php
/**
 * Whether the user may edit a part.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Check;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A part is edited through the product that owns it (`Owners::of()`), so whether the user may change a part is
 * whether they may edit that product. The Part specs panel's save and the Catalogue check's Offer each asked it (the
 * 1.9.0 release audit's COH-B2-14, D-2339). A class of its own, as `Owners` shipped in 1.7.0 (D-1612).
 *
 * @since 1.9.0
 */
final class PartEditing {

	/**
	 * Whether the user may edit the part.
	 *
	 * @since 1.9.0
	 *
	 * @param \WC_Product $product The part.
	 */
	public static function allowed( \WC_Product $product ): bool {
		return current_user_can( 'edit_post', Owners::of( $product ) );
	}
}
