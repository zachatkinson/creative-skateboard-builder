<?php
/**
 * A notice after a product's save that leads to a refused field.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin;

use WC_Admin_Meta_Boxes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Puts a sentence in WooCommerce's notices after a product's save, as a link to the field it is about, which the
 * screen's script opens and moves focus to: the one markup and escaping the Build tab and Part specs share, where each
 * wrote its own (the 1.13.0 release audit's ADM-5, D-3896). A class of its own, as `RefusalPlaces` and `RefusalNotice`
 * are 1.12.0's (D-1351).
 *
 * @since 1.13.0
 */
final class FieldNotice {

	/**
	 * Adds the notice.
	 *
	 * @since 1.13.0
	 *
	 * @param string $field The field's ID, without its `#`.
	 * @param string $text  The sentence, plain text.
	 */
	public static function add( string $field, string $text ): void {
		// WooCommerce prints its notices through wp_kses_post(), and what was typed is in these.
		WC_Admin_Meta_Boxes::add_error( sprintf( '<a href="#%s">%s</a>', esc_attr( $field ), esc_html( $text ) ) );
	}
}
