<?php
/**
 * Each number a sentence writes out is the limit the code holds.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit;

use CreativeBranding\SkateboardBuilder\Adapter\PixelCap;
use CreativeBranding\SkateboardBuilder\Adapter\WpLayerRenditions;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Assembly;
use CreativeBranding\SkateboardBuilder\Domain\Kit\BuildTerms;
use CreativeBranding\SkateboardBuilder\Domain\Spec\AttributeMap;
use CreativeBranding\SkateboardBuilder\Service\ComposedPictures;
use CreativeBranding\SkateboardBuilder\Service\ReindexState;
use CreativeBranding\SkateboardBuilder\Service\SettingsEditor;
use CreativeBranding\SkateboardBuilder\Service\SpecImport;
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
		yield 'a reindex stopped, in Site Health' => array( 'src/Health/SiteHealth.php', 'stopped after five failures', 5, ReindexState::MAX_FAILURES );
		yield 'a copy failed, in Site Health' => array( 'src/Health/SiteHealth.php', 'Making a copy failed in the last 30 days.', 30, self::held( WpLayerRenditions::class, 'FAILED_DAYS' ) );
		// UX-10 of the 1.9.0 release audit (D-2293): the wheel face's refusal on the Catalogue check names the pixel cap.
		yield 'a wheel photo read, on the check' => array( 'src/Admin/Check/FaceSentence.php', 'no larger than 4,096 by 4,096 pixels', 4096 * 4096, PixelCap::MOST );
		yield 'a picture kept, in Site Health' => array( 'src/Health/SiteHealth.php', 'Pictures not shown for 30 days are deleted.', 30, ComposedPictures::KEPT_DAYS );
	}

	#[DataProvider( 'written' )]
	public function test_each_limit_written_in_words_is_the_one_the_code_holds( string $file, string $words, int $says, int $holds ): void {
		self::assertStringContainsString( $words, (string) file_get_contents( __DIR__ . '/../../' . $file ), $file . ' no longer says it: move the case with the words' );
		self::assertSame( $holds, $says, $file . ': "' . $words . '" says ' . $says . ', and the code holds ' . $holds );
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
}
