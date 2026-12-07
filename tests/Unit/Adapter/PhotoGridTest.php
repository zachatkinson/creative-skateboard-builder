<?php
/**
 * A product photo's size and its grid of samples.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Adapter;

use CreativeBranding\SkateboardBuilder\Adapter\PhotoGrid;
use CreativeBranding\SkateboardBuilder\Adapter\WpLayerFile;
use ErrorException;
use Imagick;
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
		// Each test's list of the files whose type was asked starts empty, whatever ran before it (D-2040).
		unset( $GLOBALS['cbuild_test_mimes_read'] );
	}

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_attachment_meta'], $GLOBALS['cbuild_test_image_sizes'], $GLOBALS['cbuild_test_mimes_read'], $GLOBALS['cbuild_test_attached_files'] );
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

	// Imagick samples a PNG through the layer images' reader (WpLayerFile, S4-9): the file shrunk to the grid with its
	// triangle filter, then each sample's red, green, blue and opacity in that order, row by row from the top left. The
	// photo is four squares of four colours, and the filter takes about a fifth of each sample from its neighbours, so
	// each sample is its own square's colour drawn toward theirs. Each channel of each colour is at least 50 from the
	// others and from 255, so a channel read from the wrong place, a row cut at the wrong length, a grid read off its
	// corner or a photo not shrunk at all is told apart (D-2040). Run where Imagick has its PNG coder, as in CI.
	public function test_imagick_samples_each_square_of_the_photo_by_its_own_channels_row_by_row(): void {
		if ( ! WpLayerFile::imagickReads( 'image/png' ) ) {
			self::markTestSkipped( 'Imagick with its PNG coder is not loaded here.' );
		}
		$file    = $this->file();
		$image   = imagecreatetruecolor( 4, 4 );
		$squares = array( array( 230, 20, 120 ), array( 20, 120, 230 ), array( 120, 230, 20 ), array( 230, 120, 20 ) );
		for ( $y = 0; $y < 4; $y++ ) {
			for ( $x = 0; $x < 4; $x++ ) {
				imagesetpixel( $image, $x, $y, (int) imagecolorallocate( $image, ...$squares[ 2 * intdiv( $y, 2 ) + intdiv( $x, 2 ) ] ) );
			}
		}
		imagepng( $image, $file );
		$GLOBALS['cbuild_test_image_sizes'][ $file ] = array( 4, 4 );

		$grid = PhotoGrid::grid( $file, array( 'imagick' ), 2, 2 );
		self::assertIsArray( $grid );
		$seen = array( array( array( 191, 60, 119, 255 ), array( 73, 110, 187, 255 ) ), array( array( 145, 189, 37, 255 ), array( 191, 131, 48, 255 ) ) );
		self::assertCount( 2, $grid, 'two rows' );
		foreach ( $seen as $y => $row ) {
			self::assertCount( 2, $grid[ $y ], "two samples in row {$y}" );
			foreach ( $row as $x => $sample ) {
				self::assertCount( 4, $grid[ $y ][ $x ], "four channels at {$x}, {$y}" );
				foreach ( $sample as $channel => $value ) {
					self::assertEqualsWithDelta( $value, $grid[ $y ][ $x ][ $channel ] ?? null, 8, "channel {$channel} at {$x}, {$y}" );
				}
			}
		}
	}

	// The two blur mutants on PhotoGrid::imagick()'s resizeImage() are listed as equivalent because the Imagick it runs on
	// ignores the blur for the triangle filter (D-2043). This holds that reason to the Imagick in hand: the same photo
	// shrunk with a blur of 0, 1 and 2 gives the same pixels. If an Imagick ever honours the blur, this fails, and the
	// listing goes, so the two mutants are made and killed again (D-2044).
	public function test_the_imagick_in_hand_shrinks_alike_whatever_the_blur_so_the_blur_mutants_stay_equivalent(): void {
		if ( ! WpLayerFile::imagickReads( 'image/png' ) ) {
			self::markTestSkipped( 'Imagick with its PNG coder is not loaded here.' );
		}
		$file  = $this->file();
		$image = imagecreatetruecolor( 9, 7 );
		for ( $y = 0; $y < 7; $y++ ) {
			for ( $x = 0; $x < 9; $x++ ) {
				imagesetpixel( $image, $x, $y, (int) imagecolorallocate( $image, ( 37 * $x ) % 256, ( 53 * $y ) % 256, ( 29 * ( $x + $y ) ) % 256 ) );
			}
		}
		imagepng( $image, $file );
		$shrunk  = static function ( float $blur ) use ( $file ): string {
			$picture = new Imagick( $file );
			$picture->resizeImage( 3, 2, Imagick::FILTER_TRIANGLE, $blur );
			return implode( ',', $picture->exportImagePixels( 0, 0, 3, 2, 'RGBA', Imagick::PIXEL_CHAR ) );
		};
		$version = Imagick::getVersion()['versionString'];
		self::assertSame( $shrunk( 1 ), $shrunk( 0 ), "a blur of 0 shrinks as 1 does, on {$version}" );
		self::assertSame( $shrunk( 1 ), $shrunk( 2 ), "a blur of 2 shrinks as 1 does, on {$version}" );
	}

	// A file of no image type has no coder: Imagick is not asked, and there is no grid. WordPress gives false for its
	// type, which is read as no type (D-2040).
	public function test_a_file_of_no_image_type_is_no_grid_by_imagick(): void {
		$file = $this->file();
		file_put_contents( $file, str_repeat( 'Not a photo. ', 100 ) );
		self::assertFalse( wp_get_image_mime( $file ) );
		self::assertNull( PhotoGrid::grid( $file, array( 'imagick' ), 1, 1 ) );
	}

	// With no Imagick loaded, its JPEG reader reads nothing and asks nothing of the missing class (D-2040).
	public function test_imagick_reads_no_jpeg_where_it_is_not_loaded(): void {
		if ( class_exists( \Imagick::class ) ) {
			self::markTestSkipped( 'Imagick is loaded here.' );
		}
		self::assertNull( PhotoGrid::grid( $this->jpeg(), array( 'imagick' ), 1, 1 ) );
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

	// TEST-1 (D-2140): the photo read is WordPress's medium size beside the file, where it can be read, else the file.
	public function test_the_photo_read_is_the_medium_size_where_it_is_readable_and_else_the_whole_file(): void {
		$whole = $this->jpeg();
		$dir   = dirname( $whole );
		$small = $this->jpeg();
		self::assertNull( PhotoGrid::path( 7 ), 'no file' );
		$GLOBALS['cbuild_test_attached_files'][7] = '';
		self::assertNull( PhotoGrid::path( 7 ), 'a file of no name' );

		$GLOBALS['cbuild_test_attached_files'][7]  = $whole;
		self::assertSame( $whole, PhotoGrid::path( 7 ), 'no sizes listed' );
		$GLOBALS['cbuild_test_attachment_meta'][7] = array( 'sizes' => array( 'medium' => array( 'file' => basename( $small ) ) ) );
		self::assertSame( $dir . '/' . basename( $small ), PhotoGrid::path( 7 ), 'the medium size, beside the file' );
		$GLOBALS['cbuild_test_attachment_meta'][7] = array( 'sizes' => array( 'medium' => array( 'file' => 'gone-' . basename( $small ) ) ) );
		self::assertSame( $whole, PhotoGrid::path( 7 ), 'a medium size not there' );
		$GLOBALS['cbuild_test_attachment_meta'][7] = array( 'sizes' => array( 'medium' => array( 'file' => 5 ) ) );
		self::assertSame( $whole, PhotoGrid::path( 7 ), 'a medium size of no name' );
		$GLOBALS['cbuild_test_attachment_meta'][7] = array( 'sizes' => array( 'large' => array( 'file' => basename( $small ) ) ) );
		self::assertSame( $whole, PhotoGrid::path( 7 ), 'no medium size' );

		$GLOBALS['cbuild_test_attached_files'][7] = $whole . '.gone';
		self::assertNull( PhotoGrid::path( 7 ), 'neither there' );
	}

	public function test_a_grid_gd_cannot_make_is_none(): void {
		set_error_handler( static fn(): bool => true );
		try {
			$grid = PhotoGrid::grid( $this->jpeg(), array( 'gd' ), 50000, 50000 );
		} finally {
			restore_error_handler();
		}
		self::assertNull( $grid, 'GD refuses an image past its memory\'s bounds' );
	}
}
