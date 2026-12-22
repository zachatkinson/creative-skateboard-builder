<?php
/**
 * What the Settings tab's save refused, in words.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Settings;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicSettings;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Assembly;
use CreativeBranding\SkateboardBuilder\Domain\Spec\AttributeMap;
use CreativeBranding\SkateboardBuilder\Service\RouteTerms;
use CreativeBranding\SkateboardBuilder\Service\SettingsEditor;
use CreativeBranding\SkateboardBuilder\Words\PlainNumber;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The sentence for each of `SettingsEditor`'s problems, as the field it is on shows it.
 *
 * @since 1.7.0 From 0.3.0 to 1.6.0, `SettingsPage::problem()`.
 */
final class ProblemWords {

	/**
	 * The words for a problem's code; the code itself for one this does not know.
	 *
	 * @since 1.7.0
	 *
	 * @param string $code The code.
	 */
	public static function of( string $code ): string {
		$words = array(
			SettingsEditor::ATTRIBUTE_MISSING => __( 'Choose the attribute this spec is read from, or clear the line.', 'creative-skateboard-builder' ),
			SettingsEditor::SPEC_MISSING      => __( 'Choose the spec this attribute feeds, or clear the line.', 'creative-skateboard-builder' ),
			/* translators: %s: the most characters an attribute's name may have, such as 190. */
			SettingsEditor::ATTRIBUTE_LONG    => sprintf( _n( 'The attribute\'s name is too long. Use %s character or fewer.', 'The attribute\'s name is too long. Use %s characters or fewer.', AttributeMap::MAX_NAME, 'creative-skateboard-builder' ), PlainNumber::of( AttributeMap::MAX_NAME ) ),
			SettingsEditor::SPEC_UNKNOWN      => __( 'Choose a spec from the list.', 'creative-skateboard-builder' ),
			SettingsEditor::UNIT_UNKNOWN      => __( 'Choose a unit from the list.', 'creative-skateboard-builder' ),
			SettingsEditor::UNIT_NOT_MEASURE  => __( 'This spec is not a length, so it has no unit. Set the unit to the spec\'s own.', 'creative-skateboard-builder' ),
			SettingsEditor::DUPLICATE         => __( 'This attribute already feeds this spec on a line above. Clear one of the two.', 'creative-skateboard-builder' ),
			/* translators: %s: the most lines the mapping holds, such as 50. */
			SettingsEditor::TOO_MANY          => sprintf( __( 'The mapping holds %s lines at most. Clear some lines.', 'creative-skateboard-builder' ), PlainNumber::of( SettingsEditor::MAX_LINES ) ),
			SettingsEditor::ORDER_INVALID     => __( 'Put each source in one place: first, second and third.', 'creative-skateboard-builder' ),
			SettingsEditor::DISCOUNT_INVALID  => __( 'Type a percentage below 100 with up to two decimals, or 0 for none.', 'creative-skateboard-builder' ),
			SettingsEditor::COUPONS_INVALID   => __( 'Choose where the coupon applies from the list.', 'creative-skateboard-builder' ),
			SettingsEditor::ORDER_UNKNOWN     => __( 'Choose the Recommended order from the list.', 'creative-skateboard-builder' ),
			SettingsEditor::RATE_INVALID      => WholeNumberWords::problem( RouteTerms::RATE_MIN, RouteTerms::RATE_MAX ),
			/* translators: %s: the most characters a header's name may have, such as 64. */
			SettingsEditor::HEADER_INVALID    => sprintf( _n( 'Type the header\'s name alone, such as X-Forwarded-For: letters, digits and hyphens, starting with a letter, %s character at most.', 'Type the header\'s name alone, such as X-Forwarded-For: letters, digits and hyphens, starting with a letter, %s characters at most.', HeaderName::LONGEST, 'creative-skateboard-builder' ), PlainNumber::of( HeaderName::LONGEST ) ),
			SettingsEditor::FEE_INVALID       => __( 'Type an amount with up to four decimals, or 0 for none.', 'creative-skateboard-builder' ),
			/* translators: %s: the most characters the assembly time may have, such as 200. */
			SettingsEditor::LEAD_TIME_LONG    => sprintf( __( 'The assembly time is too long. Use %s characters or fewer.', 'creative-skateboard-builder' ), PlainNumber::of( Assembly::MAX_LEAD_TIME ) ),
			/* translators: %s: the most characters the returns notice may have, such as 1,000. */
			SettingsEditor::RETURNS_LONG      => sprintf( __( 'The returns notice is too long. Use %s characters or fewer.', 'creative-skateboard-builder' ), PlainNumber::of( Assembly::MAX_RETURNS_NOTICE ) ),
		);
		if ( isset( $words[ $code ] ) ) {
			return $words[ $code ];
		}
		return self::graphic( $code ) ?? PrintTermFields::problem( $code ) ?? $code;
	}

	/**
	 * The words for a graphics' setting out of its range (1.9.0, D-2112), or null for another code.
	 *
	 * @param string $code The code.
	 */
	private static function graphic( string $code ): ?string {
		$range = GraphicSettings::rangeOf( $code );
		return null === $range ? null : WholeNumberWords::problem( $range[0], $range[1] );
	}
}
