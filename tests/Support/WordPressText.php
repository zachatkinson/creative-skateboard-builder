<?php
/**
 * WordPress's text functions, as the unit suite's shims run them.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

/**
 * What `esc_html()`, `esc_attr()`, `wp_strip_all_tags()` and `sanitize_text_field()` do in WordPress 7.1
 * (wp-includes/formatting.php: `esc_html` 4751, `_wp_specialchars` 945, `wp_check_invalid_utf8` 1127,
 * `wp_strip_all_tags` 5608, `_sanitize_text_fields` 5716, `wp_pre_kses_less_than` 5271), with no WordPress loaded:
 * text that is not UTF-8 is nothing, an entity already written is not written again, and a script's or a style's
 * body goes with its tags. `tests/Support/wp-shims.php` answers through it, and `TextShimsTest` in the integration
 * suite holds each to WordPress's own answer (the 1.6.0 audit's S13-13). One difference is left: WordPress also
 * rewrites a malformed entity's digits (`wp_kses_normalize_entities()`), which no string the plugin escapes holds.
 */
final class WordPressText {

	/**
	 * Text escaped for HTML: `esc_html()` and `esc_attr()` alike.
	 *
	 * @param string $text The text.
	 */
	public static function escaped( string $text ): string {
		return self::utf8( $text ) ? htmlspecialchars( $text, ENT_QUOTES, 'UTF-8', false ) : '';
	}

	/**
	 * Markup as a post may hold it, so far as a test can see: `wp_kses_post()`'s taking out of a script or a style with
	 * its body (as WordPress 7.2 does), of a frame's and an embed's tags, of an object's attributes (a post keeps the tag
	 * and its `data` only for a PDF in the uploads, `_wp_kses_allow_pdf_objects()`, which no test makes), of every `on…` attribute, and of a
	 * `javascript:` address's protocol (the 1.11.0 release audit's ALL-K2-21). Its limit: any other tag a post does not allow (a form, say) is
	 * kept, where WordPress takes it out; TextShimsTest holds the cases it answers to WordPress's own.
	 *
	 * @param string $html The markup.
	 */
	public static function posted( string $html ): string {
		$html = (string) preg_replace( '#<(script|style)\b[^>]*>.*?</\1\s*>#si', '', $html );
		$html = (string) preg_replace( '#</?(script|style|iframe|embed)\b[^>]*>#i', '', $html );
		$html = (string) preg_replace( '#<object\b[^>]*>#i', '<object>', $html );
		$html = (string) preg_replace( '#\s+on[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)#i', '', $html );
		return (string) preg_replace( '#((?:href|src)\s*=\s*["\']?)\s*javascript:#i', '$1', $html );
	}

	/**
	 * Text with its tags taken out, and a script's or a style's body with them: `wp_strip_all_tags()`.
	 *
	 * @param string $text   The text.
	 * @param bool   $breaks Whether each run of white space becomes one space.
	 */
	public static function stripped( string $text, bool $breaks = false ): string {
		$text = strip_tags( (string) preg_replace( '@<(script|style)[^>]*?>.*?</\\1>@si', '', $text ) );
		return trim( $breaks ? (string) preg_replace( '/[\r\n\t ]+/', ' ', $text ) : $text );
	}

	/**
	 * Text as `sanitize_text_field()` leaves it: tags out, a lone `<` kept as `&lt;`, white space one space, and
	 * percent-encoded octets out.
	 *
	 * @param string $text The text.
	 */
	public static function sanitized( string $text ): string {
		$text = self::utf8( $text ) ? $text : '';
		if ( str_contains( $text, '<' ) ) {
			$text = (string) preg_replace_callback(
				'%<[^>]*?((?=<)|>|$)%',
				static fn( array $found ): string => str_contains( $found[0], '>' ) ? $found[0] : self::escaped( $found[0] ),
				$text
			);
			$text = str_replace( "<\n", "&lt;\n", self::stripped( $text ) );
		}
		$text  = trim( (string) preg_replace( '/[\r\n\t ]+/', ' ', $text ) );
		$found = false;
		while ( 1 === preg_match( '/%[a-f0-9]{2}/i', $text, $octet ) ) {
			$text  = str_replace( $octet[0], '', $text );
			$found = true;
		}
		return $found ? trim( (string) preg_replace( '/ +/', ' ', $text ) ) : $text;
	}

	/**
	 * Whether text is UTF-8.
	 *
	 * @param string $text The text.
	 */
	private static function utf8( string $text ): bool {
		return 1 === preg_match( '//u', $text );
	}
}
