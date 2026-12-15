<?php
/**
 * Whether Site Health runs the graphics' tests.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Health;

use CreativeBranding\SkateboardBuilder\Health\WhileGraphicsUsed;
use CreativeBranding\SkateboardBuilder\Port\GraphicsUsed;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The cohesion review's P-16 (D-3025): the one home of D-2770's question, which `SiteHealth` and `GraphicMemoryHealth`
 * each asked in their own words.
 */
#[CoversClass( WhileGraphicsUsed::class )]
final class WhileGraphicsUsedTest extends TestCase {

	private static function used( bool $inUse ): GraphicsUsed {
		return new class( $inUse ) implements GraphicsUsed {

			public function __construct( private bool $inUse ) {}

			public function inUse(): bool {
				return $this->inUse;
			}
		};
	}

	public function test_the_tests_run_where_a_graphic_is_offered_or_nothing_was_given_to_ask(): void {
		self::assertTrue( WhileGraphicsUsed::holds( null ), 'a copy the previous release built' );
		self::assertTrue( WhileGraphicsUsed::holds( static fn(): GraphicsUsed => self::used( true ) ) );
		self::assertFalse( WhileGraphicsUsed::holds( static fn(): GraphicsUsed => self::used( false ) ) );
	}

	public function test_both_of_site_healths_classes_ask_here(): void {
		// Every file of src/, read by SourceCode, where a hand list of two was (the 1.11.0 release audit's ALL-K4-10).
		self::assertSame( array( 'Health/GraphicMemoryHealth.php', 'Health/SiteHealth.php' ), SourceCode::holding( 'WhileGraphicsUsed::holds(' ) );
		$asked = array_values( array_filter( SourceCode::holding( 'inUse()' ), static fn( string $file ): bool => str_starts_with( $file, 'Health/' ) ) );
		self::assertSame( array( 'Health/WhileGraphicsUsed.php' ), $asked, 'Site Health asks whether graphics are used here alone' );
	}

	public function test_site_health_asks_it_once_for_every_test_it_adds_while_graphics_are_used(): void {
		// The 1.11.0 audit's N2-1 (D-3660): spaceTests, graphicsTests and nameKeyTests each wrote the whole question,
		// differing only in the property they called. A fourth such test calls the one private method too.
		self::assertSame( 1, substr_count( SourceCode::code( 'src/Health/SiteHealth.php' ), 'WhileGraphicsUsed::holds(' ), 'SiteHealth asks WhileGraphicsUsed in one method' );
	}
}
