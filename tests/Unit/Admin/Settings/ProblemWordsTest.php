<?php
/**
 * Settings' refusals name each field as the screen labels it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Settings;

use CreativeBranding\SkateboardBuilder\Admin\Settings\ProblemWords;
use CreativeBranding\SkateboardBuilder\Service\SettingsEditor;
use PHPUnit\Framework\TestCase;

/**
 * The 1.7.0 audit's DOCS-12 (D-1797): 1.7.0 labels the field "Assembly time" (S11-20), and its refusal still said
 * "The lead time is too long."
 */
final class ProblemWordsTest extends TestCase {

	public function test_a_graphics_setting_out_of_its_range_says_its_own_range(): void {
		self::assertSame( 'Type a whole number from 1 to 50.', ProblemWords::of( 'graphic_megabytes_invalid' ) );
		self::assertSame( 'Type a whole number from 1 to 100.', ProblemWords::of( 'graphic_megapixels_invalid' ) );
		self::assertSame( 'Type a whole number from 1 to 20.', ProblemWords::of( 'graphic_count_invalid' ) );
		self::assertSame( 'Type a whole number from 1 to 365.', ProblemWords::of( 'graphic_unordered_days_invalid' ) );
		self::assertSame( 'Type a whole number from 1 to 3,650.', ProblemWords::of( 'graphic_ordered_days_invalid' ) );
	}

	public function test_a_long_assembly_time_is_refused_by_the_name_its_field_has(): void {
		self::assertSame( 'The assembly time is too long. Use 200 characters or fewer.', ProblemWords::of( SettingsEditor::LEAD_TIME_LONG ) );
	}

	/**
	 * The 1.7.0 mutation run on #218: each problem the settings' editor finds is said in words, on the field it is on;
	 * none is shown as its code.
	 */
	public function test_each_problem_the_settings_editor_finds_is_said_in_words(): void {
		// Each code by its own sentence, not merely a sentence other than its code (the 1.11.0 release audit's ALL-K3-9).
		$sentences = array(
			SettingsEditor::ATTRIBUTE_MISSING => 'Choose the attribute this spec is read from, or clear the line.',
			SettingsEditor::SPEC_MISSING      => 'Choose the spec this attribute feeds, or clear the line.',
			SettingsEditor::ATTRIBUTE_LONG    => 'The attribute\'s name is too long. Use 190 characters or fewer.',
			SettingsEditor::SPEC_UNKNOWN      => 'Choose a spec from the list.',
			SettingsEditor::UNIT_UNKNOWN      => 'Choose a unit from the list.',
			SettingsEditor::UNIT_NOT_MEASURE  => 'This spec is not a length, so it has no unit. Set the unit to the spec\'s own.',
			SettingsEditor::DUPLICATE         => 'This attribute already feeds this spec on a line above. Clear one of the two.',
			SettingsEditor::TOO_MANY          => 'The mapping holds 50 lines at most. Clear some lines.',
			SettingsEditor::ORDER_INVALID     => 'Put each source in one place: first, second and third.',
			SettingsEditor::DISCOUNT_INVALID  => 'Type a percentage below 100 with up to two decimals, or 0 for none.',
			SettingsEditor::COUPONS_INVALID   => 'Choose where the coupon applies from the list.',
			SettingsEditor::ORDER_UNKNOWN     => 'Choose the Recommended order from the list.',
			SettingsEditor::RATE_INVALID      => 'Type a whole number from 10 to 6,000.',
			SettingsEditor::HEADER_INVALID    => 'Type the header\'s name alone, such as X-Forwarded-For: letters, digits and hyphens, starting with a letter, 64 characters at most.',
			SettingsEditor::FEE_INVALID       => 'Type an amount with up to four decimals, or 0 for none.',
			SettingsEditor::LEAD_TIME_LONG    => 'The assembly time is too long. Use 200 characters or fewer.',
			SettingsEditor::RETURNS_LONG      => 'The returns notice is too long. Use 1,000 characters or fewer.',
		);
		foreach ( $sentences as $code => $sentence ) {
			self::assertSame( $sentence, ProblemWords::of( $code ), $code );
		}
		self::assertCount( count( $sentences ), array_unique( $sentences ), 'each its own' );
		self::assertSame( 'cbuild_unheard_of', ProblemWords::of( 'cbuild_unheard_of' ), 'a code it does not know is said as it is' );
	}

	// The 1.8.0 release audit's UX-13 (D-2024): the settings' refusals say "type", as every other field's do.
	public function test_a_value_to_type_is_asked_for_as_typed(): void {
		self::assertSame( 'Type a percentage below 100 with up to two decimals, or 0 for none.', ProblemWords::of( SettingsEditor::DISCOUNT_INVALID ) );
		self::assertSame( 'Type a whole number from 10 to 6,000.', ProblemWords::of( SettingsEditor::RATE_INVALID ) );
		self::assertSame( 'Type the header\'s name alone, such as X-Forwarded-For: letters, digits and hyphens, starting with a letter, 64 characters at most.', ProblemWords::of( SettingsEditor::HEADER_INVALID ) );
		self::assertSame( 'Type an amount with up to four decimals, or 0 for none.', ProblemWords::of( SettingsEditor::FEE_INVALID ) );
	}
}
