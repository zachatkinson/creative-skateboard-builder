<?php
/**
 * The fake picture folder answers as the adapter does.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Port;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Picture\Canvas;
use CreativeBranding\SkateboardBuilder\Domain\Picture\Composition;
use CreativeBranding\SkateboardBuilder\Domain\Picture\LayerArt;
use CreativeBranding\SkateboardBuilder\Domain\Picture\Layout;
use CreativeBranding\SkateboardBuilder\Port\PictureFiles;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Parts;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPictureFiles;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 whole read's TINT-33: `WpPictureFiles::draw()` says a picture with nothing to draw is empty before it asks
 * for a library, and each picture it draws is added to the folder's bytes once they are counted (`Port\PictureBytes`).
 */
#[CoversNothing]
final class InMemoryPictureFilesTest extends TestCase {

	private static function composition( bool $drawn ): Composition {
		$picks = array( SlotKey::DECK => Parts::of( array( 'deck_width' => '8.25', 'deck_length' => '32' ), 100 ) );
		$art   = $drawn ? array( 100 => new LayerArt( 10, 'https://example.com/10.png', 2095500, 8128000, array() ) ) : array();
		return Composition::of( new Canvas( 1000, 4000, 'image/webp' ), Layout::of( Parts::picks( $picks ) ), $art );
	}

	public function test_nothing_to_draw_is_empty_before_a_library_is_asked_for(): void {
		$files          = new InMemoryPictureFiles();
		$files->library = null;
		self::assertSame( PictureFiles::EMPTY, $files->draw( self::composition( false ) ) );
		self::assertSame( PictureFiles::NO_LIBRARY, $files->draw( self::composition( true ) ) );
	}

	public function test_each_picture_drawn_is_added_to_the_bytes_once_they_are_counted(): void {
		$files = new InMemoryPictureFiles();
		self::assertNull( $files->draw( self::composition( true ) ) );
		self::assertNull( $files->bytes(), 'none counted yet: none added' );
		$files->bytes = 500;
		self::assertNull( $files->draw( self::composition( true ) ) );
		self::assertSame( 500 + $files->each, $files->bytes() );
	}
}
