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
use CreativeBranding\SkateboardBuilder\Install\UpkeepOwed;
use CreativeBranding\SkateboardBuilder\Port\GraphicTerms;
use CreativeBranding\SkateboardBuilder\Service\GraphicRemoval;
use CreativeBranding\SkateboardBuilder\Service\GraphicUploads;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Support\GraphicNameKey;
use CreativeBranding\SkateboardBuilder\Tests\Support\CartTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\GraphicKit;
use CreativeBranding\SkateboardBuilder\Tests\Support\BenchmarkReport;
use Imagick;
use ImagickDraw;
use ImagickPixel;

/**
 * M19's plan, Performance, and its spec review (M4): a shopper's upload at the pixel cap, 50 megapixels by default
 * from 1.10.0 (30 before; D-3080), decoded and saved again by the image editor inside the request, under each editor WordPress may choose. Run by
 * `composer test:benchmark:integration`, with Xdebug off.
 *
 * The time is held near what each editor measured, the median of three uploads, scaled on a shared runner as the
 * other budgets are (D-124, D-171), and never past `BUDGET`'s 15 seconds; and the queries everywhere (A4, D-2681). Under GD the request runs as a shop's would, in WordPress's own limit for image work,
 * `WP_MAX_MEMORY_LIMIT`'s 256 MB: there the cap is what that memory leaves room for (`GdMemory`, D-2238), an image at
 * the setting's 50 megapixels is refused with its own reason, and one at the held cap is saved with PHP's peak inside
 * the 256 MB (D-2236). Imagick's memory is ImageMagick's, outside PHP's count, so it takes the setting's full size and
 * only its time is held.
 */
final class GraphicUploadBenchmarkTest extends CartTestCase {

	use BenchmarkReport;

	use GraphicKit;

	/**
	 * The most time any upload may take, in milliseconds, and the memory GD may reach, in bytes. Each case is held
	 * nearer its own figure (`editors()`, A4, D-2681). 15 s from 1.10.0, at the 50 megapixels' default, the owner's
	 * (D-3082): the rotated photo's time grows with its pixels.
	 */
	private const BUDGET = 15000.0;
	private const MEMORY = 256 * 1048576;

	/**
	 * The most queries an upload makes, as measured on 9 December 2026 from a site as activation leaves it: 20 under GD
	 * and 23 under Imagick (D-2681, D-2696); and from 11 December on a shop in use, which has its graphics' name key
	 * (D-2813).
	 */
	private const QUERIES = 24;

	/**
	 * The queries a shop's first upload adds, once in the shop's life: the name key's row written, and the autoloaded
	 * options read again past the cache, so the file is named by the key the table holds (D-2704, D-2719, D-2813).
	 */
	private const KEY = 2;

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
	 * The image at the cap: 6,250 by 8,000 pixels, 50 megapixels (5,000 by 6,000, 30, before D-3080).
	 */
	private const WIDTH  = 6250;
	private const HEIGHT = 8000;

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
		// The site as activation leaves every shop's (`Activator`, `UpkeepOwed::ensure()`): its upkeep queued, so Action
		// Scheduler's group for it is there. The suite's site is never activated, and on CI's new one the first upload
		// made the group, a row no shop's upload makes; the upload still queues the graphics' retention, counted
		// (A4, D-2696).
		$this->service( UpkeepOwed::class )->ensure();
		// And as a shop in use: its graphics' name key is there. A bare install has none and the first file stored makes
		// it (D-2807), two queries no later upload makes, which the first upload's own test holds (D-2813).
		GraphicNameKey::made();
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
	 * Each editor, with its budget in milliseconds, each about twice its median (D-2681). Measured again at the 50
	 * megapixels' default (D-3080) on lane 1 on 14 December 2026, with the images seeded: 749 ms under GD (at the cap its
	 * memory holds, 11.4 megapixels) and 2,848 ms under Imagick (50 megapixels), where 9 December's were 590 ms and
	 * 2,870 ms at 30; so each budget stands (the 1.11.0 release audit's ALL-K2-10, D-3388).
	 *
	 * @return iterable<string, array{string, float}>
	 */
	public static function editors(): iterable {
		yield 'GD alone' => array( 'WP_Image_Editor_GD', 1200.0 );
		yield 'Imagick alone' => array( 'WP_Image_Editor_Imagick', 6000.0 );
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
	 * @param float  $budget Its budget, in milliseconds.
	 */
	public function test_an_upload_at_the_pixel_cap_is_saved_again_inside_the_budget( string $editor, float $budget ): void {
		add_filter( 'wp_image_editors', static fn(): array => array( $editor ) );
		self::assertSame( UploadLimits::MEGAPIXELS_DEFAULT * UploadLimits::MEGAPIXEL, self::WIDTH * self::HEIGHT, 'the default cap' );
		$gd = 'WP_Image_Editor_GD' === $editor;
		if ( $gd ) {
			// As a shop's request: the limit for image work is WordPress's 256 MB, which the core test suite's bootstrap
			// lifts (`WP_MAX_MEMORY_LIMIT` -1), so it is given back through WordPress's own filter.
			add_filter( 'image_memory_limit', static fn(): string => '256M' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress's own filter.
		}
		$uploads = $this->service( GraphicUploads::class );
		$kit     = self::graphicKit();
		$this->shops( $gd );
		$most = $this->held();
		self::assertSame( $gd, $most < self::WIDTH * self::HEIGHT, 'GD alone is held below the setting' );
		if ( $gd ) {
			// Measured from a request as a shop's starts, not from what other tests left: at most 160 MB taken, so the cap
			// is held for the shop's own memory and is several megapixels (D-2238, D-2240).
			self::assertLessThanOrEqual( self::START, memory_get_usage( true ), 'the request starts as a shop\'s would' );
			self::assertGreaterThanOrEqual( GdMemory::pixels( self::MEMORY, self::START ), $most );
			// The setting's size, and an image just past the room the request has now, are refused for the memory.
			foreach ( array( self::HEIGHT, intdiv( intdiv( $this->held() * 101, 100 ), self::WIDTH ) + 1 ) as $past ) {
				$this->refused( $this->image( $past ), $kit );
			}
		}
		$times   = array();
		$peaks   = array();
		$sizes   = array();
		$queries = array();
		for ( $upload = 1; $upload <= self::UPLOADS; ++$upload ) {
			// Under GD, the cap that applies is read just before each upload, as its own check reads it: what the last
			// upload's decoding left of PHP's memory counts against it. The image is made outside PHP's memory, by
			// ImageMagick, so making it moves nothing the cap is worked out from (CI's run on bd713f3a).
			// WordPress lifts PHP's limit for image work during an upload, so the shop's is set again first.
			$this->shops( $gd );
			$height  = $gd ? intdiv( intdiv( $this->held() * 99, 100 ), self::WIDTH ) : self::HEIGHT;
			$path    = $this->image( $height );
			$size    = (int) filesize( $path );
			$sizes[] = self::WIDTH * $height;
			self::assertLessThanOrEqual( UploadLimits::MEGABYTES_DEFAULT * UploadLimits::MEGABYTE, $size, 'under the size cap, so the pixels are what is measured' );
			memory_reset_peak_usage();
			$before    = get_num_queries();
			$started   = hrtime( true );
			$graphic   = $uploads->upload( $path, $size, $kit, 'benchmark' );
			$times[]   = ( hrtime( true ) - $started ) / 1e6;
			$queries[] = get_num_queries() - $before;
			$peaks[]   = memory_get_peak_usage( true );
			self::assertSame( array( self::WIDTH, $height ), array( $graphic->width, $graphic->height ), 'kept at full size' );
			$this->service( GraphicRemoval::class )->remove( $graphic );
		}
		$height = intdiv( min( $sizes ), self::WIDTH );
		$median = self::median( $times );
		$limit  = self::limit( min( $budget, self::BUDGET ) );
		self::say( sprintf( 'An upload at %.1f megapixels or more, %s: median %.0f ms, slowest %.0f ms, PHP peak %.0f MB, at most %d queries', self::WIDTH * $height / UploadLimits::MEGAPIXEL, $editor, $median, max( $times ), max( $peaks ) / 1048576, max( $queries ) ) );
		self::assertLessThanOrEqual( self::QUERIES, max( $queries ), 'an upload\'s queries' );
		self::assertLessThanOrEqual( $limit, $median, sprintf( 'the median %.0f ms is over the %.0f ms budget', $median, $limit ) );
		if ( $gd ) {
			self::assertLessThanOrEqual( self::MEMORY, max( $peaks ), 'GD stays inside WordPress\'s memory for image work at the held cap' );
		}
	}

	/**
	 * The 1.9.0 release audit's PERF-8 (D-2303): the costliest photo a phone sends, at the setting's 50 megapixels: a
	 * JPEG turned on its side by its EXIF orientation (6) and in Display P3, so the upload rotates it and converts it to
	 * sRGB through its profile (D-2237) before it is saved, and makes its display copy (D-2297). Under Imagick, as a
	 * shop with it runs; its time is held to the same budget.
	 *
	 * @group own-process
	 */
	public function test_a_rotated_display_p3_photo_at_the_cap_is_saved_inside_the_budget(): void {
		add_filter( 'wp_image_editors', static fn(): array => array( 'WP_Image_Editor_Imagick' ) );
		$uploads = $this->service( GraphicUploads::class );
		$kit     = self::graphicKit();
		$times   = array();
		$peaks   = array();
		$queries = array();
		for ( $upload = 1; $upload <= self::UPLOADS; ++$upload ) {
			$path = $this->photo();
			memory_reset_peak_usage();
			$before    = get_num_queries();
			$started   = hrtime( true );
			$graphic   = $uploads->upload( $path, (int) filesize( $path ), $kit, 'benchmark' );
			$times[]   = ( hrtime( true ) - $started ) / 1e6;
			$queries[] = get_num_queries() - $before;
			$peaks[]   = memory_get_peak_usage( true );
			self::assertSame( array( self::HEIGHT, self::WIDTH ), array( $graphic->width, $graphic->height ), 'turned upright, at full size' );
			$this->service( GraphicRemoval::class )->remove( $graphic );
		}
		$median = self::median( $times );
		$limit  = self::limit( self::BUDGET );
		self::say( sprintf( 'A rotated Display P3 JPEG at %.1f megapixels, WP_Image_Editor_Imagick: median %.0f ms, slowest %.0f ms, PHP peak %.0f MB, at most %d queries', self::WIDTH * self::HEIGHT / UploadLimits::MEGAPIXEL, $median, max( $times ), max( $peaks ) / 1048576, max( $queries ) ) );
		self::assertLessThanOrEqual( self::QUERIES, max( $queries ), 'an upload\'s queries' );
		self::assertLessThanOrEqual( $limit, $median, sprintf( 'the median %.0f ms is over the %.0f ms budget', $median, $limit ) );
	}

	/**
	 * D-2813: a shop's first upload, on a site with no graphics' name key yet, as a bare install is (D-2807). It makes the
	 * key in `KEY` queries of its own, which no later upload makes, so the first is held to the budget and those, and
	 * the next to the budget alone. A small image: the count is the same at any size.
	 */
	public function test_a_shops_first_upload_makes_the_name_key_in_two_queries_of_its_own(): void {
		$uploads = $this->service( GraphicUploads::class );
		$kit     = self::graphicKit();
		delete_option( GraphicNameKey::OPTION );
		self::assertNull( GraphicNameKey::current(), 'no key yet' );
		$keys  = array();
		$heard = static function ( string $query ) use ( &$keys ): string {
			if ( str_contains( $query, GraphicNameKey::OPTION ) || str_contains( $query, 'WHERE autoload IN' ) ) {
				$keys[] = $query;
			}
			return $query;
		};
		add_filter( 'query', $heard );
		$counts = array();
		$made   = array();
		for ( $upload = 1; $upload <= 2; ++$upload ) {
			$path = (string) wp_tempnam( 'first.png' );
			copy( dirname( __DIR__ ) . '/Fixtures/graphics/plain.png', $path );
			$this->made[] = $path;
			$before       = get_num_queries();
			$graphic      = $uploads->upload( $path, (int) filesize( $path ), $kit, 'benchmark' );
			$counts[]     = get_num_queries() - $before;
			$made[]       = count( $keys );
			$this->service( GraphicRemoval::class )->remove( $graphic );
		}
		remove_filter( 'query', $heard );
		self::say( sprintf( 'A shop\'s first upload: %d queries, %d of them the name key\'s; the next: %d', $counts[0], $made[0], $counts[1] ) );
		self::assertNotNull( GraphicNameKey::current(), 'the first upload made the key' );
		self::assertSame( array( self::KEY, self::KEY ), $made, 'the key\'s queries, the first upload\'s alone: ' . implode( ' | ', $keys ) );
		self::assertLessThanOrEqual( self::QUERIES + self::KEY, $counts[0], 'the first upload\'s queries' );
		self::assertLessThanOrEqual( self::QUERIES, $counts[1], 'the next upload\'s queries' );
	}

	/**
	 * A JPEG at the pixels' default as a phone saves one held sideways: 8,000 by 6,250 pixels stored, EXIF orientation 6, with the
	 * Display P3 profile of the `p3.png` fixture.
	 */
	private function photo(): string {
		self::assertTrue( class_exists( Imagick::class ), 'the integration site has Imagick, which makes the test\'s images' );
		$p3 = new Imagick( dirname( __DIR__ ) . '/Fixtures/graphics/p3.png' );
		$icc = $p3->getImageProfile( 'icc' );
		$p3->clear();
		// A photo's content, where two flat fills were a JPEG's least work and a few hundred kilobytes (ALL-L-2,
		// D-2959): clouds of colour with grain over them, megabytes on disk. The grain is made an eighth of the size
		// and enlarged: grain in every pixel of 30 megapixels, saved again at print quality, was past the size cap,
		// and the upload refuses it as saved too large (D-2298), which is not what this test times.
		// Seeded, so each run draws the same clouds and grain and the file weighs the same (ALL-K2-11).
		Imagick::setSeed( 1 );
		$image = new Imagick();
		$image->newPseudoImage( intdiv( self::HEIGHT, 8 ), intdiv( self::WIDTH, 8 ), 'plasma:fractal' );
		$image->addNoiseImage( Imagick::NOISE_GAUSSIAN );
		$image->resizeImage( self::HEIGHT, self::WIDTH, Imagick::FILTER_TRIANGLE, 1 );
		$image->setImageFormat( 'jpeg' );
		$image->profileImage( 'icc', $icc );
		$image->setImageOrientation( Imagick::ORIENTATION_RIGHTTOP );
		$image->setImageCompressionQuality( 80 );
		$path = (string) wp_tempnam( 'p3.jpg' );
		$image->writeImage( 'jpeg:' . $path );
		$image->clear();
		$this->made[] = $path;
		$size         = (int) filesize( $path );
		self::assertGreaterThan( 2 * UploadLimits::MEGABYTE, $size, 'megabytes on disk, as a photo is' );
		self::assertLessThanOrEqual( UploadLimits::MEGABYTES_DEFAULT * UploadLimits::MEGABYTE, $size, 'under the size cap, so the pixels are what is measured' );
		return $path;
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
	 * The memory room a GD upload would have now, in pixels: the shop's cap, held to it.
	 */
	private function held(): int {
		return $this->service( GraphicTerms::class )->limits()->most();
	}

	/**
	 * An upload refused for the memory.
	 *
	 * @param string $path The file.
	 * @param int    $kit  The kit.
	 */
	private function refused( string $path, int $kit ): void {
		try {
			$this->service( GraphicUploads::class )->upload( $path, (int) filesize( $path ), $kit, 'benchmark' );
			self::fail( 'GD took more pixels than its memory has room for.' );
		} catch ( GraphicRefused $refused ) {
			self::assertSame( UploadRefusal::Memory, $refused->reason, 'refused for the memory, with the size the shop takes' );
		}
	}

	/**
	 * A PNG 6,250 pixels wide, as PHP would leave an upload: sixty bands of colour, and across its top a strip of
	 * noise a fourteenth of its height. A PNG of this many pixels that is a photo throughout is several times the
	 * size cap, 25 MB by default, and is refused before it is decoded; the strip is what the cap leaves room for, so
	 * the file is megabytes, as heavy art is, where the bands alone were some tens of kilobytes and a decoder's and an
	 * encoder's least work (ALL-L-2, D-2959). ImageMagick makes it, whose memory is outside PHP's, so the room GD's
	 * cap is worked out from is the upload's alone.
	 *
	 * @param int $height Its height.
	 */
	private function image( int $height ): string {
		self::assertTrue( class_exists( Imagick::class ), 'the integration site has Imagick, which makes the test\'s images' );
		$image = new Imagick();
		$image->newImage( self::WIDTH, $height, new ImagickPixel( 'black' ), 'png' );
		$tall = intdiv( $height + 59, 60 );
		for ( $band = 0; $band < 60; ++$band ) {
			$draw = new ImagickDraw();
			$draw->setFillColor( new ImagickPixel( sprintf( 'rgb(%d,%d,%d)', ( $band * 37 ) % 256, ( $band * 71 ) % 256, ( $band * 113 ) % 256 ) ) );
			$draw->rectangle( 0, $band * $tall, self::WIDTH - 1, $band * $tall + $tall - 1 );
			$image->drawImage( $draw );
		}
		$image->compositeImage( $this->noise( self::WIDTH, intdiv( $height, 14 ) ), Imagick::COMPOSITE_COPY, 0, 0 );
		$image->setImageType( Imagick::IMGTYPE_TRUECOLOR );
		$path = (string) wp_tempnam( 'cap.png' );
		$image->writeImage( 'png24:' . $path );
		$image->clear();
		$this->made[] = $path;
		self::assertGreaterThan( UploadLimits::MEGABYTE, (int) filesize( $path ), 'megabytes on disk, as heavy art is' );
		return $path;
	}

	/**
	 * Noise in every channel, which no encoder makes small: what a photo's grain is to a file.
	 *
	 * @param int $width  Its width.
	 * @param int $height Its height.
	 */
	private function noise( int $width, int $height ): Imagick {
		// Seeded, as the photo's grain is (ALL-K2-11).
		Imagick::setSeed( 2 );
		$noise = new Imagick();
		$noise->newPseudoImage( $width, $height, 'xc:gray50' );
		$noise->addNoiseImage( Imagick::NOISE_RANDOM );
		return $noise;
	}
}
