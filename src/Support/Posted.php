<?php
/**
 * A text field a form posted.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads one text field of the posted form, unslashed and cleaned, or empty where the form sent none or sent a list:
 * five places wrote the line (the 1.11.0 release audit's D-6, D-3571). The caller checks the form's nonce; this reads.
 *
 * @since 1.11.0
 */
final class Posted {

	/**
	 * The field's text.
	 *
	 * @since 1.11.0
	 *
	 * @param string $field The field's name.
	 */
	public static function text( string $field ): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- A reader: each caller checks its form's nonce, or reads the nonce itself.
		return isset( $_POST[ $field ] ) && is_string( $_POST[ $field ] ) ? sanitize_text_field( wp_unslash( $_POST[ $field ] ) ) : '';
	}
}
