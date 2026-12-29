<?php
/**
 * What the Settings tab's shut cards say they hold.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Settings;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab\AssemblyShown;
use CreativeBranding\SkateboardBuilder\Domain\Kit\AssemblyChoice;
use CreativeBranding\SkateboardBuilder\Domain\Measure\TypedDigits;
use CreativeBranding\SkateboardBuilder\Words\PlainNumber;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A shut card says what it holds in words with their units (the walkthrough of M15, finding 10; D-1175).
 *
 * @since 1.7.0 From 1.7.0's first split, `Settings\Said`.
 */
final class CardSummaries {

	/**
	 * What New kits holds: the fee, and whether assembly is chosen at the start, as the Build tab's Assembly card says
	 * a kit's (the 1.9.0 release audit's COH-B-1, D-2331).
	 *
	 * @since 1.7.0
	 *
	 * @param string $fee        The fee, as shown.
	 * @param string $default_on Whether assembly is chosen at the start, as shown: "1" where it is.
	 */
	public static function kits( string $fee, string $default_on ): string {
		return AssemblyShown::summary( $fee, AssemblyChoice::Shopper->value, '1' === $default_on );
	}

	/**
	 * What Advanced: visitor requests holds: the limit, with its unit.
	 *
	 * @since 1.7.0
	 *
	 * @param string $rate The limit, as shown.
	 */
	public static function requests( string $rate ): string {
		if ( ! TypedDigits::are( $rate, 9 ) ) {
			return $rate;
		}
		return sprintf(
			/* translators: %s: how many requests one address may make in a minute, such as 120. */
			_n( '%s request a minute from one address', '%s requests a minute from one address', (int) $rate, 'creative-skateboard-builder' ),
			PlainNumber::of( (int) $rate )
		);
	}
}
