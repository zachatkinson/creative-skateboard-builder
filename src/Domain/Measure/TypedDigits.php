<?php
/**
 * Whether what was typed is a whole number of so many digits at most.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Measure;

use function preg_match;

/**
 * A whole number as typed: digits alone, one at least and no more than the field's cap, so a number too long to be
 * one is never read as one. `SettingsEditor`, `KitEditor\SlotsDocument`, `Admin\Settings\CardSummaries` and
 * `Domain\Graphic\TypedWhole` each wrote the pattern with a cap of its own (the 1.14.0 whole read's SRV-33). In the
 * domain, so every layer reaches it; a class of its own, as those are earlier releases' (D-1351).
 *
 * @since 1.14.0
 */
final class TypedDigits {

	/**
	 * Whether it is.
	 *
	 * @since 1.14.0
	 *
	 * @param string $typed What was typed.
	 * @param int    $most  The most digits it may have.
	 */
	public static function are( string $typed, int $most ): bool {
		return 1 === preg_match( '/\A\d{1,' . $most . '}\z/', $typed );
	}
}
