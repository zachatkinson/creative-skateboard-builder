<?php
/**
 * What the Build tab posted.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab;
use CreativeBranding\SkateboardBuilder\Support\PostedList;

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
	 * Fields that take more than one line: a slot's help, and the assembly fields described as a textarea (the 1.14.0
	 * audit's ADM-211).
	 *
	 * @return list<string>
	 */
	private static function lines(): array {
		$assembly = array_keys( array_filter( AssemblyFields::all(), static fn( array $field ): bool => 'textarea' === $field['type'] ) );
		return array_merge( array( 'help' ), $assembly );
	}

	/**
	 * What the tab posted, each value as plain text, or null where it posted nothing (the cohesion review's C-91,
	 * D-1227).
	 *
	 * @since 1.7.0 From `BuildTab::save()` (0.4.0).
	 *
	 * @return array<mixed>|null
	 */
	public static function read(): ?array {
		// WooCommerce checks woocommerce_meta_nonce before it fires the hook that saves (includes/admin/class-wc-admin-meta-boxes.php:228); each value is sanitised in clean().
		$sent = PostedList::of( BuildTab::FIELD );
		return null === $sent ? null : self::each( $sent );
	}

	/**
	 * What was sent, each value as plain text. A field that takes lines keeps them.
	 *
	 * @param array<mixed> $values What was sent, unslashed.
	 * @return array<mixed>
	 */
	private static function each( array $values ): array {
		$cleaned = array();
		$lines   = self::lines();
		foreach ( $values as $key => $inner ) {
			$cleaned[ $key ] = self::clean( $inner, in_array( $key, $lines, true ) );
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
