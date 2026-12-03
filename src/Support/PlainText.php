<?php
/**
 * Plain text from WordPress's markup.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Turns what WordPress or WooCommerce wrote as markup, a title, a term's name or a price, into the plain text the
 * edge escapes: its tags stripped and its entities written out (C-106).
 *
 * @since 1.7.0
 */
final class PlainText {

	/**
	 * The text, plain.
	 *
	 * @since 1.7.0
	 *
	 * @param string $markup What WordPress or WooCommerce wrote.
	 */
	public static function of( string $markup ): string {
		return html_entity_decode( wp_strip_all_tags( $markup ), ENT_QUOTES, 'UTF-8' );
	}
}
