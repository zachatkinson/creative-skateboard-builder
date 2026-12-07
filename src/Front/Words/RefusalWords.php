<?php
/**
 * `Words\RefusalWords`, kept at its 1.7.0 name.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\Words;

use CreativeBranding\SkateboardBuilder\Domain\Fit\Problem;
use CreativeBranding\SkateboardBuilder\Service\CartRefusal;
use CreativeBranding\SkateboardBuilder\Words\RefusalWords as Moved;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `Words\RefusalWords` at the name 1.7.0 gave it.
 *
 * @since 1.7.0
 *
 * @deprecated 1.8.0 Use `Words\RefusalWords` (SPEC-12, D-2001). It stays, each method asking the moved class,
 *             for 1.7.0's callers (`tests/Fixtures/previous-release/reaches.json`): a request that began on
 *             1.7.0 can still reach it while the files are replaced (D-208). 1.11.0 removes it.
 */
final class RefusalWords {

	/**
	 * `Words\RefusalWords::refusal()`.
	 *
	 * @since 0.5.0
	 * @api 1.7.0's classes reach it (reaches.json, D-2001).
	 *
	 * @param CartRefusal $refusal The refusal.
	 */
	public static function refusal( CartRefusal $refusal ): string {
		return Moved::refusal( $refusal );
	}

	/**
	 * `Words\RefusalWords::problem()`.
	 *
	 * @since 0.4.0
	 * @api 1.7.0's classes reach it (reaches.json, D-2001).
	 *
	 * @param Problem $problem The problem.
	 * @param string  $label   The slot's label, or its key as sent where the kit has no such slot.
	 */
	public static function problem( Problem $problem, string $label ): string {
		return Moved::problem( $problem, $label );
	}

	/**
	 * `Words\RefusalWords::named()`.
	 *
	 * @since 0.6.0
	 * @api 1.7.0's classes reach it (reaches.json, D-2001).
	 *
	 * @param Problem $problem The problem.
	 * @param string  $label   The slot's label, such as Wheels.
	 * @param string  $name    The part's name, or empty.
	 */
	public static function named( Problem $problem, string $label, string $name ): string {
		return Moved::named( $problem, $label, $name );
	}
}
