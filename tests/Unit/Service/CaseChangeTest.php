<?php
/**
 * A text in lower or upper case.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Service\CaseChange;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 whole read's SRV-52: the charts' names and the words each changed a letter's case, one with no encoding
 * named.
 */
final class CaseChangeTest extends TestCase {

	protected function setUp(): void {
		unset( $GLOBALS['cbuild_test_no_mbstring'] );
	}

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_no_mbstring'] );
	}

	public function test_every_letter_changes_with_mbstring(): void {
		self::assertSame( 'ωmega éclair', CaseChange::lower( 'ΩMEGA Éclair' ) );
		self::assertSame( 'ΩMEGA ÉCLAIR', CaseChange::upper( 'ωmega éclair' ) );
	}

	public function test_without_mbstring_the_ascii_letters_change_and_the_rest_are_kept(): void {
		$GLOBALS['cbuild_test_no_mbstring'] = true;
		self::assertSame( 'Ωmega Éclair', CaseChange::lower( 'ΩMEGA Éclair' ) );
		self::assertSame( 'ωMEGA éCLAIR', CaseChange::upper( 'ωmega éclair' ) );
	}

	public function test_no_other_reader_changes_a_case_itself(): void {
		// The adapter's fold keeps its own, held equal in WpTextFoldingTest (D-4200).
		self::assertSame( array( 'Adapter/WpTextFolding.php', 'Service/CaseChange.php' ), SourceCode::holding( "function_exists( 'mb_strto" ) );
	}
}
