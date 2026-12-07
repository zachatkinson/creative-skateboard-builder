<?php
/**
 * A build's notes as an order's email prints them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The lead time and returns notice EmailNotes says under an order's table, written for a plain or an HTML email.
 * EmailNotes reads the order through WooCommerce, so this is unit tested apart from it (TEST-1, D-2141).
 *
 * @since 1.9.0 Until 1.8.0, part of `EmailNotes::after()`.
 */
final class EmailNotesText {

	/**
	 * The notes as an email prints them: plain text, which EmailNotes passes through wp_kses(), or a paragraph each,
	 * escaped; nothing where there are none.
	 *
	 * @since 1.9.0
	 *
	 * @param list<string> $said  The notes.
	 * @param bool         $plain Whether the email is plain text.
	 */
	public static function of( array $said, bool $plain ): string {
		if ( array() === $said ) {
			return '';
		}
		if ( $plain ) {
			return "\n" . implode( "\n\n", $said ) . "\n\n";
		}
		$html = '<div class="cbuild-email-notes" style="margin-bottom:40px">';
		foreach ( $said as $text ) {
			$html .= '<p>' . esc_html( $text ) . '</p>';
		}
		return $html . '</div>';
	}
}
