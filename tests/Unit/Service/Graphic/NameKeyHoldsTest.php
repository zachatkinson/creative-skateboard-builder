<?php
/**
 * NameKeyHolds.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service\Graphic;

use CreativeBranding\SkateboardBuilder\Port\GraphicFiles;
use CreativeBranding\SkateboardBuilder\Service\NameKeyHolds;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphics;
use PHPUnit\Framework\TestCase;

/**
 * Whether the site's key is the folder's (D-2705), and staff making it so (D-2715), in a class of its own (D-2716).
 */
final class NameKeyHoldsTest extends TestCase {

	public function test_the_key_holds_where_the_folder_cant_say_and_as_the_folder_says(): void {
		$graphics = new InMemoryGraphics();
		self::assertTrue( NameKeyHolds::of( $this->createStub( GraphicFiles::class ) ), 'a folder of 1.9.0\'s' );
		self::assertTrue( NameKeyHolds::of( $graphics ) );
		$graphics->keyHeld = false;
		self::assertFalse( NameKeyHolds::of( $graphics ) );
	}

	public function test_the_sites_key_is_used_by_the_folder_that_can_and_by_no_other(): void {
		$graphics          = new InMemoryGraphics();
		$graphics->keyHeld = false;
		self::assertFalse( NameKeyHolds::adopted( $this->createStub( GraphicFiles::class ) ), 'a folder of 1.9.0\'s' );
		self::assertTrue( NameKeyHolds::adopted( $graphics ) );
		self::assertSame( 1, $graphics->adopts );
		self::assertTrue( NameKeyHolds::of( $graphics ) );
	}
}
