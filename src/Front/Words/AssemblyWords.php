<?php
/**
 * `Words\AssemblyWords`, kept at its 1.7.0 name.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\Words;

use CreativeBranding\SkateboardBuilder\Words\AssemblyWords as Moved;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `Words\AssemblyWords` at the name 1.7.0 gave it.
 *
 * @since 1.7.0
 *
 * @deprecated 1.8.0 Use `Words\AssemblyWords` (SPEC-12, D-2001). It stays, each method asking the moved class,
 *             for 1.7.0's callers (`tests/Fixtures/previous-release/reaches.json`): a request that began on
 *             1.7.0 can still reach it while the files are replaced (D-208). 1.10.0 removes it.
 */
final class AssemblyWords {

	/**
	 * `Words\AssemblyWords::said()`.
	 *
	 * @since 1.7.0
	 * @api 1.7.0's classes reach it (reaches.json, D-2001).
	 *
	 * @param string $lead The time, in the owner's words.
	 */
	public static function said( string $lead ): string {
		return Moved::said( $lead );
	}
}
