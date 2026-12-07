<?php
/**
 * `Words\FindingWords`, kept at its 1.7.0 name.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\Words;

use CreativeBranding\SkateboardBuilder\Domain\Rule\Finding;
use CreativeBranding\SkateboardBuilder\Domain\Rule\MessageCode;
use CreativeBranding\SkateboardBuilder\Words\FindingWords as Moved;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `Words\FindingWords` at the name 1.7.0 gave it.
 *
 * @since 1.7.0
 *
 * @deprecated 1.8.0 Use `Words\FindingWords` (SPEC-12, D-2001). It stays, each method asking the moved class,
 *             for 1.7.0's callers (`tests/Fixtures/previous-release/reaches.json`): a request that began on
 *             1.7.0 can still reach it while the files are replaced (D-208). 1.10.0 removes it.
 */
final class FindingWords {

	/**
	 * `Words\FindingWords::short()`.
	 *
	 * @since 1.0.0
	 * @api 1.7.0's classes reach it (reaches.json, D-2001).
	 *
	 * @param Finding $finding The finding.
	 */
	public static function short( Finding $finding ): string {
		return Moved::short( $finding );
	}

	/**
	 * `Words\FindingWords::riserLead()`.
	 *
	 * @since 1.0.0
	 * @api 1.7.0's classes reach it (reaches.json, D-2001).
	 *
	 * @param Finding $finding The finding.
	 */
	public static function riserLead( Finding $finding ): string {
		return Moved::riserLead( $finding );
	}

	/**
	 * `Words\FindingWords::finding()`.
	 *
	 * @since 0.4.0
	 * @api 1.7.0's classes reach it (reaches.json, D-2001).
	 *
	 * @param Finding $finding The finding.
	 */
	public static function finding( Finding $finding ): string {
		return Moved::finding( $finding );
	}

	/**
	 * `Words\FindingWords::hidden()`.
	 *
	 * @since 0.4.0
	 * @api 1.7.0's classes reach it (reaches.json, D-2001).
	 *
	 * @param MessageCode $code  The reason.
	 * @param int         $count How many.
	 */
	public static function hidden( MessageCode $code, int $count ): string {
		return Moved::hidden( $code, $count );
	}
}
