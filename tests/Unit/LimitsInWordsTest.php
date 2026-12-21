<?php
/**
 * The limits the admin's words say.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab\WidthGuideCard;
use CreativeBranding\SkateboardBuilder\Admin\Check\FaceSentence;
use CreativeBranding\SkateboardBuilder\Admin\Check\FindingSentence;
use CreativeBranding\SkateboardBuilder\Admin\LimitWords;
use CreativeBranding\SkateboardBuilder\Admin\Sentences;
use CreativeBranding\SkateboardBuilder\Admin\Settings\HeaderName;
use CreativeBranding\SkateboardBuilder\Admin\Settings\ProblemWords;
use CreativeBranding\SkateboardBuilder\Domain\Guide\WheelGuide;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SizeGuide;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Unit;
use CreativeBranding\SkateboardBuilder\Domain\Picture\PictureSettings;
use CreativeBranding\SkateboardBuilder\Domain\Spec\AttributeMap;
use CreativeBranding\SkateboardBuilder\Service\CatalogueCheck;
use CreativeBranding\SkateboardBuilder\Service\CheckFinding;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\Codes;
use CreativeBranding\SkateboardBuilder\Service\ReindexState;
use CreativeBranding\SkateboardBuilder\Service\SettingsEditor;
use CreativeBranding\SkateboardBuilder\Service\SpecImport;
use CreativeBranding\SkateboardBuilder\Words\MeasureWords;
use CreativeBranding\SkateboardBuilder\Words\RangeWords;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * I18N-7 and I18N-8 (the 1.12.0 release audit, D-3742): a limit or a batch is said through `%s` and the constant that
 * holds it, in the reader's number format, not written into the msgid beside it, where a second home goes stale and an
 * English digit group ("1,000") is for a translator to fix.
 */
final class LimitsInWordsTest extends TestCase {

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_thousands'] );
	}

	public function test_a_limit_of_a_thousand_is_written_in_the_languages_digit_groups(): void {
		$GLOBALS['cbuild_test_thousands'] = '.';
		self::assertSame( 'The returns notice is too long. Use 1.000 characters or fewer.', ProblemWords::of( SettingsEditor::RETURNS_LONG ) );
		self::assertSame( 'The file has more than 5.000 rows. Split it into smaller files.', Sentences::fileRefused( SpecImport::ROWS_MANY ) );
	}

	/**
	 * @return iterable<string, array{0: string, 1: string}>
	 */
	public static function written(): iterable {
		yield 'the mapping\'s lines, refused' => array( 'src/Admin/Settings/ProblemWords.php', 'holds 50 lines' );
		yield 'the mapping\'s lines, on the table' => array( 'src/Admin/Settings/TabForm.php', 'holds 50 lines' );
		yield 'the assembly time' => array( 'src/Admin/Settings/ProblemWords.php', 'Use 200 characters' );
		yield 'the returns notice' => array( 'src/Admin/Settings/ProblemWords.php', 'Use 1,000 characters' );
		yield 'the file\'s size' => array( 'src/Admin/Sentences.php', 'over 2 MB' );
		yield 'the file\'s rows' => array( 'src/Admin/Sentences.php', 'more than 5,000 rows' );
		yield 'the import field\'s label' => array( 'src/Admin/ImportScreen.php', '2 MB and 5,000 rows' );
		yield 'the import template\'s label' => array( 'templates/admin/import.php', '2 MB and 5,000 rows' );
		yield 'the reasons\' note' => array( 'src/Admin/Settings/ReasonsShown.php', 'up to 10 lines of 200 characters' );
		yield 'the reasons refused' => array( 'src/Admin/Settings/PrintTermFields.php', 'Type up to 10 reasons' );
		yield 'the assembly days\' note' => array( 'src/Admin/BuildTab/AssemblyFields.php', 'from 0 to 60' );
		yield 'the index rebuilding' => array( 'src/Health/IndexVerdict.php', '100 at a time' );
		yield 'the import started' => array( 'src/Admin/ImportScreen.php', '100 rows at a time' );
		yield 'the reindex queued' => array( 'src/Cli/ReindexCommand.php', '100 parts at a time' );
		yield 'the reindex asked for' => array( 'templates/admin/check.php', '100 at a time' );
		// The 1.13.0 release audit's ADM-3 (D-3895): the admin's ranges, lengths and counts, each from its constant.
		yield 'the wheelbase refused' => array( 'src/Admin/Sentences.php', 'from 10″ to 20″' );
		yield 'the wheelbase\'s note' => array( 'src/Admin/BuildTab/Picture.php', 'from 10″ to 20″' );
		yield 'the wheelbase\'s help' => array( 'src/Admin/BuildTab/Picture.php', 'From 10″ to 20″' );
		yield 'a guide\'s width refused' => array( 'src/Admin/Sentences.php', 'from 5″ to 12″' );
		yield 'the most common width\'s note' => array( 'src/Admin/BuildTab/WidthGuideCard.php', 'from 5″ to 12″' );
		yield 'a wheel size refused' => array( 'src/Admin/Sentences.php', 'from 40 mm to 90 mm' );
		yield 'an attribute\'s name' => array( 'src/Admin/Settings/ProblemWords.php', 'Use 190 characters' );
		yield 'the proxy header' => array( 'src/Admin/Settings/ProblemWords.php', '64 characters at most' );
		yield 'a wheel photo read' => array( 'src/Admin/Check/FaceSentence.php', '4,096 by 4,096 pixels' );
		yield 'a reindex stopped' => array( 'src/Admin/Check/FindingSentence.php', 'after 5 failures' );
		yield 'an import stopped' => array( 'src/Admin/ImportScreen.php', 'failed four times' );
	}

	/**
	 * ADM-3 (D-3895): each range is said from the domain's constants through the unit patterns, so the sentence is
	 * the one the constants make, in the reader's units.
	 */
	public function test_each_range_the_kit_refuses_is_said_from_its_constants(): void {
		$range = static fn( int $least, int $most, Unit $unit ): string => RangeWords::of( MeasureWords::measure( Measure::of( $least, $unit ) ), MeasureWords::measure( Measure::of( $most, $unit ) ) );
		self::assertSame( sprintf( 'Width: type a width from %s.', $range( SizeGuide::NARROWEST, SizeGuide::WIDEST, Unit::Inch ) ), Sentences::kit( Codes::GUIDE_WIDTH, 'Width' ) );
		self::assertSame( sprintf( 'Wheelbase: type a wheelbase from %s, or leave it empty.', $range( PictureSettings::MIN_WHEELBASE, PictureSettings::MAX_WHEELBASE, Unit::Inch ) ), Sentences::kit( Codes::WHEELBASE_RANGE, 'Wheelbase' ) );
		self::assertSame( sprintf( 'Smallest: type a size from %s.', $range( WheelGuide::SMALLEST, WheelGuide::LARGEST, Unit::Millimetre ) ), Sentences::kit( Codes::WHEEL_SIZE, 'Smallest' ) );
		self::assertSame( '5″ to 12″', LimitWords::range( SizeGuide::NARROWEST, SizeGuide::WIDEST, Unit::Inch ) );
	}

	/**
	 * ADM-3 (D-3895): the width's help in the admin kit states the range its note gives, from the same constants (ADM-1).
	 */
	public function test_the_most_common_widths_help_states_its_range(): void {
		$common = null;
		foreach ( WidthGuideCard::form( array() )['fields'] as $field ) {
			$common = 'guide_common' === $field->id ? $field->toArray() : $common;
		}
		self::assertIsArray( $common );
		self::assertIsString( $common['description'] ?? null );
		self::assertStringContainsString( LimitWords::range( SizeGuide::NARROWEST, SizeGuide::WIDEST, Unit::Inch ), $common['description'] );
	}

	/**
	 * ADM-3 (D-3895): a count or a size is the constant's, in the language's digit groups.
	 */
	public function test_each_count_and_size_is_the_constants_in_the_languages_digits(): void {
		$GLOBALS['cbuild_test_thousands'] = '.';
		self::assertStringContainsString( 'no larger than 4.096 by 4.096 pixels.', FaceSentence::of( new CheckFinding( 'wheel_face_refused', 10, 7, 'wheels' ) ) );
		self::assertStringContainsString( 'Use ' . AttributeMap::MAX_NAME . ' characters or fewer.', ProblemWords::of( SettingsEditor::ATTRIBUTE_LONG ) );
		self::assertStringContainsString( HeaderName::LONGEST . ' characters at most.', ProblemWords::of( SettingsEditor::HEADER_INVALID ) );
		self::assertStringContainsString( 'stopped after ' . ReindexState::MAX_FAILURES . ' failures.', FindingSentence::of( new CheckFinding( CatalogueCheck::REINDEX_FAILED, 0, 0, '' ) ) );
	}

	#[DataProvider( 'written' )]
	public function test_no_limit_is_written_into_a_msgid( string $file, string $words ): void {
		self::assertStringNotContainsString( $words, (string) file_get_contents( __DIR__ . '/../../' . $file ), $file );
	}
}
