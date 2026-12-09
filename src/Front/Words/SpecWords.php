<?php
/**
 * `Words\SpecWords`, kept at its 1.7.0 name.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\Words;

use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use CreativeBranding\SkateboardBuilder\Words\SpecWords as Moved;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `Words\SpecWords` at the name 1.7.0 gave it.
 *
 * @since 1.7.0
 *
 * @deprecated 1.8.0 Use `Words\SpecWords` (SPEC-12, D-2001). It stays, each method asking the moved class,
 *             for 1.7.0's callers (`tests/Fixtures/previous-release/reaches.json`): a request that began on
 *             1.7.0 can still reach it while the files are replaced (D-208). 1.10.0 removes it.
 */
final class SpecWords {

	/**
	 * `Words\SpecWords::spec()`.
	 *
	 * @since 1.7.0
	 * @api 1.7.0's classes reach it (reaches.json, D-2001).
	 *
	 * @param SpecKey $key The spec.
	 */
	public static function spec( SpecKey $key ): string {
		return Moved::spec( $key );
	}

	/**
	 * `Words\SpecWords::choice()`.
	 *
	 * @since 1.7.0
	 * @api 1.7.0's classes reach it (reaches.json, D-2001).
	 *
	 * @param string $choice The choice, as stored.
	 */
	public static function choice( string $choice ): string {
		return Moved::choice( $choice );
	}
}
