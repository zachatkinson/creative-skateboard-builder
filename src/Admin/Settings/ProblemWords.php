<?php
/**
 * What the Settings tab's save refused, in words.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Settings;

use CreativeBranding\SkateboardBuilder\Domain\Kit\BuildTerms;
use CreativeBranding\SkateboardBuilder\Service\RouteTerms;
use CreativeBranding\SkateboardBuilder\Service\SettingsEditor;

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
			SettingsEditor::ATTRIBUTE_LONG    => __( 'The attribute\'s name is too long. Use 190 characters or fewer.', 'creative-skateboard-builder' ),
			SettingsEditor::SPEC_UNKNOWN      => __( 'Choose a spec from the list.', 'creative-skateboard-builder' ),
			SettingsEditor::UNIT_UNKNOWN      => __( 'Choose a unit from the list.', 'creative-skateboard-builder' ),
			SettingsEditor::UNIT_NOT_MEASURE  => __( 'This spec is not a length, so it has no unit. Set the unit to the spec\'s own.', 'creative-skateboard-builder' ),
			SettingsEditor::DUPLICATE         => __( 'This attribute already feeds this spec on a line above. Clear one of the two.', 'creative-skateboard-builder' ),
			SettingsEditor::TOO_MANY          => __( 'The mapping holds 50 lines at most. Clear some lines.', 'creative-skateboard-builder' ),
			SettingsEditor::ORDER_INVALID     => __( 'Put each source in one place: first, second and third.', 'creative-skateboard-builder' ),
			SettingsEditor::DISCOUNT_INVALID  => __( 'Enter a percentage below 100 with up to two decimals, or 0 for none.', 'creative-skateboard-builder' ),
			SettingsEditor::COUPONS_INVALID   => __( 'Choose where the coupon applies from the list.', 'creative-skateboard-builder' ),
			SettingsEditor::ORDER_UNKNOWN     => __( 'Choose the Recommended order from the list.', 'creative-skateboard-builder' ),
			/* translators: 1: the least the limit may be, such as 10. 2: the most it may be, such as 6000. */
			SettingsEditor::RATE_INVALID      => sprintf( __( 'Enter a whole number from %1$d to %2$d.', 'creative-skateboard-builder' ), RouteTerms::RATE_MIN, RouteTerms::RATE_MAX ),
			SettingsEditor::HEADER_INVALID    => __( 'Enter the header\'s name alone, such as X-Forwarded-For: letters, digits and hyphens, starting with a letter, 64 characters at most.', 'creative-skateboard-builder' ),
			SettingsEditor::FEE_INVALID       => __( 'Enter an amount with up to four decimals, or 0 for none.', 'creative-skateboard-builder' ),
			SettingsEditor::LEAD_TIME_LONG    => __( 'The lead time is too long. Use 200 characters or fewer.', 'creative-skateboard-builder' ),
			SettingsEditor::RETURNS_LONG      => __( 'The returns notice is too long. Use 1,000 characters or fewer.', 'creative-skateboard-builder' ),
		);
		return $words[ $code ] ?? $code;
	}
}
