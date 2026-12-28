<?php
/**
 * The import's counts, in the words the Import screen and the command share.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Import;

use CreativeBranding\SkateboardBuilder\Admin\Import\ImportCountWords;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 audit's FRT-501: the Import screen said the parts a file leaves as they are "row is the same as the shop
 * has now", and `wp cbuild specs import` "part would stay as it is"; once done, "part was changed" against "part
 * changed", and "row was the same as the shop had" against "part was already as the file has it", the gap D-3565 named
 * outside `DryRunWords`. One class says each. It covers these three counts; the rows left out are said in each
 * place's own terms, a row the screen would leave out and one the command did not write.
 */
#[CoversClass( ImportCountWords::class )]
final class ImportCountWordsTest extends TestCase {

	public function test_each_count_is_said_grouped(): void {
		self::assertSame( array( '1 part would stay as it is.', '2,500 parts would stay as they are.' ), array( ImportCountWords::same( 1 ), ImportCountWords::same( 2500 ) ) );
		self::assertSame( array( '1 part was changed.', '3 parts were changed.' ), array( ImportCountWords::changedDone( 1 ), ImportCountWords::changedDone( 3 ) ) );
		self::assertSame( array( '1 part was already as the file has it.', '3 parts were already as the file has them.' ), array( ImportCountWords::sameDone( 1 ), ImportCountWords::sameDone( 3 ) ) );
	}

	public function test_the_screen_and_the_command_say_them_only_through_it(): void {
		$said = array( 'is the same as the shop has now', 'was the same as the shop had', 'part was changed', 'would stay as it is', 'part changed.', 'already as the file has it' );
		foreach ( array( 'templates/admin/import.php', 'src/Cli/SpecsCommand.php' ) as $file ) {
			$code = SourceCode::code( $file );
			foreach ( $said as $words ) {
				self::assertStringNotContainsString( $words, $code, $file );
			}
		}
	}
}
