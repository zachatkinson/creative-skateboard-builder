<?php
/**
 * What the Build tab posted.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What the Build tab posted, each value as plain text (the cohesion review's C-91, D-1227). A class of its own, as
 * 1.6.0's `Save` has no such method (D-1351).
 *
 * @since 1.7.0
 */
final class PostedTab {

	/**
	 * Fields that take more than one line.
	 */
	private const array LINES = array( 'help', 'returns_notice' );

	/**
	 * What the tab posted, each value as plain text, or null where it posted nothing (the cohesion review's C-91,
	 * D-1227).
	 *
	 * @since 1.7.0 From `BuildTab::save()` (0.4.0).
	 *
	 * @return array<mixed>|null
	 */
	public static function read(): ?array {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce checks woocommerce_meta_nonce before it fires the hook that saves (includes/admin/class-wc-admin-meta-boxes.php:228).
		// phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each value is sanitised in clean().
		return isset( $_POST[ BuildTab::FIELD ] ) && is_array( $_POST[ BuildTab::FIELD ] ) ? self::each( wp_unslash( $_POST[ BuildTab::FIELD ] ) ) : null;
		// phpcs:enable
	}

	/**
	 * What was sent, each value as plain text. A field that takes lines keeps them.
	 *
	 * @param array<mixed> $values What was sent, unslashed.
	 * @return array<mixed>
	 */
	private static function each( array $values ): array {
		$cleaned = array();
		foreach ( $values as $key => $inner ) {
			$cleaned[ $key ] = self::clean( $inner, in_array( $key, self::LINES, true ) );
		}
		return $cleaned;
	}

	/**
	 * A value sent, as plain text, or a list of them.
	 *
	 * @param mixed $value What was sent, unslashed.
	 * @param bool  $lines Whether the value may hold more than one line.
	 * @return array<mixed>|string
	 */
	private static function clean( mixed $value, bool $lines ): array|string {
		if ( is_array( $value ) ) {
			return self::each( $value );
		}
		if ( ! is_string( $value ) ) {
			return '';
		}
		return $lines ? sanitize_textarea_field( $value ) : sanitize_text_field( $value );
	}
}
