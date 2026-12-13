<?php
/**
 * The original a print file is drawn from is read by its own type's coder, or not at all.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Adapter\GdPrintSheet;
use CreativeBranding\SkateboardBuilder\Adapter\ImagickPrintSheet;
use CreativeBranding\SkateboardBuilder\Adapter\PrintOriginal;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\ArtSize;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicLine;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Placement;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintLayout;
use CreativeBranding\SkateboardBuilder\Support\SrgbFile;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;

/**
 * The release audit's ALL-E7 and the tests lane's finding (D-3023). A shopper's graphic is stored as the plugin's own
 * re-encode, a PNG or a JPEG. Both print sheets let the library choose how to read it: ImageMagick by the file's
 * content, with every delegate it has, and GD's `imagecreatefromstring()`, which also raised a PHP warning for bytes it
 * could not decode. `PrintOriginal` reads the type from the file's first bytes and names its coder, as `WpLayerFile`
 * and `PhotoGrid` do (D-1761).
 */
final class PrintOriginalTest extends IntegrationTestCase {

	private const FIXTURES = __DIR__ . '/../Fixtures/graphics/';

	/**
	 * The warnings and notices PHP raised while the test's own handler was held.
	 *
	 * @var list<string>
	 */
	private array $raised = array();

	private static function layout(): PrintLayout {
		$layout = PrintLayout::of( new GraphicLine( str_repeat( 'a', 32 ), 1, 2, new Placement( 0, 0, 215900, 0 ), 300, 215900, 825500 ), new ArtSize( 40, 30 ), 72, 125 );
		self::assertNotNull( $layout );
		return $layout;
	}

	/**
	 * A file of these bytes in the temporary folder, removed with the test's leftovers.
	 *
	 * @param string $name  Its name.
	 * @param string $bytes Its bytes.
	 */
	private static function file( string $name, string $bytes ): string {
		$path = get_temp_dir() . 'cbuild-print-original-' . $name;
		file_put_contents( $path, $bytes ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- the test's own file.
		return $path;
	}

	/**
	 * Runs work with every warning and notice kept, none shown.
	 *
	 * @template T
	 * @param \Closure(): T $work The work.
	 * @return T
	 */
	private function quietly( \Closure $work ): mixed {
		set_error_handler( // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_set_error_handler -- The test reads what the code raises.
			function ( int $level, string $message ): bool {
				unset( $level );
				$this->raised[] = $message;
				return true;
			}
		);
		try {
			return $work();
		} finally {
			restore_error_handler();
		}
	}

	public function tear_down(): void {
		foreach ( (array) glob( get_temp_dir() . 'cbuild-print-original-*' ) as $left ) {
			unlink( (string) $left );
		}
		parent::tear_down();
	}

	public function test_a_file_gd_cannot_decode_makes_no_file_and_raises_no_warning(): void {
		$profile = (string) ( new SrgbFile() )->bytes();
		$png     = (string) file_get_contents( self::FIXTURES . 'plain.png' );
		$to      = get_temp_dir() . 'cbuild-print-original-made.png';
		$files   = array(
			'bytes that are no image'              => self::file( 'text.png', 'not an image' ),
			'a PNG cut short after its first rows' => self::file( 'cut.png', substr( $png, 0, 60 ) ),
			'no file'                              => get_temp_dir() . 'cbuild-print-original-none.png',
		);
		// GD writes the file itself since D-3060: none is made, and no part of one is left.
		foreach ( $files as $what => $file ) {
			self::assertFalse( $this->quietly( static fn(): bool => GdPrintSheet::write( $file, self::layout(), $to, 'png', $profile ) ), $what );
			self::assertSame( array(), glob( $to . '*' ), 'GD leaves no file: ' . $what );
		}
		self::assertSame( array(), $this->raised );
		self::assertTrue( $this->quietly( static fn(): bool => GdPrintSheet::write( self::FIXTURES . 'plain.png', self::layout(), $to, 'png', $profile ) ), 'a PNG it reads' );
		self::assertSame( array( $to ), glob( $to . '*' ), 'the file whole, and no part beside it' );
		self::assertTrue( $this->quietly( static fn(): bool => GdPrintSheet::write( self::FIXTURES . 'plain.jpg', self::layout(), $to, 'jpeg', $profile ) ), 'a JPEG it reads, written over the last' );
		self::assertSame( IMAGETYPE_JPEG, ( (array) getimagesize( $to ) )[2] );
		self::assertSame( array(), $this->raised );
	}

	// D-3060: a file GD drew but that can't be made whole, here for want of a profile to put into it or of a folder
	// to write it in, is not left half written under its part's name, the file that was at the path stays, and GD's
	// warning for a path it can't open is not raised.
	public function test_a_file_gd_cant_make_whole_leaves_no_part_and_the_file_that_was_there(): void {
		$profile = (string) ( new SrgbFile() )->bytes();
		$to      = self::file( 'made.png', 'the file made before' );
		self::assertFalse( $this->quietly( static fn(): bool => GdPrintSheet::write( self::FIXTURES . 'plain.png', self::layout(), $to, 'png', '' ) ), 'no profile' );
		self::assertSame( array( $to ), glob( $to . '*' ), 'no part is left' );
		self::assertSame( 'the file made before', file_get_contents( $to ) );
		$nowhere = get_temp_dir() . 'cbuild-print-original-no-folder/made.png';
		self::assertFalse( $this->quietly( static fn(): bool => GdPrintSheet::write( self::FIXTURES . 'plain.png', self::layout(), $nowhere, 'png', $profile ) ), 'no folder to write in' );
		self::assertFalse( $this->quietly( static fn(): bool => GdPrintSheet::write( self::FIXTURES . 'plain.jpg', self::layout(), $nowhere, 'jpeg', $profile ) ), 'nor for a JPEG' );
		self::assertSame( array(), $this->raised );
	}

	public function test_a_file_of_another_format_under_the_graphics_name_is_read_by_neither_library(): void {
		$profile = (string) ( new SrgbFile() )->bytes();
		$to      = get_temp_dir() . 'cbuild-print-original-made.png';
		foreach ( array( 'image.gif', 'animated.webp', 'svg.png', 'document.pdf' ) as $fixture ) {
			$file = self::file( 'named.png', (string) file_get_contents( self::FIXTURES . $fixture ) );
			self::assertNull( PrintOriginal::coder( $file ), $fixture );
			self::assertFalse( $this->quietly( static fn(): bool => GdPrintSheet::write( $file, self::layout(), $to, 'png', $profile ) ), 'GD: ' . $fixture );
			self::assertSame( array(), glob( $to . '*' ), 'GD leaves no file: ' . $fixture );
			if ( class_exists( \Imagick::class ) ) {
				// ImageMagick writes the file itself since PERF-1 (D-3051): none is made, and no part of one is left.
				self::assertFalse( $this->quietly( static fn(): bool => ImagickPrintSheet::write( $file, self::layout(), $to, 'png', $profile ) ), 'ImageMagick: ' . $fixture );
				self::assertSame( array(), glob( $to . '*' ), 'ImageMagick leaves no file: ' . $fixture );
			}
		}
		self::assertSame( array(), $this->raised );
		self::assertSame( 'PNG', PrintOriginal::coder( self::FIXTURES . 'plain.png' ) );
		self::assertSame( 'JPEG', PrintOriginal::coder( self::FIXTURES . 'plain.jpg' ) );
		// By its bytes, whatever its name says.
		self::assertSame( 'JPEG', PrintOriginal::coder( self::file( 'named.png', (string) file_get_contents( self::FIXTURES . 'plain.jpg' ) ) ) );
		self::assertNull( PrintOriginal::coder( get_temp_dir() . 'cbuild-print-original-none.png' ) );
		self::assertSame( GraphicType::Png, PrintOriginal::type( self::FIXTURES . 'plain.png' ) );
		self::assertSame( GraphicType::Jpeg, PrintOriginal::type( self::FIXTURES . 'plain.jpg' ) );
		self::assertNull( PrintOriginal::type( self::FIXTURES . 'image.gif' ) );
		if ( class_exists( \Imagick::class ) ) {
			self::assertTrue( ImagickPrintSheet::write( self::FIXTURES . 'plain.png', self::layout(), $to, 'png', $profile ), 'ImageMagick reads a PNG' );
			self::assertTrue( ImagickPrintSheet::write( self::FIXTURES . 'plain.jpg', self::layout(), $to, 'jpeg', $profile ), 'and a JPEG' );
			unlink( $to );
		}
	}
}
