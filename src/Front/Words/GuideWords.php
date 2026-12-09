<?php
/**
 * `Words\GuideWords`, kept at its 1.7.0 name.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\Words;

use CreativeBranding\SkateboardBuilder\Domain\Guide\RidingStyle;
use CreativeBranding\SkateboardBuilder\Domain\Guide\Span;
use CreativeBranding\SkateboardBuilder\Domain\Guide\Tier;
use CreativeBranding\SkateboardBuilder\Words\GuideWords as Moved;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `Words\GuideWords` at the name 1.7.0 gave it.
 *
 * @since 1.7.0
 *
 * @deprecated 1.8.0 Use `Words\GuideWords` (SPEC-12, D-2001). It stays, each method asking the moved class,
 *             for 1.7.0's callers (`tests/Fixtures/previous-release/reaches.json`): a request that began on
 *             1.7.0 can still reach it while the files are replaced (D-208). 1.10.0 removes it.
 */
final class GuideWords {

	/**
	 * `Words\GuideWords::style()`.
	 *
	 * @since 1.3.0
	 * @api 1.7.0's classes reach it (reaches.json, D-2001).
	 *
	 * @param RidingStyle $style The style.
	 */
	public static function style( RidingStyle $style ): string {
		return Moved::style( $style );
	}

	/**
	 * `Words\GuideWords::wheelsFor()`.
	 *
	 * @since 1.3.0
	 * @api 1.7.0's classes reach it (reaches.json, D-2001).
	 *
	 * @param RidingStyle $style The style.
	 * @param Span        $span  The sizes.
	 */
	public static function wheelsFor( RidingStyle $style, Span $span ): string {
		return Moved::wheelsFor( $style, $span );
	}

	/**
	 * `Words\GuideWords::tier()`.
	 *
	 * @since 1.3.0
	 * @api 1.7.0's classes reach it (reaches.json, D-2001).
	 *
	 * @param Tier $tier The tier.
	 */
	public static function tier( Tier $tier ): string {
		return Moved::tier( $tier );
	}

	/**
	 * `Words\GuideWords::tierLine()`.
	 *
	 * @since 1.3.0
	 * @api 1.7.0's classes reach it (reaches.json, D-2001).
	 *
	 * @param Tier $tier The tier.
	 */
	public static function tierLine( Tier $tier ): string {
		return Moved::tierLine( $tier );
	}
}
