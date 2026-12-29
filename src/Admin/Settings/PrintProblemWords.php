<?php
/**
 * What a problem with a print setting says.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Settings;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintSettings;
use CreativeBranding\SkateboardBuilder\Words\PlainNumber;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What a problem with one of the print settings says, which `PrintTermFields` wrote beside the terms it describes (the
 * 1.14.0 audit's ADM-408).
 *
 * @since 1.14.0
 */
final class PrintProblemWords {

	/**
	 * What a problem with one of these settings says, or null for another code.
	 *
	 * @since 1.14.0 From `PrintTermFields::problem()` (1.10.0).
	 *
	 * @param string $code The problem's code.
	 */
	public static function of( string $code ): ?string {
		foreach ( PrintSettings::WHOLE as $key => [ $least, $most ] ) {
			if ( $key . PrintSettings::INVALID === $code ) {
				return WholeNumberWords::problem( $least, $most );
			}
		}
		foreach ( array_keys( PrintSettings::CHOICES ) as $key ) {
			if ( $key . PrintSettings::INVALID === $code ) {
				return __( 'Choose one from the list.', 'creative-skateboard-builder' );
			}
		}
		return match ( $code ) {
			/* translators: 1: the most the bleed may be, such as 0.5. 2: an example bleed in inches, such as 0.125. */
			PrintSettings::BLEED_KEY . PrintSettings::INVALID   => sprintf( __( 'Type the bleed in inches, from 0 to %1$s, with up to three decimals, such as %2$s.', 'creative-skateboard-builder' ), self::most(), self::example() ),
			/* translators: 1: the most reasons, such as 10. 2: the most characters in a reason, such as 200. */
			PrintSettings::REASONS_KEY . PrintSettings::INVALID => sprintf( __( 'Type up to %1$s reasons, one a line, each %2$s characters or fewer.', 'creative-skateboard-builder' ), PlainNumber::of( PrintSettings::REASONS_MOST ), PlainNumber::of( PrintSettings::REASON_LONGEST ) ),
			default                                             => null,
		};
	}

	/**
	 * The bleed's example, an eighth of an inch, as the language writes it: French writes 0,125, which the field takes
	 * (the 1.12.0 walkthrough, D-3732). The bleed's term says it too.
	 *
	 * @since 1.14.0
	 */
	public static function example(): string {
		return PlainNumber::of( 0.125, 3 );
	}

	/**
	 * The most a bleed may be, half an inch, as the language writes it. The bleed's term says it too.
	 *
	 * @since 1.14.0
	 */
	public static function most(): string {
		return PlainNumber::of( 0.5, 1 );
	}
}
