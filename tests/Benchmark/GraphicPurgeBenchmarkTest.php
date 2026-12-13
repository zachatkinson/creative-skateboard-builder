<?php
/**
 * The graphics' daily purge at 2,000 graphics due.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Benchmark;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Port\GraphicFiles;
use CreativeBranding\SkateboardBuilder\Port\GraphicJobs;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Service\GraphicPurge;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\RunnerSpeed;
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
		$limit = RunnerSpeed::limit( self::BUDGET );
		memory_reset_peak_usage();
		$queries = get_num_queries();
		$started = hrtime( true );
		$deleted = $this->service( GraphicPurge::class )->run( 0 );
		$took    = ( hrtime( true ) - $started ) / 1e6;
		$asked   = get_num_queries() - $queries;
		$peak    = memory_get_peak_usage( true );
		self::say( RunnerSpeed::line( self::BUDGET ) );
		self::say( sprintf( 'The graphics\' purge, %s due: %.0f ms, %s queries, PHP peak %.0f MB', number_format( self::DUE ), $took, number_format( $asked ), $peak / 1048576 ) );
		self::assertSame( self::DUE, $deleted, 'every graphic due is deleted in one run' );
		self::assertSame( 0, $store->unordered() );
		// Its own files alone: a file another test left in the site's folder is not this run's to count (#284, D-2609).
		self::assertSame( array(), array_values( array_filter( $made, 'file_exists' ) ), 'with their files' );
		self::assertFalse( as_has_scheduled_action( GraphicJobs::PURGE, null, Options::QUEUE_GROUP ), 'nothing is left for a run after' );
		self::assertLessThanOrEqual( self::QUERIES, $asked, 'the run\'s queries' );
		self::assertLessThanOrEqual( $limit, $took, sprintf( 'the run took %.0f ms, over the %.0f ms budget', $took, $limit ) );
	}
}
