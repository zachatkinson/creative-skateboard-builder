<?php
/**
 * PrintTermFields.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Settings;

use CreativeBranding\SkateboardBuilder\Admin\Settings\Cards;
use CreativeBranding\SkateboardBuilder\Admin\Settings\PrintProblemWords;
use CreativeBranding\SkateboardBuilder\Admin\Settings\PrintSummary;
use CreativeBranding\SkateboardBuilder\Admin\Settings\PrintTermFields;
use CreativeBranding\SkateboardBuilder\Admin\Settings\ProblemWords;
use CreativeBranding\SkateboardBuilder\Admin\Settings\Terms;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintSettings;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Unit;
use CreativeBranding\SkateboardBuilder\Service\UnitSigns;
use PHPUnit\Framework\TestCase;

/**
 * A3's settings (D-2200) are a card of their own after Shoppers' own graphics, each described as `Terms` describes a
 * term, with its problem in words.
 */
final class PrintTermFieldsTest extends TestCase {

	protected function setUp(): void {
		unset( $GLOBALS['cbuild_test_translated'] );
	}

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_translated'] );
	}

	/**
	 * ALL-K3-3 (the 1.11.0 release audit): the bleed's sign is the one every measure's field shows, translated in
	 * its context, not a bare "in" a translator can't tell from the word.
	 */
	public function test_the_bleeds_sign_is_the_inch_every_field_shows(): void {
		$GLOBALS['cbuild_test_translated'] = array( 'inches, in the label of a field' => array( 'in' => 'po' ) );
		self::assertSame( 'po', UnitSigns::sign( Unit::Inch ) );
		self::assertSame( UnitSigns::sign( Unit::Inch ), Terms::described()['graphic_print_bleed']['unit'] ?? null );
	}

	public function test_the_card_holds_the_seven_after_the_graphics(): void {
		$cards = Cards::all();
		self::assertSame( array( 'specs', 'pricing', 'kits', 'switches', 'graphics', 'printing', 'requests' ), array_keys( $cards ) );
		self::assertSame( 'Proofs, approval and printing', $cards['printing']['title'] );
		self::assertSame( array( 'graphic_print_dpi', 'graphic_least_dpi', 'graphic_lead_days', 'graphic_white', 'graphic_print_type', 'graphic_print_bleed', 'graphic_refusals' ), $cards['printing']['terms'] );
		self::assertSame( 'printing', PrintTermFields::CARD );
	}

	public function test_each_is_described_with_its_control_range_and_unit(): void {
		$described = Terms::described();
		self::assertSame(
			array(
				'label' => 'Print resolution',
				'type'  => 'text',
				'note'  => 'The pixels an inch of the print file, as the print supplier asks. A whole number from 150 to 600.',
				'help'  => 'The pixels an inch of the print file, as the print supplier asks.',
				'max'   => 3,
				'min'   => 150,
				'most'  => 600,
				'mode'  => 'numeric',
				'unit'  => 'DPI',
			),
			$described['graphic_print_dpi']
		);
		self::assertSame( array( 3, 0, 120, 'days' ), array( $described['graphic_lead_days']['max'], $described['graphic_lead_days']['min'], $described['graphic_lead_days']['most'], $described['graphic_lead_days']['unit'] ) );
		self::assertStringEndsWith( 'A whole number from 0 to 120.', $described['graphic_lead_days']['note'] );
		self::assertSame( array( 'wood' => 'Shows the wood', 'white' => 'Prints white' ), $described['graphic_white']['options'] ?? null );
		self::assertSame( array( 'png' => 'PNG', 'jpeg' => 'JPEG' ), $described['graphic_print_type']['options'] ?? null );
		self::assertArrayNotHasKey( 'graphic_print_colour', $described, 'sRGB only (D-2503)' );
		self::assertStringContainsString( 'in sRGB with its colour profile', $described['graphic_print_type']['note'] );
		self::assertSame( array( 'select', 'select' ), array( $described['graphic_white']['type'], $described['graphic_print_type']['type'] ) );
		self::assertSame( array( 'text', 5, 'decimal', 'in' ), array( $described['graphic_print_bleed']['type'], $described['graphic_print_bleed']['max'], $described['graphic_print_bleed']['mode'], $described['graphic_print_bleed']['unit'] ) );
		$longest = PrintSettings::REASONS_MOST * PrintSettings::REASON_LONGEST + PrintSettings::REASONS_MOST - 1;
		self::assertSame( array( 'textarea', $longest ), array( $described['graphic_refusals']['type'], $described['graphic_refusals']['max'] ), 'the most lines, each the longest, and their breaks' );
		$schema = json_decode( (string) file_get_contents( __DIR__ . '/../../../../schema/settings.json' ), true );
		self::assertSame( $longest, $schema['properties']['graphic_refusals']['maxLength'] ?? null, 'and the schema takes as many (ALL-R-2)' );
		foreach ( $described as $name => $term ) {
			self::assertLessThanOrEqual( 140, mb_strlen( $term['help'] ), $name . '\'s help' );
		}
	}

	// Cowork's 1.10.0 review, #353 (D-3274): the reasons fall back to the plugin's three, which the screen never showed,
	// so a shop adding a fourth had to find them elsewhere to keep them.
	public function test_the_reasons_show_the_plugins_three_that_an_empty_field_keeps(): void {
		$three = array(
			'The graphic uses art you don\'t own or have permission to print.',
			'The graphic is too low in resolution to print well on the deck.',
			'The graphic shows something the shop doesn\'t print.',
		);
		$note  = Terms::described()['graphic_refusals']['note'];
		self::assertStringContainsString( 'Left empty, staff choose from the plugin\'s own three: "' . $three[0] . '", "' . $three[1] . '" and "' . $three[2] . '".', $note, 'listed under the field, to copy' );
		self::assertStringContainsString( 'A reason typed here takes the place of all three, so type in any of them you want to keep.', $note );
		self::assertSame( implode( "\n", $three ), Terms::field( 'graphic_refusals', '' )->toArray()['placeholder'] ?? null, 'and shown in the empty field, one a line' );
		self::assertArrayNotHasKey( 'placeholder', Terms::field( 'graphic_print_bleed', '' )->toArray(), 'no other term has one' );
	}

	public function test_the_shut_card_says_the_resolution_and_the_days_or_nothing(): void {
		self::assertSame( 'Printed at 300 DPI, 21 days more', PrintSummary::of( array( 'graphic_print_dpi' => '300', 'graphic_lead_days' => '21' ) ) );
		self::assertSame( 'Printed at 600 DPI, 1 day more', PrintSummary::of( array( 'graphic_print_dpi' => '600', 'graphic_lead_days' => '1' ) ) );
		self::assertSame( 'Printed at 12,345 DPI, 0 days more', PrintSummary::of( array( 'graphic_print_dpi' => '12345', 'graphic_lead_days' => '0' ) ) );
		foreach ( array( array(), array( 'graphic_print_dpi' => '300' ), array( 'graphic_lead_days' => '21' ), array( 'graphic_print_dpi' => 'x300', 'graphic_lead_days' => '21' ), array( 'graphic_print_dpi' => '300', 'graphic_lead_days' => '21 ' ), array( 'graphic_print_dpi' => '123456', 'graphic_lead_days' => '1' ) ) as $terms ) {
			self::assertSame( '', PrintSummary::of( $terms ), (string) json_encode( $terms ) );
		}
	}

	public function test_each_problem_is_said_in_words_on_the_settings_screen(): void {
		self::assertSame( 'Type a whole number from 150 to 600.', ProblemWords::of( 'graphic_print_dpi_invalid' ) );
		self::assertSame( 'Type a whole number from 0 to 120.', ProblemWords::of( 'graphic_lead_days_invalid' ) );
		self::assertSame( 'Type the bleed in inches, from 0 to 0.5, with up to three decimals, such as 0.125.', ProblemWords::of( 'graphic_print_bleed_invalid' ) );
		self::assertSame( 'Type up to 10 reasons, one a line, each 200 characters or fewer.', ProblemWords::of( 'graphic_refusals_invalid' ) );
		foreach ( array( 'graphic_white', 'graphic_print_type' ) as $key ) {
			self::assertSame( 'Choose one from the list.', ProblemWords::of( $key . '_invalid' ) );
		}
		foreach ( array( 'graphic_white_invalid', 'graphic_print_type_invalid' ) as $code ) {
			self::assertSame( 'Choose one from the list.', PrintProblemWords::of( $code ), $code );
		}
		self::assertNull( PrintProblemWords::of( 'graphic_print_dpi' ) );
		self::assertNull( PrintProblemWords::of( 'rate_invalid' ) );
		self::assertSame( 'something_else', ProblemWords::of( 'something_else' ) );
	}

	// The 1.11.0 audit's ALL-A-11 (D-3318): a range is said in the one sentence the other settings use, its numbers
	// formatted as the language writes them, so a translator meets it once.
	public function test_a_whole_number_out_of_its_range_is_said_in_the_settings_one_sentence(): void {
		$GLOBALS['cbuild_test_translations'] = array( 'Type a whole number from %1$s to %2$s.' => 'Tapez un nombre entier de %1$s à %2$s.' );
		try {
			self::assertSame( 'Tapez un nombre entier de 150 à 600.', PrintProblemWords::of( PrintSettings::DPI_KEY . PrintSettings::INVALID ) );
		} finally {
			unset( $GLOBALS['cbuild_test_translations'] );
		}
		self::assertDoesNotMatchRegularExpression( '/%\d\$d/', (string) file_get_contents( __DIR__ . '/../../../../src/Admin/Settings/PrintTermFields.php' ), 'a number for a sentence through number_format_i18n()' );
	}

	// The 1.12.0 walkthrough, defect 7: French writes 0,125, which the field takes, so the examples in the bleed's
	// words go through the language's number format.
	public function test_the_bleeds_words_write_their_numbers_as_the_language_does(): void {
		$GLOBALS['cbuild_test_decimal'] = ',';
		try {
			$bleed = Terms::described()['graphic_print_bleed'];
			self::assertSame( 'How far the print file runs past the cut line on every side, in inches, such as 0,125 for 1/8 in. From 0 to 0,5, with up to three decimals.', $bleed['note'] );
			self::assertSame( 'How far the print file runs past the cut line on every side, such as 0,125 for 1/8 in.', $bleed['help'] );
			self::assertSame( 'Type the bleed in inches, from 0 to 0,5, with up to three decimals, such as 0,125.', ProblemWords::of( 'graphic_print_bleed_invalid' ) );
		} finally {
			unset( $GLOBALS['cbuild_test_decimal'] );
		}
	}

	// The 1.14.0 audit's ADM-408: the card's summary and its problems' words are classes of their own; 1.13.0's code
	// reaches them through PrintTermFields still.
	public function test_the_summary_and_the_problems_words_are_their_own_and_the_old_names_give_the_same(): void {
		$terms = array(
			PrintSettings::DPI_KEY  => '300',
			PrintSettings::LEAD_KEY => '21',
		);
		self::assertSame( PrintSummary::of( $terms ), PrintTermFields::summary( $terms ) );
		self::assertSame( PrintProblemWords::of( PrintSettings::BLEED_KEY . PrintSettings::INVALID ), PrintTermFields::problem( PrintSettings::BLEED_KEY . PrintSettings::INVALID ) );
		$code = \CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode::code( 'src/Admin/Settings/PrintTermFields.php' );
		self::assertStringNotContainsString( '_n(', $code );
		self::assertStringNotContainsString( 'Choose one from the list.', $code );
	}
}
