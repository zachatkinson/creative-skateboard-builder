<?php
/**
 * A posted list, as each reader takes it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A field posted as a list, unslashed, or none where it was not sent or is not a list. `isset`, `is_array` and
 * `wp_unslash` were written at each reader (the 1.14.0 audit's SRV-85, D-4161), as `Posted::text()` holds the text's
 * (D-3571). Each value is still the reader's to sanitise.
 *
 * @since 1.14.0
 */
final class PostedList {

	/**
	 * The list.
	 *
	 * @since 1.14.0
	 *
	 * @param string $field The field's name.
	 * @return array<mixed>|null
	 */
	public static function of( string $field ): ?array {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- A reader: each caller checks its form's nonce, or WooCommerce did before the hook that asks.
		// phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each value is sanitised by the reader that takes it.
		$sent = isset( $_POST[ $field ] ) && is_array( $_POST[ $field ] ) ? wp_unslash( $_POST[ $field ] ) : null;
		// phpcs:enable
		return is_array( $sent ) ? $sent : null;
	}

	/**
	 * A field asked for as a list in the address, unslashed, or none where it was not sent or is not a list: the
	 * storefront's compare reads it (SRV-85).
	 *
	 * @since 1.14.0
	 *
	 * @param string $field The field's name.
	 * @return array<mixed>|null
	 */
	public static function asked( string $field ): ?array {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- A reader of a GET view that changes nothing.
		// phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each value is sanitised by the reader that takes it.
		$sent = isset( $_GET[ $field ] ) && is_array( $_GET[ $field ] ) ? wp_unslash( $_GET[ $field ] ) : null;
		// phpcs:enable
		return is_array( $sent ) ? $sent : null;
	}
}
