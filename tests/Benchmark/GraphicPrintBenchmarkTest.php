<?php
/**
 * The print file's budget.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Benchmark;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintSettings;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Review;
use CreativeBranding\SkateboardBuilder\Port\GraphicFiles;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Service\GraphicRemoval;
use CreativeBranding\SkateboardBuilder\Service\PrintFiles;
use CreativeBranding\SkateboardBuilder\Service\PrintOutcome;
use CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\BenchmarkReport;
use CreativeBranding\SkateboardBuilder\Tests\Support\DeckOrder;
use CreativeBranding\SkateboardBuilder\Tests\Support\WooCommerceReads;
use DateTimeImmutable;
use Imagick;
use WC_Order_Item_Product;

/**
 * M20's item 6, A4 (D-2683): the print file's job, at 300 and 600 DPI, under ImageMagick and under GD, from a
 * shopper's original at the upload's 30-megapixel cap, fitted to an 8.5 by 32.5 in deck: a 2,625 by 9,825 pixel file
 * at 300 DPI, 25.8 megapixels, and 5,250 by 19,650 at 600 DPI, 103.2 megapixels. Run by `composer
 * test:benchmark:integration`, with Xdebug off, in its own process (D-2240), each made once: they are large.
 *
 * Held as the other budgets are (D-124, D-171): the queries everywhere, and the time scaled on a shared runner. The
 * job runs in the background, where a host's PHP stops a request at its `max_execution_time`, 30 seconds by default
 * (php.ini-production) and on most shared hosts; Action Scheduler sets no longer limit for an action. So a file is
 * held to 30 seconds. ImageMagick runs under its own limits, which the host sets (D-2686), in a shop whose PHP has
 * 256 MB. GD holds every image at once in PHP's memory, which a
 * 256 MB shop has no room for at either resolution: there the job refuses before it draws, which is timed too, and
 * the drawing is timed with the memory the job asks for, as a host that gives image work that much runs it.
 *
 * The original is a photo, as shoppers send (the release audit's PERF-2, D-3050): until 12 December 2026 it was sixty
 * flat bands, whose 300 DPI file was 84 KB where a photo's is 34 MB, so neither the time a photo's file takes to
 * write nor PHP's memory while it is made was seen. PHP's rise in memory is now held for each file.
 */
final class GraphicPrintBenchmarkTest extends IntegrationTestCase {

	use BenchmarkReport;

	/**
	 * The most time any file may take, in milliseconds: a request's default `max_execution_time`. Each file is held
	 * nearer its own figure, about twice what it measured on 9 December 2026 (`files()`), so a change that slows a
	 * small file shows long before it reaches this.
	 */
	private const CEILING = 30000.0;

	/**
	 * The time a refusal for the memory may take, about four times its 2 ms: it reads the line and the graphic's
	 * record, and draws nothing.
	 */
	private const REFUSAL = 10.0;

	/**
	 * The most queries the job makes, as measured on 9 December 2026, from a cold cache as its own request has: the
	 * order and its lines, the graphic's record and the shop's settings read, and the file's name written on the line
	 * (D-2683). From WooCommerce 11.4 one more, its own (WooCommerceReads, D-3699).
	 */
	private const QUERIES = 17;

	/**
	 * The most a refusal for the memory makes, which reads the same and writes nothing, and WooCommerce's own read from
	 * 11.4 as the job does (WooCommerceReads, D-3699).
	 */
	private const REFUSED = 15;

	/**
	 * The most PHP's memory may rise while ImageMagick makes a file, in megabytes: ImageMagick's own memory is outside
	 * PHP's, and the file is written to the disk and takes its profile there a megabyte at a time (PERF-1, D-3051), so
	 * what rises is the order, the graphic's record, that block and the profile, 1.2 MB as measured on 12 December
	 * 2026 whatever the file's size. Held as it was, a photo's file was in PHP three times over: 103.5 MB for a
	 * 34.5 MB file at 300 DPI, and at 600 DPI its 99 MB ended the 256 MB shop's job.
	 */
	private const PEAK = 4.0;

	/**
	 * The most of PHP's memory a pixel of a GD image takes, in bytes: four for its colour, and its row's own
	 * allocation, 4.4 to 4.7 as measured on 12 December 2026.
	 */
	private const PIXEL = 5;

	/**
	 * The bytes a pixel GD's PNG writer holds beside the image while it writes one: its red, green and blue, every
	 * row at once, as measured on 12 December 2026 (76.8 MB for the 300 DPI sheet, 307.2 MB for the 600 DPI one).
	 */
	private const ROWS = 3;

	/**
	 * A shop's memory for image work: WordPress's 256 MB.
	 */
	private const SHOP = 256 * 1048576;

	/**
	 * The original, at the upload's 30-megapixel cap, 8.5 by 32.5 in at 329 DPI.
	 */
	private const WIDTH  = 2800;
	private const HEIGHT = 10714;

	private const TOKEN = 'efefefefefefefefefefefefefefefef';

	/**
	 * PHP's memory limit before the test, put back after it.
	 */
	private string $limit = '';

	private int $order = 0;

	private int $item = 0;

	public function set_up(): void {
		parent::set_up();
		$this->limit = (string) ini_get( 'memory_limit' );
		$this->ordered();
	}

	public function tear_down(): void {
		ini_set( 'memory_limit', $this->limit ); // phpcs:ignore WordPress.PHP.IniSet.memory_limit_Disallowed -- Put back.
		$graphic = $this->service( GraphicStore::class )->find( self::TOKEN );
		if ( null !== $graphic ) {
			$this->service( GraphicRemoval::class )->remove( $graphic );
		}
		parent::tear_down();
	}

	/**
	 * Each library and resolution, with its budget in milliseconds: measured on lane 2 on 9 December 2026 at 4.0 s,
	 * 14.7 s, 1.9 s and 6.0 s, each held to about twice that, and none past `CEILING` (D-2683).
	 *
	 * @return iterable<string, array{string, int, string, float}>
	 */
	public static function files(): iterable {
		yield 'ImageMagick, 300 DPI' => array( 'WP_Image_Editor_Imagick', 300, '2625 by 9825', 8000.0 );
		yield 'ImageMagick, 600 DPI' => array( 'WP_Image_Editor_Imagick', 600, '5250 by 19650', self::CEILING );
		yield 'GD, 300 DPI' => array( 'WP_Image_Editor_GD', 300, '2625 by 9825', 4000.0 );
		yield 'GD, 600 DPI' => array( 'WP_Image_Editor_GD', 600, '5250 by 19650', 12000.0 );
	}

	/**
	 * @group own-process
	 * @dataProvider files
	 *
	 * @param string $editor The one editor WordPress offers.
	 * @param int    $dpi    The shop's print resolution.
	 * @param string $size   The file's pixels, as said.
	 * @param float  $budget Its budget, in milliseconds.
	 */
	public function test_a_print_file_is_made_inside_the_budget( string $editor, int $dpi, string $size, float $budget ): void {
		add_filter( 'wp_image_editors', static fn(): array => array( $editor ) );
		$stored = get_option( Options::SETTINGS, array() );
		update_option( Options::SETTINGS, array( PrintSettings::DPI_KEY => $dpi ) + ( is_array( $stored ) ? $stored : array() ) );
		$jobs = $this->service( PrintFiles::class );
		$gd   = 'WP_Image_Editor_GD' === $editor;
		// A shop's limit for image work, as the upload's benchmark sets it: the core suite's bootstrap lifts it.
		$this->memory( self::SHOP );
		$needs = $jobs->needs( $this->order, $this->item );
		self::assertNotNull( $needs );
		self::assertSame( $size, $needs['width'] . ' by ' . $needs['height'] );
		// The graphic is not turned, so the job asks for the images GD holds to draw it straight onto the sheet, the
		// lower figure, and no more (D-3177); the rise is held inside it below.
		self::assertSame( (int) ceil( self::images( $needs['width'] * $needs['height'] ) ), $needs['megabytes'], 'an unturned graphic asks the lower figure' );
		if ( $gd ) {
			// In a 256 MB shop GD has no room for it, and the job says so before it draws anything.
			wp_cache_flush();
			$before  = get_num_queries();
			$started = hrtime( true );
			self::assertSame( PrintOutcome::NoMemory, $jobs->make( $this->order, $this->item ), 'GD in a 256 MB shop' );
			$took    = ( hrtime( true ) - $started ) / 1e6;
			$queries = get_num_queries() - $before;
			self::say( sprintf( 'A print file at %d DPI, %s pixels, GD in a 256 MB shop: refused for the memory, %d MB needed, in %.1f ms and %d queries', $dpi, $size, $needs['megabytes'], $took, $queries ) );
			self::assertLessThanOrEqual( self::limit( self::REFUSAL ), $took, 'the refusal draws nothing' );
			self::assertLessThanOrEqual( self::REFUSED + WooCommerceReads::on_first_data_store( WC()->version ), $queries, 'the refusal\'s queries' );
			// The memory the job asks for, with the request's own on top, as a host that gives image work that much.
			$this->memory( memory_get_usage( true ) + ( $needs['megabytes'] + 64 ) * 1048576 );
		}
		// The job runs in a request of its own, so nothing of the order or the graphic is in WordPress's cache.
		wp_cache_flush();
		memory_reset_peak_usage();
		$held    = memory_get_usage();
		$before  = get_num_queries();
		$started = hrtime( true );
		$made    = $jobs->make( $this->order, $this->item );
		$took    = ( hrtime( true ) - $started ) / 1e6;
		$queries = get_num_queries() - $before;
		$rose    = ( memory_get_peak_usage() - $held ) / 1048576;
		self::assertSame( PrintOutcome::Made, $made );
		$name = $this->line()->get_meta( GraphicLineKeys::PRINT );
		self::assertIsString( $name );
		$path = (string) $this->service( GraphicFiles::class )->found( $name );
		$info = getimagesize( $path );
		self::assertIsArray( $info );
		self::assertSame( $size, $info[0] . ' by ' . $info[1], 'the file at the shop\'s resolution' );
		self::say( sprintf( 'A print file at %d DPI, %s pixels, %s: %.0f ms, %d queries, PHP\'s memory up %.1f MB at its peak, %.1f MB on disk', $dpi, $size, $gd ? 'GD with ' . $needs['megabytes'] . ' MB' : 'ImageMagick under its own limits', $took, $queries, $rose, filesize( $path ) / 1048576 ) );
		self::assertLessThanOrEqual( self::QUERIES + WooCommerceReads::on_first_data_store( WC()->version ), $queries, 'the job\'s queries' );
		// PHP's memory moves with neither the machine nor its load. Under GD the images are PHP's own, and the job
		// asked for the memory first: the rise must be inside what it asked for (D-2504), and no more than the images
		// GD holds to draw the file and write it (D-3061).
		self::assertLessThanOrEqual( $gd ? min( (float) $needs['megabytes'], self::images( $needs['width'] * $needs['height'] ) ) : self::PEAK, $rose, sprintf( 'PHP\'s memory rose %.1f MB making the file', $rose ) );
		$limit = self::limit( min( $budget, self::CEILING ) );
		self::assertLessThanOrEqual( $limit, $took, sprintf( 'the file took %.0f ms, over the %.0f ms budget', $took, $limit ) );
	}

	/**
	 * The most PHP's memory may rise while GD makes a file whose graphic is not turned, in megabytes: the original
	 * decoded and the sheet it is drawn on, or the sheet and the rows GD's PNG writer holds, whichever is more;
	 * 240.9 MB at 300 DPI and 767.9 MB at 600 DPI as measured on 12 December 2026. Until D-3061 GD held a second
	 * image the sheet's size as well, filled both with `imagefill()`, whose stack is four bytes a pixel more, and
	 * rose 453.8 MB and 1,361.3 MB.
	 *
	 * @param int $sheet The sheet's pixels.
	 */
	private static function images( int $sheet ): float {
		return max( ( self::WIDTH * self::HEIGHT + $sheet ) * self::PIXEL, $sheet * ( self::PIXEL + self::ROWS ) ) / 1048576;
	}

	/**
	 * PHP's limit and WordPress's for image work, both at a size.
	 *
	 * @param int $bytes The limit.
	 */
	private function memory( int $bytes ): void {
		ini_set( 'memory_limit', (string) $bytes ); // phpcs:ignore WordPress.PHP.IniSet.memory_limit_Disallowed -- the test's own limit, put back after.
		remove_all_filters( 'image_memory_limit' );
		add_filter( 'image_memory_limit', static fn(): string => (string) $bytes ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress's own filter.
	}

	/**
	 * An order for an 8.5 by 32.5 in deck whose line holds the graphic fitted to it, approved, the original in the
	 * private folder: a photo, so the file weighs what a shopper's does.
	 */
	private function ordered(): void {
		[ $order, $line, $deck ] = DeckOrder::placed( 'shopper+3@example.com' );
		$this->order             = $order->get_id();
		$this->item              = $line->get_id();
		// Fitted to the 8.5 in deck: its 10,714 pixels at 8.5 in wide are 32.52 in long.
		$line->update_meta_data(
			GraphicLineKeys::LINE,
			array(
				'token'  => self::TOKEN,
				'kit'    => 1,
				'deck'   => $deck,
				'at'     => '0,0,215900,0',
				'dpi'    => 329,
				'width'  => 215900,
				'length' => 825500,
			)
		);
		$approved = Review::pending()->approve( 1, new DateTimeImmutable( '2026-12-09 12:00:00' ) );
		self::assertNotNull( $approved );
		$line->update_meta_data( GraphicLineKeys::REVIEW, $approved->toArray() );
		$line->save();
		$graphic = new Graphic( self::TOKEN, GraphicOwner::signedIn( 1 )->key, GraphicType::Png, self::WIDTH, self::HEIGHT, 1000, new DateTimeImmutable( '2026-12-09 11:00:00' ), $this->order );
		$this->service( GraphicStore::class )->add( $graphic );
		self::assertTrue( class_exists( Imagick::class ), 'the integration site has Imagick, which makes the test\'s images' );
		// A photo's content (PERF-2, D-3050), as the upload's benchmark has it (D-2959): clouds of colour with grain,
		// made a quarter of the size and enlarged. It is written straight into the folder, as an original stored
		// before the shop lowered its size cap, so the cap does not hold it.
		// Seeded, so each run draws the same photo (ALL-K2-11).
		Imagick::setSeed( 3 );
		$image = new Imagick();
		$image->newPseudoImage( intdiv( self::WIDTH, 4 ), intdiv( self::HEIGHT, 4 ), 'plasma:fractal' );
		$image->addNoiseImage( Imagick::NOISE_GAUSSIAN );
		$image->resizeImage( self::WIDTH, self::HEIGHT, Imagick::FILTER_TRIANGLE, 1 );
		$image->setImageType( Imagick::IMGTYPE_TRUECOLOR );
		$image->writeImage( 'png24:' . $this->service( GraphicFiles::class )->path( $graphic->fileName() ) );
		$image->clear();
	}

	/**
	 * The deck's line as kept.
	 */
	private function line(): WC_Order_Item_Product {
		$order = wc_get_order( $this->order );
		self::assertNotFalse( $order );
		$line = $order->get_item( $this->item );
		self::assertInstanceOf( WC_Order_Item_Product::class, $line );
		return $line;
	}
}
