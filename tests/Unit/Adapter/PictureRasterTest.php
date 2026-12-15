<?php
/**
 * A build's picture drawn to a file.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Adapter;

use Closure;
use CreativeBranding\SkateboardBuilder\Adapter\PictureRaster;
use CreativeBranding\SkateboardBuilder\Adapter\WpLayerFile;
use CreativeBranding\SkateboardBuilder\Domain\Picture\Canvas;
use CreativeBranding\SkateboardBuilder\Domain\Picture\Composition;
use CreativeBranding\SkateboardBuilder\Domain\Picture\Placement;
use GdImage;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

/**
 * TEST-1 (D-2140): the library a picture is drawn with, and what GD draws: a white canvas, each layer at its place and
 * size over it, a blurred one averaged down to its cells and scaled back up smoothly (D-309). The pictures are JPEG or
 * WebP at QUALITY, so a colour is read within a margin. Imagick's half runs where Imagick is loaded, as in CI's
 * mutation job. GD's blur scales by bicubic where GD gives it, as the GD bundled with PHP does, and by Catmull-Rom
 * where it refuses bicubic, as a PHP built against the system's libgd 2.3.3 does (#265): a scaler that refuses
 * bicubic stands in for that GD wherever the suite runs.
 */
#[CoversClass( PictureRaster::class )]
final class PictureRasterTest extends TestCase {

	/**
	 * The files a test made.
	 *
	 * @var list<string>
	 */
	private array $files = array();

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_image_sizes'], $GLOBALS['cbuild_test_mimes_read'] );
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
		$file          = (string) tempnam( sys_get_temp_dir(), 'cbuild-raster' );
		$this->files[] = $file;
		return $file;
	}

	/**
	 * A layer's PNG, 4 by 4, each pixel from a function of its place, as GD's colour with its opacity.
	 *
	 * @param Closure(int, int): int $pixel The colour at x, y.
	 */
	private function layer( Closure $pixel ): string {
		$image = imagecreatetruecolor( 4, 4 );
		imagealphablending( $image, false );
		imagesavealpha( $image, true );
		for ( $y = 0; $y < 4; $y++ ) {
			for ( $x = 0; $x < 4; $x++ ) {
				imagesetpixel( $image, $x, $y, $pixel( $x, $y ) );
			}
		}
		$file = $this->file();
		imagepng( $image, $file );
		$GLOBALS['cbuild_test_image_sizes'][ $file ] = array( 4, 4 );
		return $file;
	}

	/**
	 * A layer whose top left and bottom right quarters are black and the others clear.
	 */
	private function quarters(): string {
		return $this->layer( static fn( int $x, int $y ): int => ( $x < 2 ) === ( $y < 2 ) ? 0x000000 : 0x7F000000 );
	}

	/**
	 * A composition of these placements on a canvas.
	 *
	 * @param Canvas           $canvas     The canvas.
	 * @param list<Placement> $placements What is placed on it.
	 */
	private static function composition( Canvas $canvas, array $placements ): Composition {
		$make = Closure::bind( static fn(): Composition => new Composition( $canvas, $placements ), null, Composition::class );
		return $make();
	}

	/**
	 * Draw with GD and read the picture back.
	 *
	 * @param Canvas                                  $canvas The canvas.
	 * @param list<array{Placement, string, string}> $files  Each placement with its layer's file and type.
	 * @return array{bool, GdImage|null, string}
	 */
	private function drawn( Canvas $canvas, array $files, string $library = 'gd' ): array {
		$path = $this->file();
		$done = ( new PictureRaster() )->draw( self::composition( $canvas, array_map( static fn( array $one ): Placement => $one[0], $files ) ), $files, $path, $library );
		if ( ! $done || 0 === (int) filesize( $path ) ) {
			return array( $done, null, '' );
		}
		$type  = (string) ( getimagesize( $path )['mime'] ?? '' );
		$image = 'image/webp' === $type ? imagecreatefromwebp( $path ) : imagecreatefromjpeg( $path );
		return array( $done, false === $image ? null : $image, $type );
	}

	/**
	 * A pixel's grey: the mean of its red, green and blue.
	 *
	 * @param GdImage $image The picture.
	 * @param int     $x     Across.
	 * @param int     $y     Down.
	 */
	private static function grey( GdImage $image, int $x, int $y ): int {
		$colour = imagecolorat( $image, $x, $y );
		return intdiv( ( ( $colour >> 16 ) & 0xFF ) + ( ( $colour >> 8 ) & 0xFF ) + ( $colour & 0xFF ), 3 );
	}

	/**
	 * GD's imagescale(), refusing bicubic as a PHP built against the system's libgd 2.3.3 does (#265), and noting each
	 * mode it is asked for.
	 *
	 * @param list<int> $asked The modes asked for.
	 * @return \Closure(GdImage, int, int, int): (GdImage|false)
	 */
	private static function noBicubic( array &$asked ): \Closure {
		return static function ( GdImage $image, int $width, int $height, int $mode ) use ( &$asked ) {
			$asked[] = $mode;
			return IMG_BICUBIC === $mode ? false : imagescale( $image, $width, $height, $mode );
		};
	}

	/**
	 * The modes this GD is asked for, in order: bicubic first only where GD is PHP's bundled one (D-2176).
	 *
	 * @return list<int>
	 */
	private static function modes(): array {
		return 1 === GD_BUNDLED ? array( IMG_BICUBIC, IMG_CATMULLROM ) : array( IMG_CATMULLROM );
	}

	/**
	 * Whether GD scales by bicubic here.
	 */
	private static function bicubic(): bool {
		if ( 1 !== GD_BUNDLED ) {
			return false; // A system libgd's bicubic crashes PHP on x64 with Xdebug loaded (D-2176): never asked.
		}
		$small = imagecreatetruecolor( 2, 2 );
		return false !== imagescale( $small, 4, 4, IMG_BICUBIC );
	}

	public function test_a_picture_is_drawn_with_the_first_library_that_reads_every_layer_and_writes_its_type(): void {
		$gd = new PictureRaster( array( 'gd' ) );
		self::assertSame( 'gd', $gd->library( 'image/jpeg' ), 'a PNG and a WebP layer, when none is named' );
		self::assertSame( 'gd', $gd->library( 'image/webp', 'image/png', 'image/webp' ) );
		self::assertNull( $gd->library( 'image/jpeg', 'image/png', 'image/gif' ), 'a layer GD does not read' );
		self::assertNull( $gd->library( 'image/jpeg', 'image/jpeg' ) );
		self::assertNull( ( new PictureRaster( array() ) )->library( 'image/jpeg' ), 'no library' );
		self::assertNull( ( new PictureRaster( array( 'vips' ) ) )->library( 'image/jpeg' ), 'one it does not know' );
		self::assertSame( 'gd', ( new PictureRaster() )->library( 'image/jpeg' ), 'GD first, by default' );

		$imagick = class_exists( \Imagick::class ) && WpLayerFile::imagickReads( 'image/png' ) && WpLayerFile::imagickReads( 'image/webp' ) && array() !== \Imagick::queryFormats( 'JPEG' ) ? 'imagick' : null;
		self::assertSame( $imagick, ( new PictureRaster( array( 'imagick' ) ) )->library( 'image/jpeg' ) );
		self::assertSame( $imagick ?? 'gd', ( new PictureRaster( array( 'imagick', 'gd' ) ) )->library( 'image/jpeg' ), 'Imagick where it can, and GD after' );
		self::assertNull( ( new PictureRaster( array( 'imagick' ) ) )->library( 'image/jpeg', 'image/gif' ), 'a layer Imagick does not read' );
	}

	public function test_a_blurred_layer_is_averaged_to_six_cells_across_its_shorter_side(): void {
		$cells = ( new ReflectionMethod( PictureRaster::class, 'cells' ) )->getClosure();
		self::assertNotNull( $cells );
		self::assertSame( array( 12, 6 ), $cells( 24, 12 ) );
		self::assertSame( array( 6, 12 ), $cells( 12, 24 ) );
		self::assertSame( array( 6, 6 ), $cells( 10, 10 ) );
		self::assertSame( array( 8, 6 ), $cells( 11, 8 ), '8.25 is 8' );
		self::assertSame( array( 10, 6 ), $cells( 13, 8 ), '9.75 is 10' );
		self::assertSame( array( 6, 9 ), $cells( 2, 3 ), '9 is 9' );
		self::assertSame( array( 6, 8 ), $cells( 8, 11 ), 'down, 8.25 is 8' );
		self::assertSame( array( 6, 10 ), $cells( 8, 13 ), 'down, 9.75 is 10' );
		self::assertSame( array( 6, 6 ), $cells( 0, 0 ), 'a side of none counts as one' );
		self::assertSame( array( 6, 30 ), $cells( 0, 5 ) );
		self::assertSame( array( 30, 6 ), $cells( 5, -1 ) );
	}

	/**
	 * A layer black on its left two columns and clear on the rest, and GD's blur, the private gdBlurred() as a closure.
	 *
	 * @return array{GdImage, Closure}
	 */
	private function blurOfHalfClear(): array {
		$layer = imagecreatefrompng( $this->layer( static fn( int $x ): int => $x < 2 ? 0x000000 : 0x7F000000 ) );
		self::assertInstanceOf( GdImage::class, $layer );
		$blur = ( new ReflectionMethod( PictureRaster::class, 'gdBlurred' ) )->getClosure();
		self::assertNotNull( $blur );
		return array( $layer, $blur );
	}

	public function test_gd_blurs_a_layer_at_its_drawn_size_keeping_its_shape_and_its_transparency(): void {
		list( $layer, $blur ) = $this->blurOfHalfClear();
		$asked   = array();
		$scalers = array(
			'GD here'         => imagescale( ... ),
			'GD with no bicubic' => self::noBicubic( $asked ),
		);
		foreach ( $scalers as $gd => $scale ) {
			if ( 'GD here' === $gd && ! self::bicubic() ) {
				continue;
			}
			$blurred = $blur( $layer, 24, 12, $scale );
			self::assertInstanceOf( GdImage::class, $blurred, $gd );
			self::assertSame( array( 24, 12 ), array( imagesx( $blurred ), imagesy( $blurred ) ), $gd );
			$alpha = static fn( int $x, int $y ): int => ( imagecolorat( $blurred, $x, $y ) >> 24 ) & 0x7F;
			self::assertLessThan( 10, $alpha( 0, 6 ), $gd . ': the black half stays opaque' );
			self::assertGreaterThan( 117, $alpha( 23, 6 ), $gd . ': and the clear half clear, not black' );
			self::assertGreaterThan( 20, $alpha( 11, 6 ), $gd );
			self::assertLessThan( 107, $alpha( 11, 6 ), $gd . ': and between them a soft edge' );
			self::assertTrue( imageistruecolor( $blurred ), $gd );
			$one = $blur( $layer, 1, 1, $scale );
			self::assertInstanceOf( GdImage::class, $one, $gd );
			self::assertSame( array( 1, 1 ), array( imagesx( $one ), imagesy( $one ) ), $gd . ': a pixel blurred is a pixel' );
		}
		$modes = self::modes();
		self::assertSame( array_merge( $modes, $modes ), $asked, "the smoothest this GD is asked for first, then Catmull-Rom, at each blur (D-2176)" );
	}

	public function test_gd_scales_a_blur_by_bicubic_where_it_can_and_gives_none_where_no_smooth_mode_is_given(): void {
		list( $layer, $blur ) = $this->blurOfHalfClear();
		$asked  = array();
		$scaled = imagecreatetruecolor( 24, 12 );
		$any    = static function ( GdImage $image, int $width, int $height, int $mode ) use ( &$asked, $scaled ) {
			$asked[] = array( imagesx( $image ), imagesy( $image ), $width, $height, $mode );
			return $scaled;
		};
		self::assertSame( $scaled, $blur( $layer, 24, 12, $any ) );
		self::assertSame( array( array( 12, 6, 24, 12, self::modes()[0] ) ), $asked, 'the first mode alone, where GD gives it: the cells scaled to the drawn size' );
		$asked = array();
		$blur( $layer, 0, -3, $any );
		self::assertSame( array( array( 6, 6, 1, 1, self::modes()[0] ) ), $asked, 'a side of none or less is scaled to one' );
		$asked = array();
		$none  = static function ( GdImage $image, int $width, int $height, int $mode ) use ( &$asked ) {
			$asked[] = $mode;
			return false;
		};
		self::assertNull( $blur( $layer, 24, 12, $none ), 'no smooth mode, no blur' );
		self::assertSame( self::modes(), $asked, 'each tried once' );
	}

	public function test_gd_draws_a_white_canvas_of_the_pictures_size_and_type(): void {
		[ $done, $image, $type ] = $this->drawn( new Canvas( 1, 1, 'image/jpeg' ), array() );
		self::assertTrue( $done );
		self::assertInstanceOf( GdImage::class, $image );
		self::assertSame( 'image/jpeg', $type );
		self::assertSame( array( 1, 1 ), array( imagesx( $image ), imagesy( $image ) ) );
		self::assertSame( 0xFFFFFF, imagecolorat( $image, 0, 0 ) & 0xFFFFFF, 'white, exactly' );

		[ $done, $image, $type ] = $this->drawn( new Canvas( 3, 2, 'image/webp' ), array() );
		self::assertTrue( $done );
		self::assertInstanceOf( GdImage::class, $image );
		self::assertSame( 'image/webp', $type );
		self::assertSame( array( 3, 2 ), array( imagesx( $image ), imagesy( $image ) ) );
		self::assertGreaterThan( 250, self::grey( $image, 2, 1 ) );
	}

	public function test_gd_draws_each_layer_at_its_place_and_size_over_the_white(): void {
		$layer = $this->quarters();
		[ $done, $image ] = $this->drawn(
			new Canvas( 40, 24, 'image/jpeg' ),
			array( array( new Placement( 1, '', 4, 2, 16, 16 ), $layer, 'image/png' ) )
		);
		self::assertTrue( $done );
		self::assertInstanceOf( GdImage::class, $image );
		// The layer's pixels are four of the picture's a side: its top left quarter is 4 to 11 across and 2 to 9 down.
		$expected = array(
			array( 2, 6, 'white' ),
			array( 5, 6, 'black' ),
			array( 10, 6, 'black' ),
			array( 13, 6, 'white' ),
			array( 18, 6, 'white' ),
			array( 6, 3, 'black' ),
			array( 6, 8, 'black' ),
			array( 6, 11, 'white' ),
			array( 6, 16, 'white' ),
			array( 13, 11, 'black' ),
			array( 18, 16, 'black' ),
			array( 22, 16, 'white' ),
			array( 18, 20, 'white' ),
			array( 6, 0, 'white' ),
		);
		foreach ( $expected as [ $x, $y, $colour ] ) {
			$grey = self::grey( $image, $x, $y );
			self::assertTrue( 'black' === $colour ? $grey < 70 : $grey > 190, $x . ',' . $y . ' ' . $colour . ': ' . $grey );
		}
	}

	public function test_gd_draws_a_blurred_layer_once_at_its_place(): void {
		$half = $this->layer( static fn(): int => 0x3F000000 );
		[ $done, $image ] = $this->drawn(
			new Canvas( 40, 24, 'image/jpeg' ),
			array(
				array( new Placement( 1, '', 10, 4, 20, 16, true ), $half, 'image/png' ),
				array( new Placement( 2, '', 32, 0, 8, 8 ), $this->quarters(), 'image/png' ),
			)
		);
		self::assertTrue( $done, 'a picture, whether GD here scales by bicubic or not (#265)' );
		self::assertInstanceOf( GdImage::class, $image );
		foreach ( array( array( 10, 4 ), array( 29, 19 ), array( 20, 12 ), array( 10, 19 ), array( 29, 4 ) ) as [ $x, $y ] ) {
			$grey = self::grey( $image, $x, $y );
			self::assertGreaterThan( 100, $grey, $x . ',' . $y . ' half black over white, drawn once' );
			self::assertLessThan( 160, $grey, $x . ',' . $y . ' half black over white, drawn once' );
		}
		foreach ( array( array( 8, 12 ), array( 32, 12 ), array( 20, 1 ), array( 20, 22 ) ) as [ $x, $y ] ) {
			self::assertGreaterThan( 200, self::grey( $image, $x, $y ), $x . ',' . $y . ' outside it' );
		}
		self::assertLessThan( 70, self::grey( $image, 33, 1 ), 'and the layer after it drawn' );
	}

	public function test_bicubic_is_asked_of_php_s_bundled_gd_alone_and_a_system_libgd_scales_by_catmull_rom(): void {
		// libgd 2.3.3's bicubic reads past its buffers: it refuses on ARM (#265) and crashes PHP on x64 with Xdebug loaded
		// (CI from 7021e7d7 on), so it is never asked of a system libgd (D-2176).
		$smooth = ( new ReflectionMethod( PictureRaster::class, 'smoothing' ) )->getClosure();
		self::assertNotNull( $smooth );
		self::assertSame( array( IMG_BICUBIC, IMG_CATMULLROM ), $smooth( true ), "PHP's bundled GD" );
		self::assertSame( array( IMG_CATMULLROM ), $smooth( false ), 'a system libgd' );
	}

	public function test_gd_blurs_a_layers_colours_four_times(): void {
		$layer = imagecreatefrompng( $this->layer( static fn( int $x ): int => $x < 2 ? 0xFF0000 : 0x0000FF ) );
		self::assertInstanceOf( GdImage::class, $layer );
		$blur = ( new ReflectionMethod( PictureRaster::class, 'gdBlurred' ) )->getClosure();
		self::assertNotNull( $blur );
		$asked = array();
		// PHP's bundled GD by bicubic: three passes give 228 and 24 here, five 217 and 34, none 253 and 3. By
		// Catmull-Rom, the bundled GD and the system's libgd 2.3.3 give 232 and 22 (#265).
		$expected = array( 'by Catmull-Rom' => array( self::noBicubic( $asked ), 232, 22 ) );
		if ( self::bicubic() ) {
			$expected['by bicubic'] = array( imagescale( ... ), 222, 29 );
		}
		foreach ( $expected as $by => [ $scale, $reddish, $bluish ] ) {
			$blurred = $blur( $layer, 24, 12, $scale );
			self::assertInstanceOf( GdImage::class, $blurred );
			$red = static fn( int $x ): int => ( imagecolorat( $blurred, $x, 6 ) >> 16 ) & 0xFF;
			self::assertEqualsWithDelta( $reddish, $red( 9 ), 2, $by . ': red, a little blue in it' );
			self::assertEqualsWithDelta( $bluish, $red( 13 ), 2, $by . ': blue, a little red in it' );
		}
	}

	public function test_a_layer_gd_cannot_read_is_no_picture(): void {
		$broken = $this->file();
		file_put_contents( $broken, 'no image' );
		$GLOBALS['cbuild_test_image_sizes'][ $broken ] = array( 4, 4 );
		$canvas = new Canvas( 10, 10, 'image/jpeg' );
		self::assertFalse( $this->drawn( $canvas, array( array( new Placement( 1, '', 0, 0, 4, 4 ), $broken, 'image/png' ) ) )[0] );
		self::assertFalse( $this->drawn( $canvas, array( array( new Placement( 1, '', 0, 0, 4, 4, true ), $broken, 'image/png' ) ) )[0], 'blurred' );
		self::assertFalse( $this->drawn( $canvas, array( array( new Placement( 1, '', 0, 0, 4, 4 ), $this->quarters(), 'image/png' ), array( new Placement( 2, '', 0, 0, 4, 4 ), $broken, 'image/png' ) ) )[0], 'the second' );
	}

	public function test_imagick_draws_each_layer_at_its_place_over_white_where_it_is_loaded(): void {
		if ( 'imagick' !== ( new PictureRaster( array( 'imagick' ) ) )->library( 'image/jpeg' ) ) {
			self::markTestSkipped( 'Imagick with its PNG, WebP and JPEG coders is not loaded here.' );
		}
		[ $done, $image, $type ] = $this->drawn(
			new Canvas( 40, 24, 'image/jpeg' ),
			array( array( new Placement( 1, '', 4, 2, 16, 16 ), $this->quarters(), 'image/png' ) ),
			'imagick'
		);
		self::assertTrue( $done );
		self::assertInstanceOf( GdImage::class, $image );
		self::assertSame( 'image/jpeg', $type );
		self::assertSame( array( 40, 24 ), array( imagesx( $image ), imagesy( $image ) ) );
		foreach ( array( array( 2, 6, 'white' ), array( 6, 6, 'black' ), array( 16, 6, 'white' ), array( 6, 16, 'white' ), array( 16, 16, 'black' ), array( 30, 12, 'white' ) ) as [ $x, $y, $colour ] ) {
			$grey = self::grey( $image, $x, $y );
			self::assertTrue( 'black' === $colour ? $grey < 70 : $grey > 190, $x . ',' . $y . ' ' . $colour . ': ' . $grey );
		}

		[ $done, $image, $type ] = $this->drawn(
			new Canvas( 40, 24, 'image/webp' ),
			array( array( new Placement( 1, '', 10, 4, 20, 16, true ), $this->layer( static fn(): int => 0x3F000000 ), 'image/png' ) ),
			'imagick'
		);
		self::assertTrue( $done );
		self::assertInstanceOf( GdImage::class, $image );
		self::assertSame( 'image/webp', $type );
		$grey = self::grey( $image, 20, 12 );
		self::assertGreaterThan( 100, $grey, 'half black over white' );
		self::assertLessThan( 160, $grey );
		self::assertGreaterThan( 200, self::grey( $image, 4, 12 ), 'outside it' );

		$broken = $this->file();
		file_put_contents( $broken, 'no image' );
		$GLOBALS['cbuild_test_image_sizes'][ $broken ] = array( 4, 4 );
		self::assertFalse( $this->drawn( new Canvas( 10, 10, 'image/jpeg' ), array( array( new Placement( 1, '', 0, 0, 4, 4 ), $broken, 'image/png' ) ), 'imagick' )[0] );
	}
}
