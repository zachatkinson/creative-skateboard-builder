<?php
/**
 * A number as the language writes it, for a sink that draws text.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A number as the language writes it, its separators as characters. WordPress keeps French's thousands separator as
 * the entity `&nbsp;` (`wp-includes/class-wp-locale.php`), which a sink that draws text shows as written: WP-CLI, Site
 * Health's headings, an email's text, the admin kit's JSON, the builder's words the store writes with `textContent`.
 * Each asks here for the number. A page that writes HTML keeps `number_format_i18n()`, whose entity it reads (the 1.12.0
 * release audit's I18N-2 to I18N-6, D-3742).
 *
 * @since 1.12.0
 */
final class PlainNumber {

	/**
	 * The number, its separators the language's, a thousands separator of `&nbsp;` as the no-break space itself.
	 *
	 * @since 1.12.0
	 *
	 * @param int|float $number   The number.
	 * @param int       $decimals How many decimals.
	 */
	public static function of( int|float $number, int $decimals = 0 ): string {
		return self::plain( number_format_i18n( $number, $decimals ) );
	}

	/**
	 * Words WordPress formatted a number into, their entities as characters: a heading made with `number_format_i18n()`.
	 *
	 * @since 1.12.0
	 *
	 * @param string $words The words.
	 */
	public static function plain( string $words ): string {
		return html_entity_decode( $words, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	}
}
