<?php
/**
 * `Words\RangeWords`, kept at its 1.7.0 name.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use CreativeBranding\SkateboardBuilder\Words\RangeWords as Moved;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `Words\RangeWords` at the name 1.7.0 gave it.
 *
 * @since 1.7.0
 *
 * @deprecated 1.8.0 Use `Words\RangeWords` (SPEC-12, D-2001). It stays, asking the moved class, for 1.7.0's
 *             callers (`tests/Fixtures/previous-release/reaches.json`): a request that began on 1.7.0 can still
 *             reach it while the files are replaced (D-208). 1.11.0 removes it.
 */
final class RangeWords {

	/**
	 * `Words\RangeWords::of()`.
	 *
	 * @since 1.7.0
	 * @api 1.7.0's classes reach it (reaches.json, D-2001).
	 *
	 * @param string $from The smaller, as a person reads it.
	 * @param string $to   The larger.
	 */
	public static function of( string $from, string $to ): string {
		return Moved::of( $from, $to );
	}
}
