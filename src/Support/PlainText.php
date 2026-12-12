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
		// HTML5's names, a superset of HTML 4's: the titles and the banner decoded with them, the rest without, two
		// flag sets for one job (the 1.10.0 audit's ALL-E10, D-2984).
		return html_entity_decode( wp_strip_all_tags( $markup ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	}
}
