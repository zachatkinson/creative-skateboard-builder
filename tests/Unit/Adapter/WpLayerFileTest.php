<?php
/**
 * A layer image's file, and the libraries that read it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Adapter;

use CreativeBranding\SkateboardBuilder\Adapter\WpLayerFile;
use GdImage;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2140): the file a layer is read from is the attachment's own where a library given reads its type, else
 * the original WordPress kept of it, and GD decodes a PNG, a WebP or an AVIF quietly. The attachment's files are the
 * shims'; Imagick's half runs where Imagick is loaded with its coders, as in CI's mutation job.
 */
#[CoversClass( WpLayerFile::class )]
final class WpLayerFileTest extends TestCase {

	/**
	 * The files a test made.
	 *
	 * @var list<string>
	 */
	private array $files = array();

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_attached_files'], $GLOBALS['cbuild_test_original_files'], $GLOBALS['cbuild_test_mimes_read'], $GLOBALS['cbuild_test_image_sizes'] );
		foreach ( $this->files as $file ) {
			if ( is_file( $file ) ) {
				unlink( $file );
			}
		}
	}

	/**
	 * A 3 by 2 image of one colour, written by GD.
	 *
	 * @param string $type Its type: png, webp, avif, gif or jpeg.
	 */
	private function image( string $type ): string {
		$file          = (string) tempnam( sys_get_temp_dir(), 'cbuild-layer' );
		$this->files[] = $file;
		$image         = imagecreatetruecolor( 3, 2 );
		imagefill( $image, 0, 0, 0x336699 );
		match ( $type ) {
			'png'  => imagepng( $image, $file ),
			'webp' => imagewebp( $image, $file ),
			'avif' => imageavif( $image, $file ),
			'gif'  => imagegif( $image, $file ),
			default => imagejpeg( $image, $file ),
		};
		// Its size from its header, which PixelCap holds to the cap before a library decodes it.
		$GLOBALS['cbuild_test_image_sizes'][ $file ] = array( 3, 2 );
		return $file;
	}

	public function test_gd_reads_a_png_a_webp_and_an_avif_where_it_can_and_nothing_else(): void {
		self::assertSame( function_exists( 'imagecreatefrompng' ), WpLayerFile::gdReads( 'image/png' ) );
		self::assertSame( function_exists( 'imagecreatefromwebp' ), WpLayerFile::gdReads( 'image/webp' ) );
		self::assertSame( function_exists( 'imagecreatefromavif' ) && 0 !== ( imagetypes() & IMG_AVIF ), WpLayerFile::gdReads( 'image/avif' ) );
		self::assertFalse( WpLayerFile::gdReads( 'image/jpeg' ) );
		self::assertFalse( WpLayerFile::gdReads( 'image/gif' ) );
		self::assertFalse( WpLayerFile::gdReads( '' ) );
		self::assertTrue( WpLayerFile::gdReads( 'image/png' ), 'GD with PNG, as everywhere the suite runs' );
	}

	public function test_imagick_reads_only_the_layer_types_it_has_a_coder_for(): void {
		self::assertFalse( WpLayerFile::imagickReads( 'image/jpeg' ), 'no layer type' );
		self::assertFalse( WpLayerFile::imagickReads( 'image/gif' ) );
		$loaded = class_exists( \Imagick::class );
		foreach ( array(
			'image/png'  => 'PNG',
			'image/webp' => 'WEBP',
			'image/avif' => 'AVIF',
		) as $type => $coder ) {
			self::assertSame( $loaded && array() !== \Imagick::queryFormats( $coder ), WpLayerFile::imagickReads( $type ), $type );
		}
	}

	public function test_a_type_is_read_where_any_library_given_reads_it(): void {
		self::assertTrue( WpLayerFile::reads( 'image/png', array( 'gd' ) ) );
		self::assertTrue( WpLayerFile::reads( 'image/png', array( 'imagick', 'gd' ) ), 'the second' );
		self::assertTrue( WpLayerFile::reads( 'image/png' ), 'both, by default' );
		self::assertFalse( WpLayerFile::reads( 'image/png', array() ), 'none given' );
		self::assertFalse( WpLayerFile::reads( 'image/gif', array( 'gd' ) ) );
		self::assertSame( WpLayerFile::imagickReads( 'image/png' ), WpLayerFile::reads( 'image/png', array( 'imagick' ) ) );
	}

	public function test_gd_decodes_each_type_it_reads_and_a_damaged_file_quietly(): void {
		foreach ( array( 'png', 'webp', 'avif' ) as $type ) {
			if ( WpLayerFile::gdReads( 'image/' . $type ) ) {
				$image = WpLayerFile::gd( $this->image( $type ), 'image/' . $type );
				self::assertInstanceOf( GdImage::class, $image, $type );
				self::assertSame( array( 3, 2 ), array( imagesx( $image ), imagesy( $image ) ) );
				$colour = imagecolorat( $image, 1, 1 );
				self::assertEqualsWithDelta( array( 0x33, 0x66, 0x99 ), array( ( $colour >> 16 ) & 0xFF, ( $colour >> 8 ) & 0xFF, $colour & 0xFF ), 8, $type . ' read as itself' );
			}
		}
		self::assertNull( WpLayerFile::gd( $this->image( 'png' ), 'image/gif' ), 'a type GD does not read' );
		self::assertNull( WpLayerFile::gd( $this->image( 'webp' ), 'image/png' ), 'a WebP named a PNG is not decoded as one' );
		self::assertNull( WpLayerFile::gd( $this->image( 'png' ), 'image/webp' ), 'nor a PNG as a WebP' );

		$whole = $this->image( 'png' );
		$cut   = (string) tempnam( sys_get_temp_dir(), 'cbuild-layer' );
		$this->files[] = $cut;
		$bytes = (string) file_get_contents( $whole );
		file_put_contents( $cut, substr( $bytes, 0, 40 ) );
		$GLOBALS['cbuild_test_image_sizes'][ $cut ] = array( 3, 2 );
		$mine = static fn(): bool => false;
		set_error_handler( $mine );
		try {
			error_clear_last();
			ob_start();
			$image = WpLayerFile::gd( $cut, 'image/png' );
			$said  = (string) ob_get_clean();
			$now   = set_error_handler( null );
			restore_error_handler();
		} finally {
			restore_error_handler();
		}
		self::assertNull( $image );
		self::assertNull( error_get_last(), 'no warning' );
		self::assertSame( '', $said );
		self::assertSame( $mine, $now, 'the handler before the decode is the one after it' );
	}

	public function test_the_error_handler_is_put_back_when_a_decode_throws(): void {
		$path = sys_get_temp_dir() . "/cbuild-layer\0.png";
		$GLOBALS['cbuild_test_image_sizes'][ $path ] = array( 3, 2 );
		$mine = static fn(): bool => false;
		set_error_handler( $mine );
		try {
			try {
				WpLayerFile::gd( $path, 'image/png' );
				self::fail( 'PHP refuses a path with a null byte' );
			} catch ( \ValueError ) {
				$now = set_error_handler( null );
				restore_error_handler();
			}
		} finally {
			restore_error_handler();
		}
		self::assertSame( $mine, $now );
	}

	public function test_imagick_decodes_a_file_where_it_reads_the_type(): void {
		self::assertNull( WpLayerFile::imagick( $this->image( 'png' ), 'image/gif' ), 'no layer type' );
		if ( ! WpLayerFile::imagickReads( 'image/png' ) ) {
			self::assertNull( WpLayerFile::imagick( $this->image( 'png' ), 'image/png' ) );
			return;
		}
		$image = WpLayerFile::imagick( $this->image( 'png' ), 'image/png' );
		self::assertInstanceOf( \Imagick::class, $image );
		self::assertSame( 'PNG', $image->getImageFormat() );
		self::assertSame( array( 3, 2 ), array( $image->getImageWidth(), $image->getImageHeight() ) );
		$cut           = (string) tempnam( sys_get_temp_dir(), 'cbuild-layer' );
		$this->files[] = $cut;
		file_put_contents( $cut, substr( (string) file_get_contents( $this->image( 'png' ) ), 0, 40 ) );
		$GLOBALS['cbuild_test_image_sizes'][ $cut ] = array( 3, 2 );
		self::assertNull( WpLayerFile::imagick( $cut, 'image/png' ), 'a damaged file' );
	}

	public function test_the_attachments_own_file_is_read_where_a_library_reads_it_and_else_its_original(): void {
		$png  = $this->image( 'png' );
		$webp = $this->image( 'webp' );
		self::assertNull( WpLayerFile::of( 7, array( 'gd' ) ), 'no file' );

		$GLOBALS['cbuild_test_attached_files'][7] = $png;
		self::assertSame(
			array(
				'path' => $png,
				'type' => 'image/png',
			),
			WpLayerFile::of( 7, array( 'gd' ) )
		);
		$GLOBALS['cbuild_test_original_files'][7] = $webp;
		self::assertSame( $png, WpLayerFile::of( 7, array( 'gd' ) )['path'] ?? null, 'its own, read, before the original' );
		self::assertSame( $png, WpLayerFile::of( 7, array() )['path'] ?? null, 'and where neither is read, its own' );

		$GLOBALS['cbuild_test_attached_files'][7] = $this->image( 'gif' );
		$GLOBALS['cbuild_test_original_files'][7] = $webp;
		self::assertSame(
			array(
				'path' => $webp,
				'type' => 'image/webp',
			),
			WpLayerFile::of( 7, array( 'gd' ) ),
			'a file of no layer type is no file, and the original is read'
		);
		self::assertNull( WpLayerFile::of( 7, array( 'none' ) ), 'an original no library given reads is not read' );
		$GLOBALS['cbuild_test_original_files'][7] = $this->image( 'jpeg' );
		self::assertNull( WpLayerFile::of( 7, array( 'gd' ) ), 'nor is the original' );

		$GLOBALS['cbuild_test_attached_files'][7] = '';
		$GLOBALS['cbuild_test_original_files'][7] = $png . '.gone';
		self::assertNull( WpLayerFile::of( 7, array( 'gd' ) ), 'neither there' );
	}
}
