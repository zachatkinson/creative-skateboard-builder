<?php
/**
 * An upload at the pixel cap's budget.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Benchmark;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GdMemory;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicRefused;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\UploadLimits;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\UploadRefusal;
use CreativeBranding\SkateboardBuilder\Port\GraphicFiles;
use CreativeBranding\SkateboardBuilder\Port\GraphicTerms;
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
 * (D-124, D-171). Under GD the request runs as a shop's would, in WordPress's own limit for image work,
 * `WP_MAX_MEMORY_LIMIT`'s 256 MB: there the cap is what that memory leaves room for (`GdMemory`, D-2238), an image at
 * the setting's 30 megapixels is refused with its own reason, and one at the held cap is saved with PHP's peak inside
 * the 256 MB (D-2236). Imagick's memory is ImageMagick's, outside PHP's count, so it takes the setting's full size and
 * only its time is held.
 */
final class GraphicUploadBenchmarkTest extends CartTestCase {

	use GraphicKit;

	/**
	 * The budget, in milliseconds, and the memory GD may reach, in bytes.
	 */
	private const BUDGET = 10000.0;
	private const MEMORY = 256 * 1048576;

	/**
	 * The most memory the request may have taken before the upload: a shop's request, which starts nearer 50 to 80 MB,
	 * with the test suite's own on top.
	 */
	private const START = 160 * 1048576;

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
	 * PHP's memory limit before the test, put back after it.
	 */
	private string $limit = '';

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
		$this->limit = (string) ini_get( 'memory_limit' );
	}

	public function tear_down(): void {
		ini_set( 'memory_limit', $this->limit ); // phpcs:ignore WordPress.PHP.IniSet.memory_limit_Disallowed -- Put back.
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
	 * In the group `own-process`, which `composer test:benchmark:integration` runs in a PHP process apart from the other
	 * benchmarks, so GD's cap is measured from a request that starts as a shop's does, not from what the 2,000-part
	 * benchmarks left in a shared one (D-2240).
	 *
	 * @group own-process
	 * @dataProvider editors
	 *
	 * @param string $editor The one editor offered.
	 */
	public function test_an_upload_at_the_pixel_cap_is_saved_again_inside_the_budget( string $editor ): void {
		add_filter( 'wp_image_editors', static fn(): array => array( $editor ) );
		self::assertSame( UploadLimits::MEGAPIXELS_DEFAULT * UploadLimits::MEGAPIXEL, self::WIDTH * self::HEIGHT, 'the default cap' );
		$gd = 'WP_Image_Editor_GD' === $editor;
		if ( $gd ) {
			// As a shop's request: the limit for image work is WordPress's 256 MB, which the core test suite's bootstrap
			// lifts (`WP_MAX_MEMORY_LIMIT` -1), so it is given back through WordPress's own filter.
			add_filter( 'image_memory_limit', static fn(): string => '256M' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress's own filter.
		}
		$limit   = RunnerSpeed::limit( self::BUDGET );
		$uploads = $this->service( GraphicUploads::class );
		$kit     = self::graphicKit();
		$past    = $gd ? $this->image( self::HEIGHT ) : '';
		$this->shops( $gd );
		$most = $this->service( GraphicTerms::class )->limits()->most();
		self::assertSame( $gd, $most < self::WIDTH * self::HEIGHT, 'GD alone is held below the setting' );
		if ( $gd ) {
			// Measured from a request as a shop's starts, not from what other tests left: at most 160 MB taken, so the cap
			// is held for the shop's own memory and is several megapixels (D-2238, D-2240).
			self::assertLessThanOrEqual( self::START, memory_get_usage( true ), 'the request starts as a shop\'s would' );
			self::assertGreaterThanOrEqual( GdMemory::pixels( self::MEMORY, self::START ), $most );
		}
		// Under GD, just under the held cap: the request's memory at the check is a little more than here.
		$height = $gd ? intdiv( intdiv( $most * 99, 100 ), self::WIDTH ) : self::HEIGHT;
		if ( $gd ) {
			try {
				$uploads->upload( $past, (int) filesize( $past ), $kit, 'benchmark' );
				self::fail( 'GD took more pixels than its memory has room for.' );
			} catch ( GraphicRefused $refused ) {
				self::assertSame( UploadRefusal::Memory, $refused->reason, 'the setting\'s size is refused for the memory' );
			}
		}
		$times = array();
		$peaks = array();
		for ( $upload = 1; $upload <= self::UPLOADS; ++$upload ) {
			// The test makes its image with the memory it started with, then runs the upload as a shop would.
			ini_set( 'memory_limit', $this->limit ); // phpcs:ignore WordPress.PHP.IniSet.memory_limit_Disallowed -- The test's own work.
			$path = $this->image( $height );
			$this->shops( $gd );
			$size = (int) filesize( $path );
			self::assertLessThanOrEqual( UploadLimits::MEGABYTES_DEFAULT * UploadLimits::MEGABYTE, $size, 'under the size cap, so the pixels are what is measured' );
			memory_reset_peak_usage();
			$started = hrtime( true );
			$graphic = $uploads->upload( $path, $size, $kit, 'benchmark' );
			$times[] = ( hrtime( true ) - $started ) / 1e6;
			$peaks[] = memory_get_peak_usage();
			self::assertSame( array( self::WIDTH, $height ), array( $graphic->width, $graphic->height ), 'kept at full size' );
			$this->service( GraphicFiles::class )->delete( $graphic->fileName() );
		}
		sort( $times );
		$median = $times[ intdiv( self::UPLOADS, 2 ) ];
		self::say( RunnerSpeed::line( self::BUDGET ) );
		self::say( sprintf( 'An upload at %.1f megapixels, %s: median %.0f ms, slowest %.0f ms, PHP peak %.0f MB', self::WIDTH * $height / UploadLimits::MEGAPIXEL, $editor, $median, max( $times ), max( $peaks ) / 1048576 ) );
		self::assertLessThanOrEqual( $limit, $median, sprintf( 'the median %.0f ms is over the %.0f ms budget', $median, $limit ) );
		if ( $gd ) {
			self::assertLessThanOrEqual( self::MEMORY, max( $peaks ), 'GD stays inside WordPress\'s memory for image work at the held cap' );
		}
	}

	/**
	 * Under GD, PHP's limit as a shop's: WordPress's 256 MB.
	 *
	 * @param bool $gd Whether the editor is GD.
	 */
	private function shops( bool $gd ): void {
		if ( $gd ) {
			ini_set( 'memory_limit', (string) self::MEMORY ); // phpcs:ignore WordPress.PHP.IniSet.memory_limit_Disallowed -- A shop's limit, for the test.
		}
	}

	/**
	 * A PNG 5,000 pixels wide of sixty bands of colour, small on disk, as PHP would leave an upload.
	 *
	 * @param int $height Its height.
	 */
	private function image( int $height ): string {
		$image = imagecreatetruecolor( self::WIDTH, $height );
		self::assertNotFalse( $image );
		$tall = intdiv( $height + 59, 60 );
		for ( $band = 0; $band < 60; ++$band ) {
			$colour = (int) imagecolorallocate( $image, ( $band * 37 ) % 256, ( $band * 71 ) % 256, ( $band * 113 ) % 256 );
			imagefilledrectangle( $image, 0, $band * $tall, self::WIDTH - 1, $band * $tall + $tall - 1, $colour );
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
