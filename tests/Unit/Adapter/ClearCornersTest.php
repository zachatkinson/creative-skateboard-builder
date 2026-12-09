<?php
/**
 * Whether a layer image's corners are transparent.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Adapter;

use CreativeBranding\SkateboardBuilder\Adapter\ClearCorners;
use CreativeBranding\SkateboardBuilder\Adapter\WpLayerFile;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2141): the four corners, read by GD here and by Imagick where it is loaded with its PNG coder, as in CI's
 * mutation job.
 */
#[CoversClass( ClearCorners::class )]
final class ClearCornersTest extends TestCase {

	/**
	 * The files a test made.
	 *
	 * @var list<string>
	 */
	private array $files = array();

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_image_sizes'] );
		foreach ( $this->files as $file ) {
			if ( is_file( $file ) ) {
				unlink( $file );
			}
		}
	}

	/**
	 * A 4 by 3 PNG, clear but for its middle and the pixels named, which are opaque.
	 *
	 * @param list<array{int, int, int}> $pixels Each pixel's place and alpha, 0 opaque to 127 clear.
	 */
	private function png( array $pixels ): string {
		$file          = (string) tempnam( sys_get_temp_dir(), 'cbuild-corners' );
		$this->files[] = $file;
		$image         = imagecreatetruecolor( 4, 3 );
		imagealphablending( $image, false );
		imagesavealpha( $image, true );
		imagefill( $image, 0, 0, (int) imagecolorallocatealpha( $image, 0, 0, 0, 127 ) );
		imagesetpixel( $image, 1, 1, (int) imagecolorallocatealpha( $image, 200, 0, 0, 0 ) );
		foreach ( $pixels as [ $x, $y, $alpha ] ) {
			imagesetpixel( $image, $x, $y, (int) imagecolorallocatealpha( $image, 200, 0, 0, $alpha ) );
		}
		imagepng( $image, $file );
		$GLOBALS['cbuild_test_image_sizes'][ $file ] = array( 4, 3 );
		return $file;
	}

	/**
	 * Whether Imagick reads a PNG here.
	 */
	private static function imagick(): bool {
		return WpLayerFile::imagickReads( 'image/png' );
	}

	public function test_clear_corners_are_clear_whatever_is_between_them(): void {
		self::assertTrue( ClearCorners::of( array( 'gd' ), $this->png( array() ), 'image/png' ) );
		self::assertTrue( ClearCorners::of( array( 'imagick', 'gd' ), $this->png( array() ), 'image/png' ), 'the first library that reads it' );
	}

	/**
	 * Each corner.
	 *
	 * @return array<string, array{int, int, int}>
	 */
	public static function corners(): array {
		return array(
			'top left'                 => array( 0, 0, 0 ),
			'top right'                => array( 3, 0, 0 ),
			'bottom left'              => array( 0, 2, 0 ),
			'bottom right'             => array( 3, 2, 0 ),
			'bottom right, all but clear' => array( 3, 2, 126 ),
		);
	}

	#[DataProvider( 'corners' )]
	public function test_one_corner_not_clear_is_no_clear_background( int $x, int $y, int $alpha ): void {
		$file = $this->png( array( array( $x, $y, $alpha ) ) );

		self::assertFalse( ClearCorners::of( array( 'gd' ), $file, 'image/png' ) );
		if ( self::imagick() ) {
			self::assertFalse( ClearCorners::of( array( 'imagick' ), $file, 'image/png' ) );
		}
	}

	// A library is named by WordPress's image editors, which a shop's own may add to: one this does not know reads
	// nothing, though GD and Imagick could both read the type.
	public function test_a_library_it_does_not_know_reads_nothing(): void {
		self::assertNull( ClearCorners::of( array( 'vips' ), $this->png( array() ), 'image/png' ) );
		self::assertTrue( ClearCorners::of( array( 'vips', 'gd' ), $this->png( array() ), 'image/png' ), 'the next library that reads it' );
	}

	public function test_with_no_library_that_reads_it_or_no_file_it_reads_it_is_not_known(): void {
		$file = $this->png( array() );

		self::assertNull( ClearCorners::of( array(), $file, 'image/png' ) );
		self::assertNull( ClearCorners::of( array( 'gd' ), $file, 'image/gif' ) );
		self::assertSame( self::imagick() ? true : null, ClearCorners::of( array( 'imagick' ), $file, 'image/png' ) );
		unset( $GLOBALS['cbuild_test_image_sizes'][ $file ] );
		self::assertNull( ClearCorners::of( array( 'gd' ), $file, 'image/png' ), 'a file whose size its header does not give' );
		if ( self::imagick() ) {
			self::assertNull( ClearCorners::of( array( 'imagick' ), $file, 'image/png' ) );
		}
	}
}
