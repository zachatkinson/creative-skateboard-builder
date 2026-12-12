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
use CreativeBranding\SkateboardBuilder\Tests\Support\RunnerSpeed;
use DateTimeImmutable;
use Imagick;
use ImagickDraw;
use ImagickPixel;
use WC_Order_Item_Product;
use WC_Product_Simple;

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
 */
final class GraphicPrintBenchmarkTest extends IntegrationTestCase {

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
	 * (D-2683).
	 */
	private const QUERIES = 17;

	/**
	 * The most a refusal for the memory makes, which reads the same and writes nothing.
	 */
	private const REFUSED = 15;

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
		$limit = min( RunnerSpeed::limit( $budget ), RunnerSpeed::limit( self::CEILING ) );
		self::say( RunnerSpeed::line( $budget ) );
		if ( $gd ) {
			// In a 256 MB shop GD has no room for it, and the job says so before it draws anything.
			wp_cache_flush();
			$before  = get_num_queries();
			$started = hrtime( true );
			self::assertSame( PrintOutcome::NoMemory, $jobs->make( $this->order, $this->item ), 'GD in a 256 MB shop' );
			$took    = ( hrtime( true ) - $started ) / 1e6;
			$queries = get_num_queries() - $before;
			self::say( sprintf( 'A print file at %d DPI, %s pixels, GD in a 256 MB shop: refused for the memory, %d MB needed, in %.1f ms and %d queries', $dpi, $size, $needs['megabytes'], $took, $queries ) );
			self::assertLessThanOrEqual( RunnerSpeed::limit( self::REFUSAL ), $took, 'the refusal draws nothing' );
			self::assertLessThanOrEqual( self::REFUSED, $queries, 'the refusal\'s queries' );
			// The memory the job asks for, with the request's own on top, as a host that gives image work that much.
			$this->memory( memory_get_usage( true ) + ( $needs['megabytes'] + 64 ) * 1048576 );
		}
		// The job runs in a request of its own, so nothing of the order or the graphic is in WordPress's cache.
		wp_cache_flush();
		memory_reset_peak_usage();
		$before  = get_num_queries();
		$started = hrtime( true );
		$made    = $jobs->make( $this->order, $this->item );
		$took    = ( hrtime( true ) - $started ) / 1e6;
		$queries = get_num_queries() - $before;
		$peak    = memory_get_peak_usage( true );
		self::assertSame( PrintOutcome::Made, $made );
		$name = $this->line()->get_meta( GraphicLineKeys::PRINT );
		self::assertIsString( $name );
		$path = (string) $this->service( GraphicFiles::class )->found( $name );
		$info = getimagesize( $path );
		self::assertIsArray( $info );
		self::assertSame( $size, $info[0] . ' by ' . $info[1], 'the file at the shop\'s resolution' );
		self::say( sprintf( 'A print file at %d DPI, %s pixels, %s: %.0f ms, %d queries, PHP peak %.0f MB, %.1f MB on disk', $dpi, $size, $gd ? 'GD with ' . $needs['megabytes'] . ' MB' : 'ImageMagick under its own limits', $took, $queries, $peak / 1048576, filesize( $path ) / 1048576 ) );
		self::assertLessThanOrEqual( self::QUERIES, $queries, 'the job\'s queries' );
		self::assertLessThanOrEqual( $limit, $took, sprintf( 'the file took %.0f ms, over the %.0f ms budget', $took, $limit ) );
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
	 * private folder: sixty bands of colour, so the file is not one flat colour a codec makes light work of.
	 */
	private function ordered(): void {
		$deck = new WC_Product_Simple();
		$deck->set_name( 'Deck to print' );
		$deck->set_regular_price( '80' );
		$deck->save();
		$order      = wc_create_order();
		$this->item = (int) $order->add_product( $deck, 1 );
		$order->set_billing_email( 'shopper+3@example.com' );
		$order->save();
		$this->order = $order->get_id();
		$line        = $order->get_item( $this->item );
		self::assertInstanceOf( WC_Order_Item_Product::class, $line );
		// Fitted to the 8.5 in deck: its 10,714 pixels at 8.5 in wide are 32.52 in long.
		$line->update_meta_data(
			GraphicLineKeys::LINE,
			array(
				'token'  => self::TOKEN,
				'kit'    => 1,
				'deck'   => $deck->get_id(),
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
		$image = new Imagick();
		$image->newImage( self::WIDTH, self::HEIGHT, new ImagickPixel( 'black' ), 'png' );
		$tall = intdiv( self::HEIGHT + 59, 60 );
		for ( $band = 0; $band < 60; ++$band ) {
			$draw = new ImagickDraw();
			$draw->setFillColor( new ImagickPixel( sprintf( 'rgb(%d,%d,%d)', ( $band * 37 ) % 256, ( $band * 71 ) % 256, ( $band * 113 ) % 256 ) ) );
			$draw->rectangle( 0, $band * $tall, self::WIDTH - 1, $band * $tall + $tall - 1 );
			$image->drawImage( $draw );
		}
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

	/**
	 * Print a line of the run, for docs/BENCHMARK.md.
	 *
	 * @param string $line The line.
	 */
	private static function say( string $line ): void {
		fwrite( STDERR, "\n[benchmark] " . $line ); // phpcs:ignore
	}
}
