<?php
/**
 * Typing values that arrive as mixed.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Hook arguments, stored options and filter results arrive untyped. These turn them into the type the code needs,
 * with a safe value for anything else, so a plugin passing the wrong thing to a hook cannot break a request.
 */
final class Cast {

	/**
	 * An integer; anything not numeric is the fallback.
	 *
	 * @since 0.1.0
	 *
	 * @param mixed $value    Value.
	 * @param int   $fallback Fallback.
	 */
	public static function int( mixed $value, int $fallback = 0 ): int {
		return is_numeric( $value ) ? (int) $value : $fallback;
	}

	/**
	 * A string; arrays, objects and null are the fallback.
	 *
	 * @since 0.1.0
	 *
	 * @param mixed  $value    Value.
	 * @param string $fallback Fallback.
	 */
	public static function str( mixed $value, string $fallback = '' ): string {
		return is_scalar( $value ) ? (string) $value : $fallback;
	}

	/**
	 * A float from a number or numeric string, else the fallback.
	 *
	 * @since 0.1.0
	 *
	 * @param mixed $value    Value.
	 * @param float $fallback When the value is not numeric.
	 */
	public static function float( mixed $value, float $fallback = 0.0 ): float {
		return is_numeric( $value ) ? (float) $value : $fallback;
	}

	/**
	 * A boolean: true, 1, '1', 'yes', 'true' and 'on' are true; everything else false.
	 *
	 * @since 0.1.0
	 *
	 * @param mixed $value Value.
	 */
	public static function bool( mixed $value ): bool {
		if ( is_bool( $value ) ) {
			return $value;
		}
		if ( is_int( $value ) ) {
			return 1 === $value;
		}
		return is_string( $value ) && in_array( strtolower( trim( $value ) ), array( '1', 'yes', 'true', 'on' ), true );
	}

	/**
	 * A list of integers from an array (non-numeric members dropped); anything else is empty.
	 *
	 * @since 0.1.0
	 *
	 * @param mixed $value Value.
	 * @return int[]
	 */
	public static function ints( mixed $value ): array {
		$out = array();
		foreach ( is_array( $value ) ? $value : array() as $item ) {
			if ( is_numeric( $item ) ) {
				$out[] = (int) $item;
			}
		}
		return $out;
	}

	/**
	 * A list of strings from an array (non-scalar members dropped); anything else is empty.
	 *
	 * @since 0.1.0
	 *
	 * @param mixed $value Value.
	 * @return list<string>
	 */
	public static function strings( mixed $value ): array {
		$out = array();
		foreach ( is_array( $value ) ? $value : array() as $item ) {
			if ( is_scalar( $item ) ) {
				$out[] = (string) $item;
			}
		}
		return $out;
	}

	/**
	 * A product's or a post's ID: a positive whole number, or a string of its digits with no leading zero, no sign and
	 * nothing after it (`\z`, not `$`, which allows a trailing newline); anything else is 0 (S2-14). Up to 18 digits,
	 * so the number always fits.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed $value Value.
	 * @return int The ID, or 0.
	 */
	public static function id( mixed $value ): int {
		if ( is_int( $value ) ) {
			return max( 0, $value );
		}
		return is_string( $value ) && 1 === preg_match( '/\A[1-9][0-9]{0,17}\z/', $value ) ? (int) $value : 0;
	}

	/**
	 * An array keyed by strings (other keys dropped); anything else is empty.
	 *
	 * @since 0.1.0
	 *
	 * @param mixed $value Value.
	 * @return array<string, mixed>
	 */
	public static function map( mixed $value ): array {
		$out = array();
		foreach ( is_array( $value ) ? $value : array() as $key => $item ) {
			if ( is_string( $key ) ) {
				$out[ $key ] = $item;
			}
		}
		return $out;
	}

	/**
	 * An array's values, in order and renumbered, as a list is read; anything else is empty. A list read through
	 * map() is empty, since a list's keys are numbers.
	 *
	 * @since 0.6.0
	 *
	 * @param mixed $value Value.
	 * @return list<mixed>
	 */
	public static function items( mixed $value ): array {
		return is_array( $value ) ? array_values( $value ) : array();
	}
}
