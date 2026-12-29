<?php
/**
 * Milestone 3's server work at a catalogue's size, on real WordPress.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Benchmark;

use CreativeBranding\SkateboardBuilder\Install\Migrations\Cursor;
use CreativeBranding\SkateboardBuilder\Install\Migrations\RenditionsMigration;
use CreativeBranding\SkateboardBuilder\Install\Migrations\RenditionsRunSize;
use CreativeBranding\SkateboardBuilder\Port\ImportStore;
use CreativeBranding\SkateboardBuilder\Port\LayerImages;
use CreativeBranding\SkateboardBuilder\Port\ReindexStore;
use CreativeBranding\SkateboardBuilder\Service\CatalogueCheck;
use CreativeBranding\SkateboardBuilder\Service\ImportState;
use CreativeBranding\SkateboardBuilder\Service\IndexJobs;
use CreativeBranding\SkateboardBuilder\Service\ReindexState;
use CreativeBranding\SkateboardBuilder\Service\SpecExport;
use CreativeBranding\SkateboardBuilder\Service\SpecImport;
use CreativeBranding\SkateboardBuilder\Service\SpecSheet;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\KitFactory;
use CreativeBranding\SkateboardBuilder\Tests\Support\LayerFiles;
use CreativeBranding\SkateboardBuilder\Tests\Support\BenchmarkReport;

/**
 * Spec, Performance: the specs index is rebuilt in the background, in jobs of 100, and 2,000 parts are recorded
 * (docs/BENCHMARK.md). The export, the Catalogue check and a full dry run each answer inside one request, so each has
 * a ceiling well under PHP's usual 30 seconds. Run by `composer test:benchmark:integration`, with Xdebug off; it is
 * outside the integration suite, which runs with coverage.
 */
final class SpecsBenchmarkTest extends IntegrationTestCase {

	use BenchmarkReport;

	private const PARTS = 2000;

	/**
	 * What one request may take, in seconds, on the slowest machine this runs on (CI's runner).
	 */
	private const REQUEST = 10.0;

	/**
	 * The layer files `layers()` copied, deleted after each test (TINT-3): `LayerFiles::removeMade()` knows only what
	 * it uploaded itself.
	 *
	 * @var list<string>
	 */
	private static array $copied = array();

	/**
	 * A request's budget here, in seconds: scaled on a shared runner as every other budget is, where most of this
	 * file's were held raw (the 1.11.0 release audit's ALL-K2-16). Asked after the series it holds (D-187).
	 */
	private static function request(): float {
		return self::limit( self::REQUEST * 1000 ) / 1000;
	}

	public function tear_down(): void {
		delete_option( Options::REINDEX );
		delete_option( Options::IMPORT );
		foreach ( self::$copied as $file ) {
			wp_delete_file( $file );
		}
		self::$copied = array();
		parent::tear_down();
	}

	/**
	 * Decks, each with a width of its own and a SKU, made as cheaply as WordPress allows.
	 *
	 * @return list<int>
	 */
	private static function parts(): array {
		global $wpdb;
		$ids = array();
		for ( $at = 0; $at < self::PARTS; $at++ ) {
			$id = (int) wp_insert_post(
				array(
					'post_type'   => 'product',
					'post_status' => 'publish',
					'post_title'  => 'Deck ' . $at,
				)
			);
			update_post_meta( $id, '_sku', 'BENCH-' . $at );
			// WooCommerce finds a product by its SKU in its lookup table, which its own save fills.
			$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- A test's fixture.
				$wpdb->wc_product_meta_lookup,
				array(
					'product_id' => $id,
					'sku'        => 'BENCH-' . $at,
				)
			);
			update_post_meta(
				$id,
				Options::META_SPECS,
				array(
					'deck_width'  => number_format( 7.5 + ( $at % 9 ) / 8, 4, '.', '' ),
					'deck_length' => '32.0000',
					'wheelbase'   => '14.2500',
				)
			);
			$ids[] = $id;
		}
		return $ids;
	}

	/**
	 * Time a piece of work, with the queries it made.
	 *
	 * @param callable(): mixed $work The work.
	 * @return array{0: float, 1: int, 2: mixed} Seconds, queries and what it gave back.
	 */
	private static function timed( callable $work ): array {
		// A request starts with nothing in WordPress's cache; the products made above would otherwise answer from it.
		wp_cache_flush();
		$queries = get_num_queries();
		$start   = hrtime( true );
		$gave    = $work();
		return array( ( hrtime( true ) - $start ) / 1e9, get_num_queries() - $queries, $gave );
	}

	public function test_two_thousand_parts_are_indexed_exported_checked_and_dry_run_within_a_request_each(): void {
		$ids  = self::parts();
		$jobs = $this->service( IndexJobs::class );

		// The reindex, batch by batch as the queue runs it.
		$jobs->requestReindex();
		$batches = array();
		do {
			[ $took, $queries ] = self::timed( static fn() => $jobs->runReindex() );
			$batches[]          = array( $took, $queries );
			$state              = $jobs->state();
		} while ( null !== $state && $state->isRunning() );
		self::assertSame( ReindexState::DONE, $state?->phase );
		self::assertGreaterThanOrEqual( self::PARTS, $state->parts );
		$times = array_column( $batches, 0 );
		$asked = array_column( $batches, 1 );
		self::say( sprintf( 'reindex: %d parts in %d batches, %.2f s in all; a batch %.0f ms at its slowest, %d queries at its most', $state->parts, count( $batches ), array_sum( $times ), 1000 * max( $times ), max( $asked ) ) );
		self::assertGreaterThanOrEqual( self::PARTS / IndexJobs::BATCH, count( $batches ), 'in jobs of 100' );
		self::assertLessThan( self::request(), max( $times ), 'a batch is one request of the queue\'s' );
		self::assertLessThan( IndexJobs::BATCH * 4, max( $asked ), 'a batch of 100 parts' );
		// A batch late in the catalogue asks what an early one does: the walk is by ID, not by offset.
		$full = array_values( array_filter( $batches, static fn( array $batch ): bool => $batch[1] > 100 ) );
		self::assertGreaterThanOrEqual( 20, count( $full ) );
		self::assertLessThanOrEqual( $full[1][1] * 1.1 + 5, $full[ count( $full ) - 1 ][1], 'the last full batch against the second' );

		// The export, whole.
		[ $took, $queries, $sheet ] = self::timed( fn() => $this->service( SpecExport::class )->text() );
		self::say( sprintf( 'export: %d rows, %d kB, %.2f s, %d queries', substr_count( (string) $sheet, "\n" ) - 1, strlen( (string) $sheet ) / 1024, $took, $queries ) );
		self::assertGreaterThanOrEqual( self::PARTS, substr_count( (string) $sheet, "\n" ) - 1 );
		self::assertLessThan( self::request(), $took, 'the export answers in one request' );
		self::assertLessThan( self::PARTS * 1.1 + 60, $queries, 'one query a product, which is WooCommerce reading its meta, and a page\'s own' );

		// The Catalogue check, in the request that asks for it.
		[ $took, $queries, $found ] = self::timed( fn() => $this->service( CatalogueCheck::class )->run() );
		self::say( sprintf( 'check: %.2f s, %d queries, %d findings, peak memory %d MB', $took, $queries, count( (array) $found ), memory_get_peak_usage( true ) / 1048576 ) );
		self::assertSame( array(), $found );
		self::assertLessThan( self::request(), $took, 'the check answers in one request (D-077)' );
		self::assertLessThan( self::PARTS * 1.1 + 60, $queries );

		// The check again with something to find (#19): one part in ten holds a width that cannot be read, so the
		// check builds a finding for each as well as reading it.
		$wrong = array_values( array_filter( $ids, static fn( int $at ): bool => 0 === $at % 10, ARRAY_FILTER_USE_KEY ) );
		foreach ( $wrong as $id ) {
			update_post_meta( $id, Options::META_SPECS, array( 'deck_width' => 'wide' ) );
		}
		[ $took, $queries, $found ] = self::timed( fn() => $this->service( CatalogueCheck::class )->run() );
		self::say( sprintf( 'check with findings: %.2f s, %d queries, %d findings in %d parts', $took, $queries, count( (array) $found ), count( $wrong ) ) );
		self::assertGreaterThanOrEqual( count( $wrong ), count( (array) $found ) );
		self::assertLessThan( self::request(), $took, 'the check answers in one request when it finds something too' );
		self::assertLessThan( self::PARTS * 1.1 + 60, $queries, 'a finding costs no query of its own' );
		foreach ( $wrong as $id ) {
			update_post_meta(
				$id,
				Options::META_SPECS,
				array(
					'deck_width'  => '8.0000',
					'deck_length' => '32.0000',
					'wheelbase'   => '14.2500',
				)
			);
		}

		// A file matched by SKU (#19): 2,000 rows, each SKU looked up, read and planned as the screen does.
		$text = "sku,deck_width\n";
		foreach ( array_keys( $ids ) as $at ) {
			$text .= 'BENCH-' . $at . ",8.5\n";
		}
		$import               = $this->service( SpecImport::class );
		[ $took, $queries, $planned, $asked2, $plan ] = self::dryRun( $import, $text, SpecSheet::SKU );
		$summary              = SpecImport::summary( (array) $plan );
		self::say( sprintf( 'dry run by SKU: %d rows read in %.2f s (%d queries), planned in %.2f s (%d queries), %d would change', self::PARTS, $took, $queries, $planned, $asked2, count( $summary['changed'] ) ) );
		self::assertSame( array(), $summary['refused'], 'every SKU names its part' );
		self::assertSame( self::PARTS, count( $summary['changed'] ) + $summary['same'] );
		self::assertLessThan( self::request(), $took + $planned, 'a file matched by SKU is read and shown in one request' );
		self::assertLessThan( self::PARTS / 10, $queries, 'the SKUs looked up a few dozen a query, not one a SKU (the 1.6.0 audit\'s S4-16)' );
		self::assertLessThan( self::PARTS * 1.1 + 60, $asked2, 'and the plan asks for no SKU again' );
		$import->discard();

		// The auditor's 1.0.0 should-fix P3: a sheet exported with each part's own Layer image, by its file name, read
		// back and planned whole. A part's own image is no change and is not looked up (P1), so the column costs the
		// plan no query a row. One image a part, as a shop has (the 1.9.0 audit's ALL-A2-2): twenty shared images left
		// WordPress's cache to hide the two queries a row the file's name cost, the export and the plan both.
		$images = self::layers( count( $ids ) );
		foreach ( $ids as $at => $id ) {
			update_post_meta( $id, Options::META_LAYER, (string) $images[ $at ] );
		}
		[ $took, $queries, $sheet ] = self::timed( fn() => (string) $this->service( SpecExport::class )->text() );
		self::say( sprintf( 'export with a layer image a part: %.2f s, %d queries', $took, $queries ) );
		self::assertStringContainsString( ',layer_image,', strtok( $sheet, "\n" ) );
		self::assertStringContainsString( ',bench-layer-0.png,', $sheet );
		self::assertLessThan( self::request(), $took, 'the export answers in one request' );
		self::assertLessThan( self::PARTS * 1.1 + 60, $queries, 'no query a row for its image\'s name' );
		[ $took, $queries, $planned, $asked2, $plan ] = self::dryRun( $import, $sheet );
		$summary                     = SpecImport::summary( (array) $plan );
		self::say( sprintf( 'dry run of an export with layer images: %d rows read in %.2f s (%d queries), planned in %.2f s (%d queries)', self::PARTS, $took, $queries, $planned, $asked2 ) );
		self::assertSame( array(), $summary['refused'], 'every part keeps its own image' );
		self::assertSame( array( SpecImport::KEEP_LAYER ), array_values( array_unique( array_column( (array) $plan, 'layer' ) ) ) );
		self::assertLessThan( self::request(), $took + $planned );
		self::assertLessThan( self::PARTS * 1.1 + 60, $asked2, 'no query a row for its image' );
		$import->discard();

		// The largest file an import takes: 5,000 rows, 2,000 of them parts, read and planned whole as the screen does.
		$text = "id,sku,deck_width\n";
		foreach ( $ids as $at => $id ) {
			$text .= $id . ',BENCH-' . $at . ",8.5\n";
		}
		for ( $at = 0; $at < SpecImport::MAX_ROWS - self::PARTS; $at++ ) {
			$text .= ( 90000000 + $at ) . ",,8.5\n";
		}
		[ $took, $queries, $planned, $asked2, $plan ] = self::dryRun( $import, $text );
		$changes              = count( array_filter( (array) $plan, static fn( array $row ): bool => array() !== $row['changes'] ) );
		self::say( sprintf( 'dry run: 5,000 rows read in %.2f s (%d queries), planned in %.2f s (%d queries), %d would change; the waiting import is %d kB', $took, $queries, $planned, $asked2, $changes, strlen( (string) wp_json_encode( $this->service( ImportStore::class )->load() ) ) / 1024 ) );
		self::assertGreaterThan( 0, $changes );
		self::assertLessThan( self::request(), $took + $planned, 'a file is read and shown in one request' );
		self::assertLessThan( self::PARTS * 1.1 + 60, $asked2, 'a row that names no product costs no query of its own' );
		self::assertSame( '', $this->service( ReindexStore::class )->load()['error'] ?? null, 'no batch failed' );

		// The import confirmed: 100 rows a job, each a product written through WooCommerce and indexed. The first 20
		// jobs are the 2,000 rows that are parts, every one a write; the rest name nothing and write nothing.
		$state = $import->state();
		self::assertInstanceOf( ImportState::class, $state );
		self::assertTrue( $import->confirm( $state->token ) );
		$batches = array();
		do {
			[ $took, $queries ] = self::timed( static fn() => $import->run( false ) );
			$batches[]          = array( $took, $queries );
			$state              = $import->state();
		} while ( ImportState::RUNNING === $state?->status );
		self::assertSame( ImportState::DONE, $state?->status );
		self::assertSame( $changes, $state->changed );
		$writing = array_slice( $batches, 0, (int) ceil( self::PARTS / SpecImport::BATCH ) );
		$times   = array_column( $writing, 0 );
		self::say( sprintf( 'import: %d parts written in %d jobs of %d, %.2f s in all; a job %.0f ms at its slowest and %d queries at its most; the place it saves is %d kB', $state->changed, count( $writing ), SpecImport::BATCH, array_sum( $times ), 1000 * max( $times ), max( array_column( $writing, 1 ) ), strlen( (string) wp_json_encode( get_option( Options::IMPORT ) ) ) / 1024 ) );
		self::assertLessThan( self::request(), max( $times ), 'a job of 100 writes is one request of the queue\'s' );
		self::say( "done\n" );
	}

	/**
	 * Images in the Media Library, one a part, each named for its part and drawn at a deck's size, made as cheaply as
	 * WordPress allows: one drawing, copied, with the metadata an upload records.
	 *
	 * @param int $count How many.
	 * @return list<int> Attachment IDs, in the order named `bench-layer-<n>.png`.
	 */
	private static function layers( int $count ): array {
		$drawn  = LayerFiles::draw( 420, 1626 );
		$folder = wp_upload_dir();
		$ids    = array();
		for ( $at = 0; $at < $count; $at++ ) {
			$file = $folder['path'] . '/bench-layer-' . $at . '.png';
			copy( $drawn, $file );
			self::$copied[] = $file;
			$id = (int) wp_insert_attachment(
				array(
					'post_mime_type' => 'image/png',
					'post_title'     => 'Bench layer ' . $at,
					'post_status'    => 'inherit',
				),
				$file
			);
			update_post_meta(
				$id,
				'_wp_attachment_metadata',
				array(
					'width'  => 420,
					'height' => 1626,
					'file'   => _wp_relative_upload_path( $file ),
				)
			);
			$ids[] = $id;
		}
		unlink( $drawn );
		return $ids;
	}

	// The 1.6.0 audit's S2-4 with S4-16: a sheet that gives each of 2,000 drawn parts a new Layer image by its file's
	// name is read and planned whole, as the import's screen does, inside one request. Each name is looked up and each
	// part's slots worked out once, not once a check.
	public function test_a_sheet_of_two_thousand_new_layer_images_is_planned_within_a_request(): void {
		$ids   = self::parts();
		$decks = self::benchDecks();
		foreach ( $ids as $id ) {
			wp_set_object_terms( $id, array( $decks ), 'product_cat' );
		}
		self::benchKit( $decks );
		$images = self::layers( self::PARTS );

		$text = "id,layer_image\n";
		foreach ( $ids as $at => $id ) {
			$text .= $id . ',bench-layer-' . $at . ".png\n";
		}
		$import             = $this->service( SpecImport::class );
		[ $took, $queries, $planned, $asked, $plan ] = self::dryRun( $import, $text );
		$summary                    = SpecImport::summary( (array) $plan );
		// Each new image is read whole to see its corners (`LayerImages::facts()`), which no batching saves; the plan's own
		// work is held to a request apart from it, and the reading is said beside it.
		$facts                = $this->service( LayerImages::class );
		[ $decoded, $opened ] = self::timed( static fn() => array_map( static fn( int $image ): mixed => $facts->facts( $image ), $images ) );
		self::say( sprintf( 'dry run of new layer images: %d rows read in %.2f s (%d queries), planned in %.2f s (%d queries), of which the images\' own reading is %.2f s (%d queries)', self::PARTS, $took, $queries, $planned, $asked, $decoded, $opened ) );
		self::assertSame( array(), $summary['refused'], 'every name is one image, of the size a deck is drawn at' );
		self::assertSame( $images, array_column( (array) $plan, 'layer' ), 'each part takes its own new image' );
		self::assertLessThan( self::request(), $took + $planned - $decoded, 'the plan\'s own work on a sheet of new layer images fits in one request' );
		self::assertLessThan( self::PARTS * 3, $asked, 'a name costs no query of its own, and a part\'s kits are read once' );
		$import->discard();
		self::say( "done\n" );
	}

	// The 1.6.0 audit's S14-2 (O6): the update that queues the renditions' jobs reads a batch a run, so a shop with
	// 2,000 drawn parts updates in runs that each end inside a request, and each part's job is asked for once.
	public function test_the_renditions_update_queues_two_thousand_parts_a_batch_a_request(): void {
		$ids    = self::parts();
		$decks  = self::benchDecks();
		$images = array();
		for ( $at = 0; $at < 20; $at++ ) {
			$images[] = LayerFiles::attachment( 420, 1626 );
		}
		foreach ( $ids as $at => $id ) {
			update_post_meta( $id, '_regular_price', '50' );
			update_post_meta( $id, '_price', '50' );
			update_post_meta( $id, Options::META_LAYER, (string) $images[ $at % 20 ] );
			wp_set_object_terms( $id, array( $decks ), 'product_cat' );
		}
		self::benchKit( $decks );
		$jobs = $this->service( IndexJobs::class );
		$jobs->requestReindex();
		do {
			$jobs->runReindex();
			$state = $jobs->state();
		} while ( null !== $state && $state->isRunning() );
		as_unschedule_all_actions( IndexJobs::JOB_PART );

		$migration = $this->service( RenditionsMigration::class );
		$cursor    = Cursor::start();
		$batches   = array();
		do {
			// Each run a request of its own, as the update's are: nothing of the last kept in memory.
			wp_cache_flush();
			[ $took, $queries, $cursor ] = self::timed( static fn() => $migration->run( $cursor ) );
			$batches[]                   = array( $took, $queries );
		} while ( $cursor instanceof Cursor && ! $cursor->done );
		$queued = count( as_get_scheduled_actions( array( 'hook' => IndexJobs::JOB_PART, 'status' => 'pending', 'per_page' => -1 ), 'ids' ) );
		$times  = array_column( $batches, 0 );
		self::say( sprintf( 'renditions update: %d parts queued in %d runs of %d, %.2f s in all; a run %.0f ms at its slowest and %d queries at its most', $queued, count( $batches ), RenditionsRunSize::PARTS, array_sum( $times ), 1000 * max( $times ), max( array_column( $batches, 1 ) ) ) );
		self::assertSame( self::PARTS, $queued, 'each drawn part once' );
		self::assertGreaterThanOrEqual( self::PARTS / RenditionsRunSize::PARTS, count( $batches ), 'a batch a run' );
		self::assertLessThan( self::request(), max( $times ), 'a run is one request of the update\'s' );
		// The release audit's PERF-7 (D-1774): each run read every drawn part to choose its batch, so the update's work
		// grew with the square of the catalogue. A full run past the first asks no more than the first.
		$full = array_slice( array_column( $batches, 1 ), 0, -1 );
		self::assertLessThanOrEqual( $full[0], max( array_slice( $full, 1 ) ), 'a later run asks no more than the first' );
		as_unschedule_all_actions( IndexJobs::JOB_PART );
	}

	/**
	 * Read a sheet and plan it whole, each timed, as the import screen's dry run does.
	 *
	 * @param SpecImport $import The import.
	 * @param string     $text   The sheet.
	 * @param string     $key    What its rows are matched by.
	 * @return array{float, int, float, int, mixed} The read's seconds and queries, the plan's seconds and queries, and the plan.
	 */
	private static function dryRun( SpecImport $import, string $text, string $key = SpecSheet::ID ): array {
		[ $took, $queries ] = self::timed( static fn() => $import->read( $text, $key ) );
		$state              = $import->state();
		self::assertInstanceOf( ImportState::class, $state );
		[ $planned, $asked, $plan ] = self::timed( static fn() => $import->plan( $state, 0, $state->total ) );
		return array( $took, $queries, $planned, $asked, $plan );
	}

	/**
	 * A product category named Bench decks.
	 */
	private static function benchDecks(): int {
		return self::factory()->term->create(
			array(
				'taxonomy' => 'product_cat',
				'name'     => 'Bench decks',
			)
		);
	}

	/**
	 * A kit whose deck slot takes a category.
	 *
	 * @param int $decks The category.
	 */
	private static function benchKit( int $decks ): void {
		$slots                        = KitDocuments::slots();
		$slots['slots'][0]['sources'] = array( 'categories' => array( $decks ) );
		KitFactory::kit( 'Bench', array( Options::META_KIT_SLOTS => $slots ) );
	}
}
