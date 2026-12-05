<?php
/**
 * A product photo's size and its grid of samples.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Adapter;

use CreativeBranding\SkateboardBuilder\Adapter\PhotoGrid;
use ErrorException;
use PHPUnit\Framework\TestCase;

/**
 * Split from WpWheelFaces in 1.8.0 (D-1953): the size the cap is held by, 0 for a side WordPress did not list, and the
 * grid by the first library that reads the file, each sample's red, green, blue and opacity from 0 to 255. The wheels'
 * faces and the parts' colours read a photo alike. Imagick's reading is WheelFacesTest's, in wp-env.
 */
final class PhotoGridTest extends TestCase {

	/**
	 * The files a test made.
	 *
	 * @var list<string>
	 */
	private array $files = array();

	protected function setUp(): void {
		if ( ! function_exists( 'imagecreatefromjpeg' ) || ! function_exists( 'imagecreatefrompng' ) ) {
			self::markTestSkipped( 'Needs GD with JPEG and PNG.' );
		}
	}

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_attachment_meta'], $GLOBALS['cbuild_test_image_sizes'], $GLOBALS['cbuild_test_mimes_read'] );
		foreach ( $this->files as $file ) {
			if ( is_file( $file ) ) {
				unlink( $file );
			}
		}
	}

	/**
	 * A new file's path, removed after the test.
	 */
	private function file(): string {
		$file          = (string) tempnam( sys_get_temp_dir(), 'cbuild-grid' );
		$this->files[] = $file;
		return $file;
	}

	/**
	 * A 4 by 4 JPEG of one red.
	 */
	private function jpeg(): string {
		$file  = $this->file();
		$image = imagecreatetruecolor( 4, 4 );
		imagefill( $image, 0, 0, (int) imagecolorallocate( $image, 255, 0, 0 ) );
		imagejpeg( $image, $file, 100 );
		return $file;
	}

	public function test_a_side_wordpress_did_not_list_is_0_and_no_missing_key_is_read(): void {
		$file = $this->jpeg();
		self::assertSame( array( 0, 0, 0 ), PhotoGrid::size( 7, $file ), 'no metadata: 0 each side' );

		$GLOBALS['cbuild_test_attachment_meta'][7] = array( 'height' => 600 );
		set_error_handler(
			static function ( int $level, string $message ): never {
				throw new ErrorException( $message, 0, $level ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- A test's failure.
			}
		);
		try {
			self::assertSame( array( 0, 600, 0 ), PhotoGrid::size( 7, $file ), 'a height with no width' );
		} finally {
			restore_error_handler();
		}

		$GLOBALS['cbuild_test_attachment_meta'][7] = array(
			'width'  => '800',
			'height' => 600,
		);
		self::assertSame( array( 0, 600, 0 ), PhotoGrid::size( 7, $file ), 'a width that is no number' );
	}

	public function test_the_grid_is_the_first_librarys_to_read_the_file_and_no_later_one_is_asked(): void {
		$file = $this->jpeg();
		$grid = PhotoGrid::grid( $file, array( 'gd', 'imagick' ), 1, 1 );
		self::assertIsArray( $grid, 'GD reads a JPEG' );
		self::assertCount( 1, $grid );
		self::assertCount( 1, $grid[0] );
		[ $red, $green, $blue, $alpha ] = $grid[0][0];
		self::assertGreaterThan( 240, $red );
		self::assertLessThan( 15, $green );
		self::assertLessThan( 15, $blue );
		self::assertSame( 255, $alpha, 'opaque' );
		self::assertSame( array( $file ), $GLOBALS['cbuild_test_mimes_read'] ?? null, 'Imagick not asked once GD has read it' );

		self::assertNull( PhotoGrid::grid( $file, array(), 1, 1 ), 'no library, no grid' );
	}

	// TEST-2 (the 1.8.0 release audit, D-2022): each library is asked by its own name, and a name it does not know asks
	// none. CI's mutation run has Imagick, which read a JPEG as GD did, so a mutant that swapped the two lived there.
	public function test_a_library_it_does_not_know_reads_nothing(): void {
		self::assertNull( PhotoGrid::grid( $this->jpeg(), array( 'vips' ), 1, 1 ) );
		self::assertIsArray( PhotoGrid::grid( $this->jpeg(), array( 'vips', 'gd' ), 1, 1 ), 'and the next is asked' );
	}

	// Run where Imagick is loaded, as in CI's mutation job; with no Imagick, nothing of it to read.
	public function test_imagick_alone_reads_a_jpeg_where_it_is_loaded(): void {
		if ( ! class_exists( \Imagick::class ) ) {
			self::markTestSkipped( 'Imagick is not loaded here.' );
		}
		$grid = PhotoGrid::grid( $this->jpeg(), array( 'imagick' ), 1, 1 );
		self::assertIsArray( $grid );
		self::assertGreaterThan( 240, $grid[0][0][0] ?? 0 );
	}

	// GD's alpha runs from 0, opaque, to 127, clear; the grid's from 0, clear, to 255, opaque. Each sample keeps its own
	// opacity, not blended over the black a new image starts as.
	public function test_each_sample_is_its_red_green_blue_and_opacity_as_gd_reads_them(): void {
		$file  = $this->file();
		$image = imagecreatetruecolor( 2, 2 );
		imagealphablending( $image, false );
		imagesavealpha( $image, true );
		imagefill( $image, 0, 0, (int) imagecolorallocatealpha( $image, 0x13, 0x35, 0x57, 65 ) );
		imagesetpixel( $image, 1, 1, (int) imagecolorallocatealpha( $image, 255, 255, 255, 127 ) );
		imagepng( $image, $file );
		$GLOBALS['cbuild_test_image_sizes'][ $file ] = array( 2, 2 );

		$seen = array( 0x13, 0x35, 0x57, 124 );
		self::assertSame( array( array( $seen, $seen ), array( $seen, array( 0, 0, 0, 0 ) ) ), PhotoGrid::grid( $file, array( 'gd' ), 2, 2 ) );
	}

	// A damaged JPEG makes GD warn as well as fail: the failure is the answer, so the warning is not shown, and the
	// error handler is put back after the decode.
	public function test_a_damaged_jpeg_is_no_grid_and_says_nothing_and_the_error_handler_is_put_back(): void {
		$whole = $this->jpeg();
		$file  = $this->file();
		$bytes = (string) file_get_contents( $whole );
		file_put_contents( $file, substr( $bytes, 0, intdiv( strlen( $bytes ) * 7, 10 ) ) );
		self::assertSame( 'image/jpeg', wp_get_image_mime( $file ), 'a JPEG by its first bytes' );
		unset( $GLOBALS['cbuild_test_mimes_read'] );
		$mine = static fn(): bool => false;
		set_error_handler( $mine );
		try {
			error_clear_last();
			ob_start();
			$grid = PhotoGrid::grid( $file, array( 'gd' ), 1, 1 );
			$said = (string) ob_get_clean();
			$now  = set_error_handler( null );
			restore_error_handler();
		} finally {
			restore_error_handler();
		}
		self::assertNull( $grid );
		self::assertNull( error_get_last(), 'no warning' );
		self::assertSame( '', $said );
		self::assertSame( $mine, $now, 'the handler before the decode is the one after it' );
	}
}
