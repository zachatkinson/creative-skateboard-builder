<?php
/**
 * A spec and its value as a person reads them, from a key that may name no spec.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin;

use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A spec and its value as a person reads them, from the key a finding or an import's column holds, which may name no
 * spec. A class of its own, as 1.6.0's `Labels` has no such methods (D-1351).
 *
 * @since 1.7.0
 */
final class SpecByName {

	/**
	 * A spec's name as a person reads it, from its key; a key that names no spec is shown as it is (the cohesion
	 * review's C-56).
	 *
	 * @since 1.7.0
	 *
	 * @param string $name The spec's key.
	 */
	public static function label( string $name ): string {
		$key = SpecKey::tryFrom( $name );
		return null === $key ? $name : Labels::spec( $key );
	}

	/**
	 * A value as a person reads it, from its spec's key; the value of a key that names no spec is shown as it is.
	 *
	 * @since 1.7.0
	 *
	 * @param string $name The spec's key.
	 * @param string $text The value, as the index writes it.
	 */
	public static function value( string $name, string $text ): string {
		$key = SpecKey::tryFrom( $name );
		return null === $key ? $text : Labels::value( $key, $text );
	}
}
