<?php
/**
 * What the assembly fields show and what their shut card says, for the Build tab and the Settings tab alike.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Domain\Kit\AssemblyChoice;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SettingsDocumentKeys;
use CreativeBranding\SkateboardBuilder\Service\AssemblyFields as ServiceFields;
use CreativeBranding\SkateboardBuilder\Service\AssemblyKeys;
use CreativeBranding\SkateboardBuilder\Support\PlainText;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The Build tab's Assembly card and the Settings tab's New kits card show the same fields: a kit's assembly document,
 * and a new kit's. Each value they show and the words their shut card says are worked out here once, as the fields
 * are described once in `AssemblyFields` (the 1.9.0 release audit's COH-B2-1 and COH-B-1, D-2331). A class of its own,
 * as `AssemblyFields` and `CardSummaries` shipped in 1.8.0 take no new member (D-1612).
 *
 * @since 1.9.0
 */
final class AssemblyShown {

	/**
	 * The longest a fee may be typed, on either tab.
	 *
	 * @since 1.9.0
	 */
	public const int FEE_LENGTH = 14;

	/**
	 * What each assembly field shows, by its name in `AssemblyFields::all()`: a decimal with the shop's separator, a
	 * box ticked as "1".
	 *
	 * @since 1.9.0
	 *
	 * @param array<mixed> $assembly The assembly document.
	 * @param array<mixed> $settings The kit's settings document; a new kit's terms have none.
	 * @return array{assembly: string, default_on: string, fee: string, lead_time: string, lead_days: string, returns_notice: string}
	 */
	public static function values( array $assembly, array $settings ): array {
		return array(
			'assembly'       => self::decides( $settings ),
			'default_on'     => Cards::ticked( $assembly[ AssemblyKeys::DEFAULT_ON ] ?? false ),
			'fee'            => Cards::measure( $assembly[ AssemblyKeys::FEE ] ?? '' ),
			'lead_time'      => Cards::text( $assembly, AssemblyKeys::LEAD_TIME ),
			'lead_days'      => Cards::text( $settings, SettingsDocumentKeys::LEAD_DAYS ),
			'returns_notice' => Cards::text( $assembly, AssemblyKeys::RETURNS_NOTICE ),
		);
	}

	/**
	 * Who decides assembly as the settings say it (1.5.0, B6, D-651): the shopper where they say nothing or something
	 * else.
	 *
	 * @since 1.9.0
	 *
	 * @param array<mixed> $settings The kit's settings document.
	 */
	public static function decides( array $settings ): string {
		$decides = $settings['assembly'] ?? null;
		$choice  = is_string( $decides ) ? AssemblyChoice::tryFrom( $decides ) : null;
		return ( $choice ?? AssemblyChoice::Shopper )->value;
	}

	/**
	 * What the shut card says of assembly: who decides it, and its fee in the shop's currency, or as typed where it
	 * is no number.
	 *
	 * @since 1.9.0
	 *
	 * @param string $fee        The fee, as its field shows it.
	 * @param string $decides    Who decides assembly.
	 * @param bool   $default_on Whether a build starts with assembly chosen.
	 */
	public static function summary( string $fee, string $decides, bool $default_on ): string {
		// Read as both editors read an amount, so nothing typed is none (the whole-codebase audit's W1-3, D-3899).
		$plain = ServiceFields::decimal( $fee, wc_get_price_decimal_separator() );
		$price = is_numeric( $plain ) ? PlainText::of( wc_price( (float) $plain ) ) : $fee;
		return match ( true ) {
			AssemblyChoice::Never->value === $decides  => __( 'Never assembled', 'creative-skateboard-builder' ),
			/* translators: %s: the assembly fee, such as $15.00. */
			AssemblyChoice::Always->value === $decides => sprintf( __( 'Always assembled, %s fee', 'creative-skateboard-builder' ), $price ),
			/* translators: %s: the assembly fee, such as $15.00. */
			$default_on                                => sprintf( __( 'Chosen at the start, %s fee', 'creative-skateboard-builder' ), $price ),
			/* translators: %s: the assembly fee, such as $15.00. */
			default                                    => sprintf( __( '%s fee', 'creative-skateboard-builder' ), $price ),
		};
	}
}
