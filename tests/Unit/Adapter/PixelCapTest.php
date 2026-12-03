<?php
/**
 * The pixel cap every decode of a layer image or a wheel photo is held to.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Adapter;

use CreativeBranding\SkateboardBuilder\Adapter\PixelCap;
use CreativeBranding\SkateboardBuilder\Adapter\WpLayerFile;
use CreativeBranding\SkateboardBuilder\Adapter\WpWheelFaces;
use GdImage;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

/**
 * The 1.6.0 audit's S8-1: the composed pictures, the renditions and the upload check decoded a layer image with no cap,
 * which only the wheel photos held (D-807). WpLayerFile now holds it before GD or Imagick reads a file (D-1761).
 */
final class PixelCapTest extends TestCase {

	private string $file = '';

	protected function setUp(): void {
		if ( ! function_exists( 'imagecreatefrompng' ) ) {
			self::markTestSkipped( 'Needs GD with PNG.' );
		}
		$this->file = (string) tempnam( sys_get_temp_dir(), 'cbuild-cap' );
		$image      = imagecreatetruecolor( 4, 3 );
		imagepng( $image, $this->file );
	}

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_image_sizes'] );
		if ( '' !== $this->file && is_file( $this->file ) ) {
			unlink( $this->file );
		}
	}

	public function test_a_layer_file_over_the_cap_or_of_no_known_size_is_not_decoded(): void {
		$GLOBALS['cbuild_test_image_sizes'][ $this->file ] = array( 4, 3 );
		self::assertInstanceOf( GdImage::class, WpLayerFile::gd( $this->file, 'image/png' ), 'within the cap, decoded' );

		$GLOBALS['cbuild_test_image_sizes'][ $this->file ] = array( 4097, 4096 );
		self::assertNull( WpLayerFile::gd( $this->file, 'image/png' ), 'over the cap, as its header says, refused before GD reads it' );
		self::assertNull( WpLayerFile::imagick( $this->file, 'image/png' ), 'and before Imagick does' );

		unset( $GLOBALS['cbuild_test_image_sizes'][ $this->file ] );
		self::assertNull( WpLayerFile::gd( $this->file, 'image/png' ), 'a file whose header gives no size can\'t be held to the cap (D-1090)' );
	}

	public function test_the_cap_is_counted_in_whole_pixels_at_4096_by_4096(): void {
		self::assertSame( 4096 * 4096, PixelCap::MOST );
		self::assertSame( PixelCap::MOST, WpWheelFaces::MOST_PIXELS, 'one cap for the layers and the wheel photos' );
		$GLOBALS['cbuild_test_image_sizes'][ $this->file ] = array( 4096, 4096 );
		self::assertTrue( PixelCap::holds( $this->file ), 'at the cap' );
		$GLOBALS['cbuild_test_image_sizes'][ $this->file ] = array( 10.5, 20.5 );
		self::assertSame( 200, PixelCap::of( $this->file ) );
		self::assertFalse( PixelCap::holds( $this->file, 199 ) );
		self::assertTrue( PixelCap::holds( $this->file, 200 ) );
	}

	public function test_the_wheel_photos_are_read_by_the_layers_libraries(): void {
		self::assertSame( WpLayerFile::LIBRARIES, ( new ReflectionProperty( WpWheelFaces::class, 'libraries' ) )->getValue( new WpWheelFaces() ), 'one list of libraries (S4-9)' );
	}
}
