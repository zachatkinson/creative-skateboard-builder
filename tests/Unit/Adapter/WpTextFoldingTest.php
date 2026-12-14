<?php
/**
 * Search's folding, with mbstring and without.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Adapter;

use CreativeBranding\SkateboardBuilder\Adapter\WpTextFolding;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 release audit's ALL-K-3: the fallback a PHP without mbstring takes (#72) is read, as Words' and
 * SpecTableEditor's are.
 */
#[CoversClass( WpTextFolding::class )]
final class WpTextFoldingTest extends TestCase {

	protected function setUp(): void {
		unset( $GLOBALS['cbuild_test_no_mbstring'] );
	}

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_no_mbstring'] );
	}

	public function test_text_loses_its_accents_and_every_letter_is_lowered_with_mbstring(): void {
		self::assertSame( 'ωmega eclair', ( new WpTextFolding() )->fold( 'ΩMEGA Éclair' ) );
	}

	public function test_without_mbstring_the_ascii_letters_are_lowered_and_the_rest_kept(): void {
		$GLOBALS['cbuild_test_no_mbstring'] = true;
		self::assertSame( 'Ωmega eclair', ( new WpTextFolding() )->fold( 'ΩMEGA Éclair' ) );
	}
}
