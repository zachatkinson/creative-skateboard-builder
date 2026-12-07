<?php
/**
 * `Words\CardWords`, kept at its 1.7.0 name.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\Words;

use CreativeBranding\SkateboardBuilder\Words\CardWords as Moved;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `Words\CardWords` at the name 1.7.0 gave it.
 *
 * @since 1.7.0
 *
 * @deprecated 1.8.0 Use `Words\CardWords` (SPEC-12, D-2001). It stays, each method asking the moved class,
 *             for 1.7.0's callers (`tests/Fixtures/previous-release/reaches.json`): a request that began on
 *             1.7.0 can still reach it while the files are replaced (D-208). 1.11.0 removes it.
 */
final class CardWords {

	/**
	 * `Words\CardWords::also()`.
	 *
	 * @since 1.0.0
	 * @api 1.7.0's classes reach it (reaches.json, D-2001).
	 *
	 * @param list<string> $sizes The other sizes, as a person reads them, in order.
	 */
	public static function also( array $sizes ): string {
		return Moved::also( $sizes );
	}

	/**
	 * `Words\CardWords::only()`.
	 *
	 * @since 1.1.0
	 * @api 1.7.0's classes reach it (reaches.json, D-2001).
	 *
	 * @param string $size The size, as a person reads it, or empty.
	 */
	public static function only( string $size ): string {
		return Moved::only( $size );
	}

	/**
	 * `Words\CardWords::pickedFor()`.
	 *
	 * @since 1.3.0
	 * @api 1.7.0's classes reach it (reaches.json, D-2001).
	 *
	 * @param list<string> $names The ready builds' names, as the shopper reads them on their tiles, in the kit's order.
	 */
	public static function pickedFor( array $names ): string {
		return Moved::pickedFor( $names );
	}

	/**
	 * `Words\CardWords::rating()`.
	 *
	 * @since 1.3.0
	 * @api 1.7.0's classes reach it (reaches.json, D-2001).
	 *
	 * @param float $average The average rating, 0 to 5, as WooCommerce keeps it.
	 * @param int   $count   How many reviews it is the average of.
	 */
	public static function rating( float $average, int $count ): string {
		return Moved::rating( $average, $count );
	}

	/**
	 * `Words\CardWords::score()`.
	 *
	 * @since 1.3.0
	 * @api 1.7.0's classes reach it (reaches.json, D-2001).
	 *
	 * @param float $average The average rating, 0 to 5, as WooCommerce keeps it.
	 * @param int   $count   How many reviews it is the average of.
	 */
	public static function score( float $average, int $count ): string {
		return Moved::score( $average, $count );
	}
}
