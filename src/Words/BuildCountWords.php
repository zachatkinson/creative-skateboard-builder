<?php
/**
 * A build's place among its kit's builds in the cart, in words.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * "Complete skateboard (1 of 2)" in a held build's notice, and "1 of 2" on its line in the cart (#388, D-3845).
 *
 * @since 1.13.0
 */
final class BuildCountWords {

	/**
	 * The kit's name with the build's place, where the cart holds more than one build of the kit; else the name alone.
	 *
	 * @since 1.13.0
	 *
	 * @param string $name  The kit's name.
	 * @param int    $place The build's place among them, from 1.
	 * @param int    $of    How many builds of the kit the cart holds.
	 */
	public static function named( string $name, int $place, int $of ): string {
		/* translators: 1: a kit's name, such as Complete skateboard; 2: which of its builds in the cart this is, such as 1; 3: how many there are, such as 2. */
		return $of > 1 ? sprintf( __( '%1$s (%2$s of %3$s)', 'creative-skateboard-builder' ), $name, PlainNumber::of( $place ), PlainNumber::of( $of ) ) : $name;
	}

	/**
	 * The build's place on its line in the cart, under `KitLineData`'s label, Build.
	 *
	 * @since 1.13.0
	 *
	 * @param int $place The build's place among them, from 1.
	 * @param int $of    How many builds of the kit the cart holds.
	 */
	public static function place( int $place, int $of ): string {
		/* translators: 1: which of a kit's builds in the cart this is, such as 1; 2: how many there are, such as 2. */
		return sprintf( __( '%1$s of %2$s', 'creative-skateboard-builder' ), PlainNumber::of( $place ), PlainNumber::of( $of ) );
	}
}
