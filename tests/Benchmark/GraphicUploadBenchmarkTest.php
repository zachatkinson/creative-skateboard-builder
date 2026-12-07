<?php
/**
 * An upload at the pixel cap's budget.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Benchmark;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\UploadLimits;
use CreativeBranding\SkateboardBuilder\Port\GraphicFiles;
use CreativeBranding\SkateboardBuilder\Service\GraphicUploads;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Tests\Support\CartTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\GraphicKit;
use CreativeBranding\SkateboardBuilder\Tests\Support\RunnerSpeed;

/**
 * M19's plan, Performance, and its spec review (M4): a shopper's upload at the pixel cap, 30 megapixels by default,
 * decoded and saved again by the image editor inside the request, under each editor WordPress may choose. Run by
 * `composer test:benchmark:integration`, with Xdebug off.
 *
 * The time is held to 10 seconds, the median of three uploads, scaled on a shared runner as the other budgets are
 * (D-124, D-171), and GD's peak memory to WordPress's own limit for image work, `WP_MAX_MEMORY_LIMIT`'s 256 MB, past
 * which a shop's PHP would stop the request (D-2236). Imagick's memory is ImageMagick's, outside PHP's count, so only
 * its time is held.
 */
final class GraphicUploadBenchmarkTest extends CartTestCase {

	use GraphicKit;

	/**
	 * The budget, in milliseconds, and the memory GD may reach, in bytes.
	 */
	private const BUDGET = 10000.0;
	private const MEMORY = 256 * 1048576;

	/**
	 * How many uploads each editor times.
	 */
	private const UPLOADS = 3;

	/**
	 * The image at the cap: 5,000 by 6,000 pixels, 30 megapixels.
	 */
	private const WIDTH  = 5000;
	private const HEIGHT = 6000;

	/**
	 * The files this test made, deleted after it.
	 *
	 * @var list<string>
	 */
	private array $made = array();

	public function set_up(): void {
		parent::set_up();
		add_filter( 'woocommerce_set_cookie_enabled', '__return_false' );
		wp_set_current_user( 0 );
		WC()->initialize_session();
		WC()->session->set( GraphicKeys::SESSION, null );
	}

	public function tear_down(): void {
		foreach ( $this->made as $file ) {
			wp_delete_file( $file );
		}
		WC()->session->set( GraphicKeys::SESSION, null );
		parent::tear_down();
	}

	/**
	 * @return iterable<string, array{string}>
	 */
	public static function editors(): iterable {
		yield 'GD alone' => array( 'WP_Image_Editor_GD' );
		yield 'Imagick alone' => array( 'WP_Image_Editor_Imagick' );
	}

	/**
	 * @dataProvider editors
	 *
	 * @param string $editor The one editor offered.
	 */
	public function test_an_upload_at_the_pixel_cap_is_saved_again_inside_the_budget( string $editor ): void {
		add_filter( 'wp_image_editors', static fn(): array => array( $editor ) );
		self::assertSame( UploadLimits::MEGAPIXELS_DEFAULT * UploadLimits::MEGAPIXEL, self::WIDTH * self::HEIGHT, 'the default cap' );
		$limit   = RunnerSpeed::limit( self::BUDGET );
		$uploads = $this->service( GraphicUploads::class );
		$kit     = self::graphicKit();
		$times   = array();
		$peaks   = array();
		for ( $upload = 1; $upload <= self::UPLOADS; ++$upload ) {
			$path = $this->image();
			$size = (int) filesize( $path );
			self::assertLessThanOrEqual( UploadLimits::MEGABYTES_DEFAULT * UploadLimits::MEGABYTE, $size, 'under the size cap, so the pixels are what is measured' );
			memory_reset_peak_usage();
			$started = hrtime( true );
			$graphic = $uploads->upload( $path, $size, $kit, 'benchmark' );
			$times[] = ( hrtime( true ) - $started ) / 1e6;
			$peaks[] = memory_get_peak_usage();
			self::assertSame( array( self::WIDTH, self::HEIGHT ), array( $graphic->width, $graphic->height ), 'kept at full size' );
			$this->service( GraphicFiles::class )->delete( $graphic->fileName() );
		}
		sort( $times );
		$median = $times[ intdiv( self::UPLOADS, 2 ) ];
		self::say( RunnerSpeed::line( self::BUDGET ) );
		self::say( sprintf( 'An upload at %d megapixels, %s: median %.0f ms, slowest %.0f ms, PHP peak %.0f MB', UploadLimits::MEGAPIXELS_DEFAULT, $editor, $median, max( $times ), max( $peaks ) / 1048576 ) );
		self::assertLessThanOrEqual( $limit, $median, sprintf( 'the median %.0f ms is over the %.0f ms budget', $median, $limit ) );
		if ( 'WP_Image_Editor_GD' === $editor ) {
			self::assertLessThanOrEqual( self::MEMORY, max( $peaks ), 'GD stays inside WordPress\'s memory for image work' );
		}
	}

	/**
	 * A 30-megapixel PNG of bands of colour, small on disk, as PHP would leave an upload.
	 */
	private function image(): string {
		$image = imagecreatetruecolor( self::WIDTH, self::HEIGHT );
		self::assertNotFalse( $image );
		for ( $band = 0; $band < 60; ++$band ) {
			$colour = (int) imagecolorallocate( $image, ( $band * 37 ) % 256, ( $band * 71 ) % 256, ( $band * 113 ) % 256 );
			imagefilledrectangle( $image, 0, $band * 100, self::WIDTH - 1, $band * 100 + 99, $colour );
		}
		$path = (string) wp_tempnam( 'cap.png' );
		imagepng( $image, $path, 6 );
		unset( $image );
		$this->made[] = $path;
		return $path;
	}

	/**
	 * Print a line of the run, for docs/BENCHMARK.md.
	 *
	 * @param string $line The line.
	 */
	private static function say( string $line ): void {
		fwrite( STDERR, "\n[benchmark] " . $line ); // phpcs:ignore
	}
}
