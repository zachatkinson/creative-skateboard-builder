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
		foreach ( array( 'SiteHealth', 'GraphicMemoryHealth' ) as $class ) {
			$code = (string) file_get_contents( __DIR__ . '/../../../src/Health/' . $class . '.php' );
			self::assertStringContainsString( 'WhileGraphicsUsed::holds(', $code, $class );
			self::assertStringNotContainsString( 'inUse()', $code, $class );
		}
	}
}
