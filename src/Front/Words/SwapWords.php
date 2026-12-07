<?php
/**
 * `Words\SwapWords`, kept at its 1.7.0 name.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\Words;

use CreativeBranding\SkateboardBuilder\Words\SwapWords as Moved;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `Words\SwapWords` at the name 1.7.0 gave it.
 *
 * @since 1.7.0
 *
 * @deprecated 1.8.0 Use `Words\SwapWords` (SPEC-12, D-2001). It stays, each method asking the moved class,
 *             for 1.7.0's callers (`tests/Fixtures/previous-release/reaches.json`): a request that began on
 *             1.7.0 can still reach it while the files are replaced (D-208). 1.11.0 removes it.
 */
final class SwapWords {

	/**
	 * `Words\SwapWords::swap()`.
	 *
	 * @since 1.3.0
	 * @api 1.7.0's classes reach it (reaches.json, D-2001).
	 *
	 * @param string $kind   `board`, `less` or `better`.
	 * @param string $name   The part it swaps in, for a slot's.
	 * @param int    $change The total's change in minor units: below 0 for less.
	 * @param string $amount The change with no sign, as the shop writes prices.
	 */
	public static function swap( string $kind, string $name, int $change, string $amount ): string {
		return Moved::swap( $kind, $name, $change, $amount );
	}

	/**
	 * `Words\SwapWords::swapped()`.
	 *
	 * @since 1.3.0
	 * @api 1.7.0's classes reach it (reaches.json, D-2001).
	 *
	 * @param list<string> $labels The slots' labels.
	 */
	public static function swapped( array $labels ): string {
		return Moved::swapped( $labels );
	}
}
