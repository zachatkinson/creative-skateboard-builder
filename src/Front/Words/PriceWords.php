<?php
/**
 * `Words\PriceWords`, kept at its 1.7.0 name.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\Words;

use CreativeBranding\SkateboardBuilder\Words\PriceWords as Moved;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `Words\PriceWords` at the name 1.7.0 gave it.
 *
 * @since 1.7.0
 *
 * @deprecated 1.8.0 Use `Words\PriceWords` (SPEC-12, D-2001). It stays, each method asking the moved class,
 *             for 1.7.0's callers (`tests/Fixtures/previous-release/reaches.json`): a request that began on
 *             1.7.0 can still reach it while the files are replaced (D-208). 1.11.0 removes it.
 */
final class PriceWords {

	/**
	 * `Words\PriceWords::delta()`.
	 *
	 * @since 0.6.0
	 * @api 1.7.0's classes reach it (reaches.json, D-2001).
	 *
	 * @param string $kind   Which: `more`, `less`, `free` or `included`. Anything else has no words.
	 * @param string $amount How much, without a sign, as the shop writes money.
	 */
	public static function delta( string $kind, string $amount ): string {
		return Moved::delta( $kind, $amount );
	}

	/**
	 * `Words\PriceWords::change()`.
	 *
	 * @since 1.0.0
	 * @api 1.7.0's classes reach it (reaches.json, D-2001).
	 *
	 * @param string $kind   `more`, `less`, `free` or `included`; any other kind says nothing.
	 * @param string $amount The change as an amount of money, without a sign.
	 */
	public static function change( string $kind, string $amount ): string {
		return Moved::change( $kind, $amount );
	}
}
