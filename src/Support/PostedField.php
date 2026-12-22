<?php
/**
 * A key or a whole number a form posted.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Finds one field of the posted form, unslashed, for `FieldValue` to read as a key or a whole number, empty or 0 where
 * the form sent none or sent a list: `Posted` reads its text, as `Queried` reads the address's three ways. Seven places
 * wrote the line (the 1.13.0 whole read's W4-8, D-3980). A new class, since `Posted` is 1.11.0's (D-1351). The caller
 * checks the form's nonce; this reads.
 *
 * @since 1.13.0
 */
final class PostedField {

	/**
	 * The field, to read as a key or a number.
	 *
	 * @since 1.13.0
	 *
	 * @param string $field The field's name.
	 */
	public static function of( string $field ): FieldValue {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- A reader: each caller checks its form's nonce, and FieldValue cleans what this finds.
		return new FieldValue( isset( $_POST[ $field ] ) && is_string( $_POST[ $field ] ) ? wp_unslash( $_POST[ $field ] ) : null );
	}
}
