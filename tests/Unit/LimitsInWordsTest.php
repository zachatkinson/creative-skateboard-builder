<?php
/**
 * The limits the admin's words say.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit;

use CreativeBranding\SkateboardBuilder\Admin\Sentences;
use CreativeBranding\SkateboardBuilder\Admin\Settings\ProblemWords;
use CreativeBranding\SkateboardBuilder\Service\SettingsEditor;
use CreativeBranding\SkateboardBuilder\Service\SpecImport;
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
	}

	#[DataProvider( 'written' )]
	public function test_no_limit_is_written_into_a_msgid( string $file, string $words ): void {
		self::assertStringNotContainsString( $words, (string) file_get_contents( __DIR__ . '/../../' . $file ), $file );
	}
}
