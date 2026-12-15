<?php
/**
 * A field of the request's address.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads one field of the address's query, unslashed and cleaned, or empty where the address carries none or carries a
 * list: as text, as a key or as a whole number. Ten places wrote the line, as `Posted` reads the posted form's (the
 * 1.11.0 release audit's after-fixes N-2, D-3621). The caller checks the nonce where the read changes anything, or
 * reads the nonce through it; a field that only chooses what is shown needs none.
 *
 * @since 1.11.0
 */
final class Queried {

	/**
	 * The field's text.
	 *
	 * @since 1.11.0
	 *
	 * @param string $field The field's name.
	 */
	public static function text( string $field ): string {
		$sent = self::sent( $field );
		return null === $sent ? '' : sanitize_text_field( $sent );
	}

	/**
	 * The field as a key: lower case letters, digits, dashes and underscores.
	 *
	 * @since 1.11.0
	 *
	 * @param string $field The field's name.
	 */
	public static function key( string $field ): string {
		$sent = self::sent( $field );
		return null === $sent ? '' : sanitize_key( $sent );
	}

	/**
	 * The field as a whole number, 0 or more.
	 *
	 * @since 1.11.0
	 *
	 * @param string $field The field's name.
	 */
	public static function number( string $field ): int {
		$sent = self::sent( $field );
		return null === $sent ? 0 : absint( $sent );
	}

	/**
	 * The field as sent, unslashed, or null where the address carries none or a list.
	 *
	 * @param string $field The field's name.
	 */
	private static function sent( string $field ): ?string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- A reader: each caller checks the nonce where the read changes anything, and each public method cleans what this returns.
		return isset( $_GET[ $field ] ) && is_string( $_GET[ $field ] ) ? wp_unslash( $_GET[ $field ] ) : null;
	}
}
