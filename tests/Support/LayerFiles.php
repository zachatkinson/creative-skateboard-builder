<?php
/**
 * Layer images for the tests, drawn by GD.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

/**
 * A layer fixture is a block of one known colour on a transparent background, or on a white one, so a test can say
 * what the picture should show where. The files go in the system's temporary folder and an attachment copies them
 * into the uploads folder, from which `removeMade()` deletes them once the test ends: the attachments' rows go with
 * the test's transaction, and the files stayed behind (the 1.11.0 release audit's ALL-K2-12).
 */
final class LayerFiles {

	/**
	 * The files the attachments made in the uploads folder, each size of each.
	 *
	 * @var list<string>
	 */
	private static array $made = array();

	/**
	 * Draw an image and return its path.
	 *
	 * @param int    $width  Pixels across.
	 * @param int    $height Pixels along.
	 * @param bool   $clear  A transparent background (true) or a white one.
	 * @param string $type   `png`, `webp`, `avif` or `jpeg`.
	 * @param int    $colour The block's colour, as 0xRRGGBB.
	 */
	public static function draw( int $width, int $height, bool $clear = true, string $type = 'png', int $colour = 0x1f6feb ): string {
		$image = imagecreatetruecolor( $width, $height );
		imagealphablending( $image, false );
		imagesavealpha( $image, true );
		imagefill( $image, 0, 0, $clear ? imagecolorallocatealpha( $image, 0, 0, 0, 127 ) : imagecolorallocate( $image, 255, 255, 255 ) );
		$inset = max( 1, intdiv( min( $width, $height ), 10 ) );
		imagefilledrectangle( $image, $inset, $inset, $width - 1 - $inset, $height - 1 - $inset, imagecolorallocate( $image, ( $colour >> 16 ) & 0xff, ( $colour >> 8 ) & 0xff, $colour & 0xff ) );
		$path = sys_get_temp_dir() . '/cbuild-layer-' . wp_generate_password( 8, false ) . '.' . $type;
		match ( $type ) {
			'webp'  => imagewebp( $image, $path, 101 ),
			'avif'  => imageavif( $image, $path, 100 ),
			'jpeg'  => imagejpeg( $image, $path ),
			default => imagepng( $image, $path ),
		};
		return $path;
	}

	/**
	 * Draw an image and put it in the Media Library.
	 *
	 * @param int    $width  Pixels across.
	 * @param int    $height Pixels along.
	 * @param bool   $clear  A transparent background.
	 * @param string $type   `png`, `webp`, `avif` or `jpeg`.
	 * @return int The attachment's ID.
	 */
	public static function attachment( int $width, int $height, bool $clear = true, string $type = 'png' ): int {
		return self::upload( self::draw( $width, $height, $clear, $type ) );
	}

	/**
	 * A photo in the Media Library, WordPress's own test image (ALL-Q-6, D-2960).
	 *
	 * @return int The attachment's ID.
	 */
	public static function photo(): int {
		return self::upload( DIR_TESTDATA . '/images/canola.jpg', false );
	}

	/**
	 * A photo of one wheel, face on, on white or on a clear ground, in the Media Library: a red tread round a grey hub
	 * and a bearing's hole, the face the 3D view reads from a wheel's photo (D-807).
	 *
	 * @param int    $across The wheel's width in the photo, of 800.
	 * @param int    $down   Its height.
	 * @param string $type   `jpeg` or `png`.
	 * @param bool   $clear  A clear ground, for PNG.
	 * @return int The attachment's ID.
	 */
	public static function wheel( int $across = 700, int $down = 700, string $type = 'jpeg', bool $clear = false ): int {
		$image = imagecreatetruecolor( 800, 800 );
		imagealphablending( $image, false );
		imagesavealpha( $image, true );
		imagefill( $image, 0, 0, (int) ( $clear ? imagecolorallocatealpha( $image, 0, 0, 0, 127 ) : imagecolorallocate( $image, 255, 255, 255 ) ) );
		imagealphablending( $image, true );
		imagefilledellipse( $image, 400, 400, $across, $down, (int) imagecolorallocate( $image, 200, 30, 40 ) );
		imagefilledellipse( $image, 400, 400, intdiv( $across * 6, 10 ), intdiv( $down * 6, 10 ), (int) imagecolorallocate( $image, 60, 60, 60 ) );
		imagefilledellipse( $image, 400, 400, intdiv( $across, 5 ), intdiv( $down, 5 ), (int) imagecolorallocate( $image, 255, 255, 255 ) );
		return self::uploadedImage( $image, 'wheel', $type );
	}

	/**
	 * A photo of wheels face-on on white, each in its own cell of the grid, in the Media Library: a pack's photo, which
	 * a mixed pack's four faces are split from two by two (D-1954).
	 *
	 * @param list<array{int, int, int}> $treads Each wheel's tread, in reading order.
	 * @param int                        $across Cells across.
	 * @param int                        $down   Cells down.
	 * @return int The attachment's ID.
	 */
	public static function wheels( array $treads, int $across = 1, int $down = 1 ): int {
		$cell  = 400;
		$image = imagecreatetruecolor( $cell * $across, $cell * $down );
		imagefill( $image, 0, 0, (int) imagecolorallocate( $image, 255, 255, 255 ) );
		foreach ( $treads as $at => $tread ) {
			$x = ( $at % $across ) * $cell + 200;
			$y = intdiv( $at, $across ) * $cell + 200;
			imagefilledellipse( $image, $x, $y, 350, 350, (int) imagecolorallocate( $image, ...$tread ) );
			imagefilledellipse( $image, $x, $y, 210, 210, (int) imagecolorallocate( $image, 60, 60, 60 ) );
			imagefilledellipse( $image, $x, $y, 70, 70, (int) imagecolorallocate( $image, 255, 255, 255 ) );
		}
		$path = sys_get_temp_dir() . '/cbuild-pack-' . wp_generate_password( 8, false ) . '.png';
		imagepng( $image, $path );
		return self::upload( $path );
	}

	/**
	 * A photo the plugin samples, as a PNG of its 64 by 64 samples in the Media Library: one of tests/Fixtures/photos/,
	 * such as `wheel-white-53`, read back as the same grid (#266).
	 *
	 * @param string $name The fixture's name.
	 * @return int The attachment's ID.
	 */
	public static function sampled( string $name ): int {
		$bytes = base64_decode( (string) file_get_contents( dirname( __DIR__ ) . '/Fixtures/photos/' . $name . '.rgba.b64' ), true );
		$image = imagecreatetruecolor( 64, 64 );
		imagealphablending( $image, false );
		imagesavealpha( $image, true );
		foreach ( str_split( (string) $bytes, 4 ) as $at => $pixel ) {
			imagesetpixel( $image, $at % 64, intdiv( $at, 64 ), (int) imagecolorallocatealpha( $image, ord( $pixel[0] ), ord( $pixel[1] ), ord( $pixel[2] ), 127 - intdiv( ord( $pixel[3] ) * 127, 255 ) ) );
		}
		$path = sys_get_temp_dir() . '/cbuild-' . $name . '-' . wp_generate_password( 8, false ) . '.png';
		imagepng( $image, $path );
		return self::upload( $path );
	}

	/**
	 * Put an image a test drew in the Media Library, as a PNG or a JPEG at quality 90, as a part's photo.
	 *
	 * @param \GdImage $image The image.
	 * @param string   $name  What the file's name starts with, after `cbuild-`.
	 * @param string   $type  `png` or `jpeg`.
	 * @return int The attachment's ID.
	 */
	public static function uploadedImage( \GdImage $image, string $name, string $type ): int {
		$path = sys_get_temp_dir() . '/cbuild-' . $name . '-' . wp_generate_password( 8, false ) . '.' . $type;
		'png' === $type ? imagepng( $image, $path ) : imagejpeg( $image, $path, 90 );
		return self::upload( $path );
	}

	/**
	 * Put a file in the Media Library, tracked so `removeMade()` deletes what it made: a fixture of WordPress's, or an
	 * image a test wrote itself.
	 *
	 * @param string $path The file.
	 * @param bool   $temp Whether it is the test's own temporary file, deleted once copied.
	 * @return int The attachment's ID.
	 */
	public static function uploaded( string $path, bool $temp = true ): int {
		return self::upload( $path, $temp );
	}

	/**
	 * Write a plain near-black JPEG over a file, as a photo's bytes changed under the plugin's copy.
	 *
	 * @param string $file The file.
	 */
	public static function blacken( string $file ): void {
		$black = imagecreatetruecolor( 300, 300 );
		\PHPUnit\Framework\Assert::assertNotFalse( $black );
		imagefill( $black, 0, 0, (int) imagecolorallocate( $black, 34, 34, 38 ) );
		imagejpeg( $black, $file, 90 );
	}

	/**
	 * Delete every layer rendition in the uploads folder. `IntegrationTestCase::tear_down()` calls it, so no class's
	 * renditions outlive its rollback into the next (D-1960, the 1.13.0 audit's T2-16).
	 */
	public static function emptyRenditions(): void {
		foreach ( (array) glob( wp_get_upload_dir()['basedir'] . '/' . \CreativeBranding\SkateboardBuilder\Adapter\WpLayerRenditions::FOLDER . '/*' ) as $file ) {
			wp_delete_file( (string) $file );
		}
	}

	/**
	 * Delete every file the attachments made since the last call. `IntegrationTestCase::tear_down()` calls it.
	 */
	public static function removeMade(): void {
		foreach ( self::$made as $file ) {
			if ( is_file( $file ) ) {
				wp_delete_file( $file );
			}
		}
		self::$made = array();
	}

	/**
	 * Put a file in the Media Library, and note what it made in the uploads folder.
	 *
	 * @param string $path The file.
	 * @param bool   $temp Whether it is the test's own temporary file, deleted once copied.
	 * @return int The attachment's ID.
	 */
	private static function upload( string $path, bool $temp = true ): int {
		$id = (int) ( new \WP_UnitTest_Factory_For_Attachment() )->create_upload_object( $path );
		if ( $temp ) {
			unlink( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- The test's own file.
		}
		$file = (string) get_attached_file( $id );
		$meta = wp_get_attachment_metadata( $id );
		$made = array( $file );
		foreach ( is_array( $meta ) ? (array) ( $meta['sizes'] ?? array() ) : array() as $size ) {
			$made[] = dirname( $file ) . '/' . (string) ( $size['file'] ?? '' );
		}
		if ( is_array( $meta ) && isset( $meta['original_image'] ) ) {
			$made[] = dirname( $file ) . '/' . (string) $meta['original_image'];
		}
		self::$made = array_merge( self::$made, $made );
		return $id;
	}
}
