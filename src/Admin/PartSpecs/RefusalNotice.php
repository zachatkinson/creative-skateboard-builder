<?php
/**
 * The notice that says a part's save refused a value.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\PartSpecs;

use CreativeBranding\SkateboardBuilder\Admin\PartlySaved;
use WC_Admin_Meta_Boxes;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Says in WooCommerce's notices that a part's save refused a value, as a link to its field, which the screen's script
 * opens and moves focus to. A variation's row is loaded later and numbered by its place on the page, so its notice
 * names the variation and leads to it. The specs and the Layer image say theirs alike (the 1.6.0 cohesion review's
 * §1.2, D-1180).
 *
 * @since 1.7.0
 */
final class RefusalNotice {

	/**
	 * Say that the save refused a value.
	 *
	 * @since 1.7.0
	 *
	 * @param WC_Product $product The product or variation saved.
	 * @param string     $key     The field's key, as `Inputs::id()` takes it.
	 * @param string     $words   What was not saved, a sentence.
	 */
	public static function tell( WC_Product $product, string $key, string $words ): void {
		$field = Inputs::product()->id( $key );
		if ( $product->is_type( 'variation' ) ) {
			/* translators: 1: a variation's ID. 2: a sentence saying what was not saved. */
			$words = sprintf( __( 'Variation #%1$s: %2$s', 'creative-skateboard-builder' ), (string) $product->get_id(), $words );
			$field = PanelPlaces::variation( $product->get_id() );
		}
		PartlySaved::mark();
		// WooCommerce prints its notices through wp_kses_post(), and what was typed is in this one.
		WC_Admin_Meta_Boxes::add_error( sprintf( '<a href="#%s">%s</a>', esc_attr( $field ), esc_html( $words ) ) );
	}
}
