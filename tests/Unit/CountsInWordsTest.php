<?php
/**
 * Each number a sentence writes out is the limit the code holds.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit;

use CreativeBranding\SkateboardBuilder\Abilities\CatalogueCheckAbility;
use CreativeBranding\SkateboardBuilder\Adapter\PixelCap;
use CreativeBranding\SkateboardBuilder\Adapter\WpLayerRenditions;
use CreativeBranding\SkateboardBuilder\Admin\Settings\Cards as SettingsCards;
use CreativeBranding\SkateboardBuilder\Admin\Settings\Terms;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicSettings;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintSettings;
use CreativeBranding\SkateboardBuilder\Domain\Guide\WheelGuide;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Assembly;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\ViewControls;
use CreativeBranding\SkateboardBuilder\Domain\Scene\PackFaces;
use CreativeBranding\SkateboardBuilder\Domain\Kit\BuildTerms;
use CreativeBranding\SkateboardBuilder\Domain\Kit\LeadDays;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SizeGuide;
use CreativeBranding\SkateboardBuilder\Domain\Picture\PictureSettings;
use CreativeBranding\SkateboardBuilder\Domain\Spec\AttributeMap;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Origin;
use CreativeBranding\SkateboardBuilder\Service\ComposedPictures;
use CreativeBranding\SkateboardBuilder\Service\ImportState;
use CreativeBranding\SkateboardBuilder\Service\IndexJobs;
use CreativeBranding\SkateboardBuilder\Service\PackWheels;
use CreativeBranding\SkateboardBuilder\Service\ReindexState;
use CreativeBranding\SkateboardBuilder\Service\SettingsEditor;
use CreativeBranding\SkateboardBuilder\Service\SpecImport;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The 1.8.0 release audit's UX-6 (D-2024): a limit written into a sentence as a number, such as "2 MB" or "50 lines",
 * is a second copy of the constant the code holds it to. Each is held equal to its constant here, so a limit that
 * moves fails until its words move with it. A count that varies goes through `_n()` instead.
 */
final class CountsInWordsTest extends TestCase {

	/**
	 * Each file, the words in it, and the number they must say.
	 *
	 * @return iterable<string, array{0: string, 1: string, 2: int, 3: int}>
	 */
	public static function written(): iterable {
		yield 'the import field, 2 MB' => array( 'src/Admin/ImportScreen.php', 'CSV file, 2 MB and 5,000 rows at most', 2 * 1024 * 1024, SpecImport::MAX_BYTES );
		yield 'the import field, 5,000 rows' => array( 'src/Admin/ImportScreen.php', 'CSV file, 2 MB and 5,000 rows at most', 5000, SpecImport::MAX_ROWS );
		yield 'the import without the script, 2 MB' => array( 'templates/admin/import.php', 'CSV file, 2 MB and 5,000 rows at most', 2 * 1024 * 1024, SpecImport::MAX_BYTES );
		yield 'the import without the script, 5,000 rows' => array( 'templates/admin/import.php', 'CSV file, 2 MB and 5,000 rows at most', 5000, SpecImport::MAX_ROWS );
		yield 'a file too big' => array( 'src/Admin/Sentences.php', 'The file is over 2 MB.', 2 * 1024 * 1024, SpecImport::MAX_BYTES );
		yield 'a file too long' => array( 'src/Admin/Sentences.php', 'The file has more than 5,000 rows.', 5000, SpecImport::MAX_ROWS );
		yield 'an attribute\'s name' => array( 'src/Admin/Settings/ProblemWords.php', 'Use 190 characters or fewer.', 190, AttributeMap::MAX_NAME );
		yield 'the mapping\'s lines' => array( 'src/Admin/Settings/ProblemWords.php', 'The mapping holds 50 lines at most.', 50, SettingsEditor::MAX_LINES );
		yield 'the mapping\'s help' => array( 'src/Admin/Settings/TabForm.php', 'The mapping holds 50 lines at most.', 50, SettingsEditor::MAX_LINES );
		yield 'the assembly time' => array( 'src/Admin/Settings/ProblemWords.php', 'Use 200 characters or fewer.', 200, Assembly::MAX_LEAD_TIME );
		yield 'the returns notice' => array( 'src/Admin/Settings/ProblemWords.php', 'Use 1,000 characters or fewer.', 1000, Assembly::MAX_RETURNS_NOTICE );
		yield 'the proxy header' => array( 'src/Admin/Settings/ProblemWords.php', '64 characters at most.', 64, self::headerLength() );
		yield 'a reindex stopped, on the check' => array( 'src/Admin/Check/FindingSentence.php', 'stopped after five failures', 5, ReindexState::MAX_FAILURES );
		yield 'a reindex stopped, in Site Health' => array( 'src/Health/IndexVerdict.php', 'stopped after five failures', 5, ReindexState::MAX_FAILURES );
		yield 'a copy failed, in Site Health' => array( 'src/Health/PicturesVerdict.php', 'Making a copy failed in the last 30 days.', 30, self::held( WpLayerRenditions::class, 'FAILED_DAYS' ) );
		// UX-10 of the 1.9.0 release audit (D-2293): the wheel face's refusal on the Catalogue check names the pixel cap.
		yield 'a wheel photo read, on the check' => array( 'src/Admin/Check/FaceSentence.php', 'no larger than 4,096 by 4,096 pixels', 4096 * 4096, PixelCap::MOST );
		yield 'a picture kept, in Site Health' => array( 'src/Health/PicturesVerdict.php', 'Pictures not shown for 30 days are deleted.', 30, ComposedPictures::KEPT_DAYS );
		yield from self::measures();
		yield from self::counts();
		yield from self::printing();
		yield from self::limits();
	}

	/**
	 * The 1.9.0 release audit's COH-B-3 and COH-B2-2 (D-2330): the lengths a field takes, written in its help and
	 * its refusal. A measure is held in ten-thousandths of its unit.
	 *
	 * @return iterable<string, array{0: string, 1: string, 2: int, 3: int}>
	 */
	private static function measures(): iterable {
		$wheelbase = array(
			'the wheelbase refused'   => array( 'src/Admin/Sentences.php', 'type a wheelbase from 10 to 20 in, or leave it empty.' ),
			'the wheelbase\'s note'   => array( 'src/Admin/BuildTab/Picture.php', 'is not in its specs, from 10 to 20 in.' ),
			'the wheelbase\'s help'   => array( 'src/Admin/BuildTab/Picture.php', '__( \'From 10 to 20 in. Leave it empty' ),
		);
		foreach ( $wheelbase as $name => $said ) {
			yield $name . ', its least' => array( $said[0], $said[1], 10, self::whole( PictureSettings::MIN_WHEELBASE ) );
			yield $name . ', its most' => array( $said[0], $said[1], 20, self::whole( PictureSettings::MAX_WHEELBASE ) );
		}
		yield 'a guide\'s width refused, its least' => array( 'src/Admin/Sentences.php', 'type a width from 5 to 12 in.', 5, self::whole( SizeGuide::NARROWEST ) );
		yield 'a guide\'s width refused, its most' => array( 'src/Admin/Sentences.php', 'type a width from 5 to 12 in.', 12, self::whole( SizeGuide::WIDEST ) );
		yield 'a wheel size refused, its least' => array( 'src/Admin/Sentences.php', 'type a size from 40 to 90 mm.', 40, self::whole( WheelGuide::SMALLEST ) );
		yield 'a wheel size refused, its most' => array( 'src/Admin/Sentences.php', 'type a size from 40 to 90 mm.', 90, self::whole( WheelGuide::LARGEST ) );
	}

	/**
	 * The 1.9.0 release audit's COH-B-3 and COH-B2-2 (D-2330): counts and places written into the admin's words.
	 *
	 * @return iterable<string, array{0: string, 1: string, 2: int, 3: int}>
	 */
	private static function counts(): iterable {
		yield 'the assembly days\' note' => array( 'src/Admin/BuildTab/AssemblyFields.php', 'such as 2-4, from 0 to 60.', 60, LeadDays::MAX );
		yield 'the assembly days\' help' => array( 'src/Admin/BuildTab/AssemblyFields.php', 'such as 2 or 2-4, from 0 to 60,', 60, LeadDays::MAX );
		yield 'an import stopped, on its screen' => array( 'src/Admin/ImportScreen.php', 'a batch failed four times.', 4, ImportState::MAX_FAILURES );
		yield 'an import stopped, in Site Health' => array( 'src/Health/JobsVerdict.php', 'A batch of the import failed four times,', 4, ImportState::MAX_FAILURES );
		yield 'an import started' => array( 'src/Admin/ImportScreen.php', 'in the background, 100 rows at a time.', 100, SpecImport::BATCH );
		foreach ( array( 'src/Admin/Settings/ProblemWords.php' => 'Type a percentage below 100 with up to two decimals', 'src/Admin/Settings/Terms.php' => 'Below 100, with up to two decimals.' ) as $file => $words ) {
			yield 'the discount in ' . $file . ', below' => array( $file, $words, 100, self::percentBelow() );
			yield 'the discount in ' . $file . ', its places' => array( $file, $words, 2, self::percentPlaces() );
		}
		yield 'the fee refused' => array( 'src/Admin/Settings/ProblemWords.php', 'Type an amount with up to four decimals', 4, Assembly::MAX_DECIMALS );
		yield 'a pack\'s wheels' => array( 'src/Admin/PartSpecs/PackCard.php', 'in order, four at most.', 4, PackWheels::MOST );
		yield 'the graphics\' settings keys (COH-B-13, D-2339)' => array( 'src/Support/Options.php', '@since 1.10.0 The graphics\' eight', 8, count( GraphicSettings::RANGES ) );
		yield 'the graphics\' settings keys listed' => array( 'src/Support/Options.php', '@since 1.10.0 The graphics\' eight', 8, count( GraphicKeys::SETTINGS ) );
		yield 'the printing\'s settings keys listed' => array( 'src/Support/Options.php', '@since 1.11.0 Their printing\'s seven', 7, count( GraphicLineKeys::PRINTING ) );
		yield 'the sources\' order refused' => array( 'src/Admin/Settings/ProblemWords.php', 'Put each source in one place: first, second and third.', 3, count( Origin::cases() ) );
		// COH-B-3, with ALL-B-6 and ALL-D-3 (D-2449): the reindex's batch and the check ability's cut.
		yield 'a reindex running, in Site Health' => array( 'src/Health/IndexVerdict.php', 'in the background, 100 at a time: %s so far.', 100, IndexJobs::BATCH );
		yield 'a reindex asked for, on the check' => array( 'templates/admin/check.php', 'in the background, 100 at a time. Tools > Site Health', 100, IndexJobs::BATCH );
		yield 'a reindex queued, in WP-CLI' => array( 'src/Cli/ReindexCommand.php', 'in the background, 100 parts at a time.', 100, IndexJobs::BATCH );
	}

	/**
	 * The 1.10.0 release audit's ALL-A-7 and ALL-R-2 (D-2972): the print settings' limits, in each field's note and
	 * its refusal. The bleed is held in thousandths of an inch, so "0.5" is 500.
	 *
	 * @return iterable<string, array{0: string, 1: string, 2: int, 3: int}>
	 */
	private static function printing(): iterable {
		$file    = 'src/Admin/Settings/PrintTermFields.php';
		// From 1.11.0 the reasons' note is ReasonsShown's (#353, D-3274).
		$reasons = array(
			'the reasons\' note'   => array( 'src/Admin/Settings/ReasonsShown.php', 'up to 10 lines of 200 characters.' ),
			'the reasons refused' => array( $file, 'Type up to 10 reasons, one a line, each 200 characters or fewer.' ),
		);
		foreach ( $reasons as $name => [ $in, $words ] ) {
			yield $name . ', its lines' => array( $in, $words, 10, PrintSettings::REASONS_MOST );
			yield $name . ', a line\'s length' => array( $in, $words, 200, PrintSettings::REASON_LONGEST );
		}
		yield 'the bleed\'s note' => array( $file, 'From 0 to 0.5, with up to three decimals.', 500, PrintSettings::BLEED_MOST );
		yield 'the bleed refused' => array( $file, 'Type the bleed in inches, from 0 to 0.5, with up to three decimals', 500, PrintSettings::BLEED_MOST );
	}

	/**
	 * The 1.11.0 release audit's ALL-A-1 (D-3310): the presets' cap, the wheel faces' photos, the tricks after the two
	 * named, and the board's share of the width, which the builder's stylesheet holds.
	 *
	 * @return iterable<string, array{0: string, 1: string, 2: int, 3: int}>
	 */
	private static function limits(): iterable {
		yield 'the presets\' card' => array( 'src/Admin/BuildTab/CardIntros.php', 'Up to six builds a shopper can start from.', 6, Kit::MAX_PRESETS );
		yield 'the presets\' class' => array( 'src/Admin/BuildTab/Presets.php', 'Up to six builds a shopper can start from,', 6, Kit::MAX_PRESETS );
		yield 'a mixed pack\'s photos' => array( 'src/Admin/PartSpecs/PackCard.php', 'faces come from the first four gallery photos, or from a product photo of all four', 4, PackFaces::WHEELS );
		yield 'a pack with no faces' => array( 'src/Admin/Check/FindingSentence.php', 'add four photos to its gallery, one of each wheel, or give it a product photo of all four,', 4, PackFaces::WHEELS );
		yield 'the tricks after the two named' => array( 'src/Admin/BuildTab/ThreeCard.php', 'an ollie, a kickflip and three more tricks.', 3, count( ViewControls::TRICKS ) - 2 );
		yield 'the large board' => array( 'src/Admin/BuildTab/Layout.php', 'Large, 60% of the width', 60, 100 - self::panelShare( 'minmax(0, 1fr) max($-panel-min, ' ) );
		yield 'the settings\' cards' => array( 'src/Admin/Settings/Cards.php', 'The tab\'s seven cards', 7, count( SettingsCards::all() ) );
		yield 'the balanced board' => array( 'src/Admin/BuildTab/Layout.php', 'Balanced, 50% of the width', 50, 100 - self::panelShare( ':where(.cbuild--balanced .cbuild__layout) {' . "\n\t\tgrid-template-columns: minmax(0, 1fr) max($-panel-min, " ) );
	}

	/**
	 * The panel's share of the width, in percent, the first after the rule's start in the builder's frame.
	 *
	 * @param string $rule The rule's text up to the share.
	 */
	private static function panelShare( string $rule ): int {
		$style = (string) file_get_contents( __DIR__ . '/../../assets/src/builder/style/_frame.scss' );
		self::assertSame( 1, preg_match( '/' . preg_quote( $rule, '/' ) . '(\d+)%\)/', $style, $share ), 'the frame\'s rule ' . $rule );
		return (int) $share[1];
	}

	/**
	 * ALL-A-1 (D-3310): the soft band's top is the sharp band's start less one, which the floor's note says through a
	 * placeholder, so a floor at the top of its range is not told "from 200 to 199" by a number written in.
	 */
	public function test_the_floors_note_says_the_soft_bands_top_from_the_band(): void {
		$source = (string) file_get_contents( __DIR__ . '/../../src/Admin/Settings/PrintTermFields.php' );
		self::assertStringNotContainsString( ' to 199 ', $source, 'the soft band\'s top written as a number' );
		self::assertStringContainsString( 'PrintBand::SHARP - 1', $source );
	}

	/**
	 * A measure's whole number of its unit.
	 *
	 * @param int $ten_thousandths The measure, in ten-thousandths of its unit.
	 */
	private static function whole( int $ten_thousandths ): int {
		self::assertSame( 0, $ten_thousandths % 10000, 'The words say a whole number' );
		return intdiv( $ten_thousandths, 10000 );
	}

	/**
	 * The percentage the discount stays below: ten to the power of the whole part's digits.
	 */
	private static function percentBelow(): int {
		return 10 ** self::percentRun( 'whole' );
	}

	/**
	 * The most decimal places the discount takes.
	 */
	private static function percentPlaces(): int {
		return self::percentRun( 'places' );
	}

	/**
	 * The most digits the discount's pattern takes in one of its named groups.
	 *
	 * @param string $group The group: whole or places.
	 */
	private static function percentRun( string $group ): int {
		$pattern = ( new \ReflectionClassConstant( BuildTerms::class, 'PERCENT' ) )->getValue();
		self::assertIsString( $pattern );
		self::assertSame( 1, preg_match( '/\(\?<' . $group . '>\\\\d\{1,(\d+)\}\)/', $pattern, $run ), 'The discount\'s pattern has no ' . $group . ' run' );
		return (int) $run[1];
	}

	/**
	 * The 1.9.0 release audit's COH-B2-3 (D-2339): the Settings tab's discount and proxy header fields take as many
	 * characters as `BuildTerms`' patterns read, its whole digits, a point and its places, and the header's run.
	 */
	public function test_the_settings_fields_lengths_are_what_the_terms_read(): void {
		self::assertSame( self::percentRun( 'whole' ) + 1 + self::percentPlaces(), self::held( Terms::class, 'DISCOUNT_LENGTH' ), 'the discount, "99.99"' );
		self::assertSame( self::headerLength(), self::held( Terms::class, 'HEADER_LENGTH' ), 'the proxy header' );
	}

	#[DataProvider( 'written' )]
	public function test_each_limit_written_in_words_is_the_one_the_code_holds( string $file, string $words, int $says, int $holds ): void {
		self::assertStringContainsString( $words, (string) file_get_contents( __DIR__ . '/../../' . $file ), $file . ' no longer says it: move the case with the words' );
		self::assertSame( $holds, $says, $file . ': "' . $words . '" says ' . $says . ', and the code holds ' . $holds );
	}

	/**
	 * The 1.9.0 release audit's COH-B-3, with ALL-B-6 and ALL-D-3 (D-2449): the reindex's "100 at a time" in Site
	 * Health, the Catalogue check and WP-CLI, and the check ability's "the first 500", were limits in words no case held.
	 * Each translatable sentence in `src/` and `templates/` that writes a batch ("N at a time") or a cut ("the first N")
	 * is held by a case above, so the next one cannot be missed.
	 */
	public function test_each_batch_or_cut_written_in_words_has_its_case(): void {
		$cases    = iterator_to_array( self::written() );
		$unheld   = array();
		$sentence = "/\\b(?:__|_e|_n|_x|esc_html__|esc_html_e|esc_attr__|esc_attr_e)\\(\\s*'((?:[^'\\\\]|\\\\.)*)'/";
		foreach ( array( 'src', 'templates' ) as $folder ) {
			foreach ( SourceCode::files( $folder ) as $file ) {
				preg_match_all( $sentence, (string) file_get_contents( SourceCode::path( $file ) ), $said );
				foreach ( $said[1] as $words ) {
					if ( 1 !== preg_match( '/\\b\\d[\\d,]* (?:[a-z]+ )?at a time\\b|\\bthe first \\d/', $words ) ) {
						continue;
					}
					$held = array_filter( $cases, static fn ( array $held ): bool => $held[0] === $file && str_contains( $words, $held[1] ) );
					if ( array() === $held ) {
						$unheld[] = $file . ': ' . $words;
					}
				}
			}
		}
		self::assertSame( array(), $unheld );
	}

	/**
	 * The longest proxy header's name the settings take: the pattern's first letter and its run after.
	 */
	private static function headerLength(): int {
		$pattern = ( new \ReflectionClassConstant( BuildTerms::class, 'HEADER' ) )->getValue();
		self::assertIsString( $pattern );
		self::assertSame( 1, preg_match( '/\{0,(\d+)\}/', $pattern, $run ) );
		return 1 + (int) $run[1];
	}

	/**
	 * A private constant's value, which no other class may reach (D-1612).
	 *
	 * @param class-string $owner Its class.
	 * @param string       $name  Its name.
	 */
	private static function held( string $owner, string $name ): int {
		$value = ( new \ReflectionClassConstant( $owner, $name ) )->getValue();
		self::assertIsInt( $value );
		return $value;
	}

	// The 1.11.0 audit's ALL-F-9: the check ability's "the first 500" is one pattern with the number put in from its
	// constant, in the asker's numbers, not a number written into the words.
	public function test_the_check_abilitys_findings_say_their_most_from_its_constant(): void {
		try {
			$GLOBALS['cbuild_test_translations'] = array( 'The findings, the first %s where there are more.' => 'Les %s premiers constats, au plus.' );
			$findings                            = CatalogueCheckAbility::outputSchema()['properties']['findings'] ?? null;
		} finally {
			unset( $GLOBALS['cbuild_test_translations'] );
		}
		self::assertIsArray( $findings );
		self::assertSame( 'Les ' . number_format_i18n( CatalogueCheckAbility::MOST ) . ' premiers constats, au plus.', $findings['description'] ?? null );
		self::assertSame( CatalogueCheckAbility::MOST, $findings['maxItems'] ?? null );
	}
}
