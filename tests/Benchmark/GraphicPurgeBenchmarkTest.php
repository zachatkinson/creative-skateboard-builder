<?php
/**
 * The graphics' daily purge at 2,000 graphics due.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Benchmark;

use CreativeBranding\SkateboardBuilder\Adapter\WooGraphicOrders;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Port\GraphicFiles;
use CreativeBranding\SkateboardBuilder\Port\GraphicJobs;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Service\GraphicPurge;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\BenchmarkReport;
use DateTimeImmutable;
use DateTimeZone;

/**
 * The 1.9.0 release audit's PERF-10 (D-2304): the daily `cbuild_purge_graphics` with 2,000 graphics past their days,
 * each with its print file and display copy, as a site at ten times its default count would have after a week away.
 * One run deletes them all, the job's ten pages of 200, inside the budget, and queues nothing after.
 */
final class GraphicPurgeBenchmarkTest extends IntegrationTestCase {

	use BenchmarkReport;

	/**
	 * The budget for the run, in milliseconds: Action Scheduler gives a batch 30 s, and the run is held to half of it.
	 * 4.8 s on lane 2, 8 Dec, under load.
	 */
	private const BUDGET = 15000.0;

	/**
	 * The graphics due, and the queries the run may ask: as measured on lane 2, 8 Dec, twelve a graphic as WordPress
	 * deletes its post, and 28 or 29 for the pages, the retention and the cache, held to 30 (D-2304). From 1.10.0
	 * thirteen: WordPress deletes the stem's meta row as it does each, a read and a delete, and the purge no longer looks
	 * up the post it read (D-2727, D-2728; approved by Zach, 9 Dec). Seventeen with orders in WooCommerce's own tables,
	 * as a new shop has them and the benchmarks now run: WooCommerce asks its orders' table four times for every post
	 * deleted, of any type. 34,016 and 34,023 measured on lane 1, 12 Dec (Zach, 12 Dec 2026, D-3056).
	 */
	private const DUE     = 2000;
	private const QUERIES = 17 * self::DUE + 30;

	public function test_a_run_deletes_two_thousand_due_graphics_inside_the_budget(): void {
		$store = $this->service( GraphicStore::class );
		$files = $this->service( GraphicFiles::class );
		$old   = new DateTimeImmutable( '2026-01-01 12:00:00', new DateTimeZone( 'UTC' ) );
		$owner = GraphicOwner::session( '0123456789abcdef0123456789abcdef' )->key;
		$made  = array();
		for ( $n = 0; $n < self::DUE; ++$n ) {
			$graphic = new Graphic( sprintf( '%032x', $n + 1 ), $owner, GraphicType::Png, 10, 10, 100, $old, 0 );
			$store->add( $graphic );
			foreach ( $graphic->files() as $file ) {
				$made[] = (string) $files->path( $file );
				file_put_contents( end( $made ), 'x' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- The test's own files.
			}
		}
		self::assertSame( self::DUE, $store->unordered() );
		memory_reset_peak_usage();
		$queries = get_num_queries();
		$started = hrtime( true );
		$deleted = $this->service( GraphicPurge::class )->run( 0 );
		$took    = ( hrtime( true ) - $started ) / 1e6;
		$asked   = get_num_queries() - $queries;
		$peak    = memory_get_peak_usage( true );
		$limit   = self::limit( self::BUDGET );
		self::say( sprintf( 'The graphics\' purge, %s due: %.0f ms, %s queries, PHP peak %.0f MB', number_format( self::DUE ), $took, number_format( $asked ), $peak / 1048576 ) );
		self::assertSame( self::DUE, $deleted, 'every graphic due is deleted in one run' );
		self::assertSame( 0, $store->unordered() );
		// Its own files alone: a file another test left in the site's folder is not this run's to count (#284, D-2609).
		self::assertSame( array(), array_values( array_filter( $made, 'file_exists' ) ), 'with their files' );
		self::assertLessThanOrEqual( self::QUERIES, $asked, 'the run\'s queries' );
		self::assertLessThanOrEqual( $limit, $took, sprintf( 'the run took %.0f ms, over the %.0f ms budget', $took, $limit ) );
		// Asked where the queue files the purge, the upkeep's group, where the plugin's never held it (ALL-K2-1). Two
		// thousand fill the run's ten pages to the last, and a full last page can't tell the run that none are left, so it
		// queues one more from where it stopped; that run reads nothing and queues none.
		self::assertCount( 1, self::pendingJobs( GraphicJobs::PURGE ), 'one run queued after a full last page' );
		as_unschedule_all_actions( GraphicJobs::PURGE );
		self::assertSame( 0, $this->service( GraphicPurge::class )->run( 0 ), 'the run after deletes none' );
		self::assertSame( array(), self::pendingJobs( GraphicJobs::PURGE ), 'nothing is left for a run after' );
	}

	/**
	 * The 1.10.0 audit's PERF-7: the run above holds no orders, and the purge's page asked WooCommerce for its orders
	 * twice, for what holds the graphics and for those that ended (D-2690). A page of 200 graphics, each held by an order
	 * of its own, half of them cancelled, reads its orders once, and its time and queries are said.
	 */
	public function test_a_page_of_graphics_held_by_orders_reads_its_orders_once(): void {
		$store  = $this->service( GraphicStore::class );
		$old    = new DateTimeImmutable( '2026-01-01 12:00:00', new DateTimeZone( 'UTC' ) );
		$owner  = GraphicOwner::session( '0123456789abcdef0123456789abcdef' )->key;
		$tokens = array();
		for ( $n = 0; $n < GraphicJobs::BATCH; ++$n ) {
			$order = wc_create_order();
			$order->set_billing_email( 'shopper+4@example.com' );
			$order->save();
			if ( 0 === $n % 2 ) {
				$order->update_status( 'cancelled' );
			}
			$tokens[] = sprintf( '%032x', 0xbeef0000 + $n );
			$store->add( new Graphic( end( $tokens ), $owner, GraphicType::Png, 10, 10, 100, $old, $order->get_id() ) );
		}
		// Who asked WooCommerce for orders: its query applies the filter more than once a read, so it is the asker
		// that is counted.
		$asked = array();
		add_filter(
			'woocommerce_order_query_args',
			static function ( mixed $args ) use ( &$asked ): mixed {
				foreach ( debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS ) as $frame ) { // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_debug_backtrace -- The test's own count of who asks.
					if ( WooGraphicOrders::class === ( $frame['class'] ?? '' ) ) {
						$asked[ $frame['function'] ] = true;
						break;
					}
				}
				return $args;
			}
		);
		wp_cache_flush();
		$queries = get_num_queries();
		$started = hrtime( true );
		$deleted = $this->service( GraphicPurge::class )->run( 0 );
		$took    = ( hrtime( true ) - $started ) / 1e6;
		$queries = get_num_queries() - $queries;
		self::say( sprintf( 'The graphics\' purge, a page of %d graphics each held by an order, half cancelled today: %.0f ms, %s queries, its orders read by %s', GraphicJobs::BATCH, $took, number_format( $queries ), implode( ' and ', array_keys( $asked ) ) ) );
		self::assertSame( 0, $deleted, 'an open order holds its graphic, and one cancelled today keeps it the unordered days' );
		self::assertSame( array( 'held' ), array_keys( $asked ), 'the page\'s orders are read once, for what holds them, and what ended is said from that read' );
		foreach ( $tokens as $token ) {
			$store->remove( $token );
		}
	}
}
