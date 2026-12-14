<?php
/**
 * The migration framework against the database.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Domain\Kit\KitSettings;
use CreativeBranding\SkateboardBuilder\Install\Migrations\Cursor;
use CreativeBranding\SkateboardBuilder\Install\Migrations\KitSwitchesMigration;
use CreativeBranding\SkateboardBuilder\Install\Migrations\Migration;
use CreativeBranding\SkateboardBuilder\Install\Migrations\MigrationRegistry;
use CreativeBranding\SkateboardBuilder\Install\Migrations\MigrationRunner;
use CreativeBranding\SkateboardBuilder\Install\Migrations\ReservedSlotKeysMigration;
use CreativeBranding\SkateboardBuilder\Install\Migrations\RunResult;
use CreativeBranding\SkateboardBuilder\Install\Migrations\SpecColumnsMigration;
use CreativeBranding\SkateboardBuilder\Domain\Spec\IndexedSpec;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Origin;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use CreativeBranding\SkateboardBuilder\Port\SpecIndex;
use CreativeBranding\SkateboardBuilder\Repository\SpecIndexRepository;
use DateTimeImmutable;
use DateTimeZone;
use CreativeBranding\SkateboardBuilder\Port\Clock;
use CreativeBranding\SkateboardBuilder\Port\KitMeta;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Port\Queue;
use CreativeBranding\SkateboardBuilder\Repository\MigrationRepository;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Install\Migrations\MigrationState;
use CreativeBranding\SkateboardBuilder\Install\Migrations\MigrationStatus;
use CreativeBranding\SkateboardBuilder\Support\Tables;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\BatchMigration;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\ThrowingMigration;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\KitFactory;

/**
 * The repository's lock and versions as rows (D-021), and the runner over the real store, clock, queue and log: a
 * run stopped halfway resumes through Action Scheduler and matches an uninterrupted run; a failure is in
 * WooCommerce's log under the plugin's source (docs/ROADMAP.md, milestone 1: Migrations).
 */
final class MigrationTest extends IntegrationTestCase {

	private MigrationRepository $store;

	public function set_up(): void {
		parent::set_up();
		$this->store = $this->service( MigrationRepository::class );
	}

	/**
	 * A runner over the real adapters and the migrations given.
	 */
	private function runner( \CreativeBranding\SkateboardBuilder\Install\Migrations\Migration ...$migrations ): MigrationRunner {
		return new MigrationRunner( new MigrationRegistry( ...$migrations ), $this->store, $this->service( Clock::class ), $this->service( Logger::class ), $this->service( Queue::class ) );
	}

	public function test_the_lock_is_one_row_with_autoload_off_read_from_the_table(): void {
		global $wpdb;
		self::assertNull( $this->store->lockValue() );
		self::assertTrue( $this->store->acquireLock( 1_800_000_000, 300 ) );
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT option_value, autoload FROM %i WHERE option_name = %s', $wpdb->options, Options::MIGRATION_LOCK ), ARRAY_A ); // phpcs:ignore
		self::assertIsArray( $row );
		self::assertSame( 'off', $row['autoload'] );
		self::assertMatchesRegularExpression( '/^1800000000:[0-9a-f]{16}$/', $row['option_value'], 'the moment, then the holder\'s token (D-033)' );
		self::assertFalse( $this->store->acquireLock( 1_800_000_100, 300 ), 'held' );
		self::assertFalse( $this->store->acquireLock( 1_800_000_300, 300 ), 'held until the TTL has passed' );

		self::assertTrue( $this->store->refreshLock( 1_800_000_200 ) );
		self::assertStringStartsWith( '1800000200:', (string) $this->store->lockValue() );
		self::assertSame( $this->store->lockValue(), get_option( Options::MIGRATION_LOCK ), 'the options cache is not stale' );
		self::assertTrue( $this->store->refreshLock( 1_800_000_200 ), 'the same second again: still held' );

		self::assertTrue( $this->store->acquireLock( 1_800_000_501, 300 ), 'taken over once expired' );
		self::assertStringStartsWith( '1800000501:', (string) $this->store->lockValue() );

		$this->store->releaseLock();
		self::assertNull( $this->store->lockValue() );
		self::assertFalse( get_option( Options::MIGRATION_LOCK ) );
	}

	public function test_a_lock_another_holder_took_over_is_neither_refreshed_nor_released(): void {
		global $wpdb;
		self::assertTrue( $this->store->acquireLock( 1_800_000_000, 300 ) );
		// Another process decides this one crashed and takes the lock: the row now carries its token.
		$theirs = '1800000400:' . str_repeat( 'f', 16 );
		$wpdb->update( $wpdb->options, array( 'option_value' => $theirs ), array( 'option_name' => Options::MIGRATION_LOCK ) );
		wp_cache_delete( Options::MIGRATION_LOCK, 'options' );

		self::assertFalse( $this->store->refreshLock( 1_800_000_450 ), 'no longer this process\'s' );
		self::assertSame( $theirs, $this->store->lockValue(), 'not written over' );
		$this->store->releaseLock();
		self::assertSame( $theirs, $this->store->lockValue(), 'not released' );
		self::assertFalse( $this->store->refreshLock( 1_800_000_460 ), 'and stays lost' );

		$this->store->clearLock();
		self::assertNull( $this->store->lockValue(), 'deactivation removes it whoever holds it' );
		self::assertFalse( get_option( Options::MIGRATION_LOCK ) );
	}

	public function test_a_lock_written_before_the_token_existed_expires_like_any_other(): void {
		global $wpdb;
		$wpdb->insert( $wpdb->options, array( 'option_name' => Options::MIGRATION_LOCK, 'option_value' => '1800000000', 'autoload' => 'off' ) );
		self::assertFalse( $this->store->acquireLock( 1_800_000_300, 300 ) );
		self::assertTrue( $this->store->acquireLock( 1_800_000_301, 300 ) );
	}

	public function test_a_table_that_could_not_be_created_fails_the_migration_and_is_tried_again(): void {
		global $wpdb;
		$specs = Tables::specs();
		$this->withRealTables(
			function () use ( $wpdb, $specs ): void {
				$wpdb->query( 'DROP TABLE IF EXISTS ' . $specs ); // phpcs:ignore
				delete_option( Options::DB_VERSION );
				delete_option( Options::MIGRATIONS );
				// The database refuses this one table, as it would without the CREATE privilege.
				$refuse = static fn( string $query ): string => str_contains( $query, 'CREATE TABLE ' . $specs ) ? 'CREATE TABLE ' . $specs . ' (broken' : $query;
				add_filter( 'query', $refuse );
				$wpdb->suppress_errors( true );
				$result = $this->service( MigrationRunner::class )->run();
				$wpdb->suppress_errors( false );
				remove_filter( 'query', $refuse );

				self::assertSame( RunResult::Failed, $result, 'dbDelta() does not throw; the migration checks its tables' );
				self::assertFalse( get_option( Options::DB_VERSION ), 'the version is left behind' );
				$state = MigrationState::fromArray( 'schema_1', $this->store->state( 'schema_1' ) );
				self::assertSame( MigrationStatus::Failed, $state->status );
				self::assertStringContainsString( $specs, $state->error, 'the error names the table' );
				self::assertNull( $this->store->lockValue(), 'the lock is released' );
				self::assertCount( 1, self::pendingJobs( Options::JOB_MIGRATE ), 'the next attempt is scheduled' );

				// Once the wait has passed and the database allows it, the same migration finishes.
				delete_option( Options::MIGRATIONS );
				self::assertSame( RunResult::Finished, $this->service( MigrationRunner::class )->run() );
				self::assertNotNull( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $specs ) ) );
			}
		);
		self::assertSame( MigrationRegistry::VERSION, get_option( Options::DB_VERSION ) );
	}

	// The spec reviewer's should-fix 2, milestone 4: the first table added after a release, and nothing started from
	// that release's state to show it arriving. 0.3.1 left schema version 2, its three migrations done, and two tables.
	public function test_a_site_on_0_3_1_gains_the_parts_table_and_nothing_else_is_run_again(): void {
		global $wpdb;
		$parts = Tables::parts();
		$this->withRealTables(
			function () use ( $wpdb, $parts ): void {
				delete_option( Options::DB_VERSION );
				delete_option( Options::MIGRATIONS );
				self::assertSame( RunResult::Finished, $this->service( MigrationRunner::class )->run() );

				// As 0.3.1 left the site.
				$wpdb->query( 'DROP TABLE IF EXISTS ' . $parts ); // phpcs:ignore
				$states = get_option( Options::MIGRATIONS );
				self::assertIsArray( $states );
				self::assertSame( array( 'schema_1', 'noop_1', 'spec_tables_1', 'schema_2', 'reserved_slot_keys_1', 'spec_tables_2', 'layer_renditions_1', 'schema_3', 'layer_renditions_2', 'schema_4', 'upkeep_1', 'schema_5', 'kit_switches_1' ), array_keys( $states ) );
				$later  = array(
					'schema_2'             => true,
					'reserved_slot_keys_1' => true,
					'spec_tables_2'        => true,
				);
				$before = array_diff_key( $states, $later );
				update_option( Options::MIGRATIONS, $before, false );
				update_option( Options::DB_VERSION, '2', true );
				self::assertNull( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $parts ) ) );

				$runner = $this->service( MigrationRunner::class );
				self::assertTrue( $runner->needed(), 'behind' );
				self::assertSame( RunResult::Finished, $runner->run() );
				self::assertSame( $parts, $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $parts ) ) );
				self::assertSame( MigrationRegistry::VERSION, get_option( Options::DB_VERSION ) );
				$after = get_option( Options::MIGRATIONS );
				self::assertIsArray( $after );
				self::assertSame( $before, array_diff_key( $after, $later ), 'the three it had run are as they were' );
				self::assertSame( MigrationStatus::Done, MigrationState::fromArray( 'schema_2', $after['schema_2'] ?? null )->status );
				self::assertFalse( $runner->needed() );
			}
		);
	}

	// D-289: 0.9.0 left schema version 6 and a parts table with no look or card. The columns are added to the rows
	// already there, empty, and nothing else is run again.
	public function test_a_site_on_0_9_0_gains_the_look_and_card_columns_and_keeps_its_rows(): void {
		global $wpdb;
		$parts = Tables::parts();
		$this->withRealTables(
			function () use ( $wpdb, $parts ): void {
				delete_option( Options::DB_VERSION );
				delete_option( Options::MIGRATIONS );
				self::assertSame( RunResult::Finished, $this->service( MigrationRunner::class )->run() );

				// As 0.9.0 left the site, with one part's row kept.
				$wpdb->query( 'ALTER TABLE ' . $parts . ' DROP COLUMN look, DROP COLUMN card' ); // phpcs:ignore
				$wpdb->query( $wpdb->prepare( 'INSERT INTO %i (part_id, context, parent_id, sellable, brand, price, in_stock, stock, attributes, specs, read_at) VALUES (41, %s, 0, 1, %s, 6000, 1, NULL, %s, %s, 1795000000)', $parts, 'ctx', 'katie', '{}', '{"deck_width":"8.2500"}' ) ); // phpcs:ignore
				$states = get_option( Options::MIGRATIONS );
				self::assertIsArray( $states );
				unset( $states['schema_3'] );
				update_option( Options::MIGRATIONS, $states, false );
				update_option( Options::DB_VERSION, '6', true );

				$runner = $this->service( MigrationRunner::class );
				self::assertTrue( $runner->needed(), 'behind' );
				self::assertSame( RunResult::Finished, $runner->run() );
				$columns = $wpdb->get_col( 'SHOW COLUMNS FROM ' . $parts ); // phpcs:ignore
				self::assertContains( 'look', $columns );
				self::assertContains( 'card', $columns );
				self::assertSame( MigrationRegistry::VERSION, get_option( Options::DB_VERSION ) );
				$after = get_option( Options::MIGRATIONS );
				self::assertIsArray( $after );
				self::assertSame( $states, array_diff_key( $after, array( 'schema_3' => true ) ), 'the rest are as they were' );
				$row = $wpdb->get_row( $wpdb->prepare( 'SELECT price, specs, look, card FROM %i WHERE part_id = 41', $parts ), ARRAY_A ); // phpcs:ignore
				self::assertSame(
					array(
						'price' => '6000',
						'specs' => '{"deck_width":"8.2500"}',
						'look'  => null,
						'card'  => null,
					),
					$row,
					'the row kept, its look and card empty'
				);
				self::assertFalse( $runner->needed() );
			}
		);
	}

	// Zach, 3 Dec (D-1344), expand and contract: 1.7.0 stopped reading and writing the specs index's `source` and
	// `source_ref`, each with an empty default, and 1.8.0 drops them (L3-6, D-1955). dbDelta() never drops a column, so
	// the migration does, those still there; every row is kept. A 1.7.0 queue runner still at work after the update
	// names neither column, so its writes land before and after the drop.
	public function test_a_site_on_1_7_0_loses_the_spec_index_source_columns_and_keeps_its_rows(): void {
		global $wpdb;
		$specs = Tables::specs();
		$this->withRealTables(
			function () use ( $wpdb, $specs ): void {
				delete_option( Options::DB_VERSION );
				delete_option( Options::MIGRATIONS );
				self::assertSame( RunResult::Finished, $this->service( MigrationRunner::class )->run() );
				self::assertSame( array( 'part_id', 'spec', 'number', 'text', 'indexed_at' ), $wpdb->get_col( 'SHOW COLUMNS FROM ' . $specs ), 'a new site never has them' ); // phpcs:ignore

				// As 1.7.0 left the site: its table (v1.7.0's src/Install/Schema.php), each source with an empty default,
				// and rows 1.6.0 wrote with their sources and 1.7.0 without.
				$wpdb->query( 'DROP TABLE ' . $specs ); // phpcs:ignore
				$wpdb->query( 'CREATE TABLE ' . $specs . " ( part_id bigint(20) unsigned NOT NULL, spec varchar(32) NOT NULL, number decimal(10,4) NULL, text varchar(64) NULL, source varchar(16) NOT NULL DEFAULT '', source_ref varchar(191) NOT NULL DEFAULT '', indexed_at datetime NOT NULL, PRIMARY KEY  (part_id,spec), KEY spec_number (spec,number), KEY spec_text (spec,text) ) " . $wpdb->get_charset_collate() ); // phpcs:ignore
				$wpdb->query( $wpdb->prepare( "INSERT INTO %i (part_id, spec, number, text, source, source_ref, indexed_at) VALUES (41, 'deck_width', 8.2500, NULL, 'attribute', 'pa_width', '2026-11-30 12:00:00'), (41, 'height_class', NULL, 'mid', 'field', '', '2026-11-30 12:00:00')", $specs ) ); // phpcs:ignore
				$wpdb->query( $wpdb->prepare( "INSERT INTO %i (part_id, spec, number, text, indexed_at) VALUES (40, 'deck_width', 8.0000, NULL, '2026-12-04 08:00:00')", $specs ) ); // phpcs:ignore
				$states = get_option( Options::MIGRATIONS );
				self::assertIsArray( $states );
				unset( $states['schema_5'] );
				update_option( Options::MIGRATIONS, $states, false );
				update_option( Options::DB_VERSION, '10', true );

				// While the migration waits, a part indexed then gets its rows, the table as it is.
				$at = new DateTimeImmutable( '2026-12-04 09:00:00', new DateTimeZone( 'UTC' ) );
				$this->service( SpecIndex::class )->replace( 42, array( new IndexedSpec( SpecKey::DeckWidth, '8.5000', Origin::Field ) ), $at );

				$runner = $this->service( MigrationRunner::class );
				self::assertTrue( $runner->needed(), 'behind' );
				self::assertSame( RunResult::Finished, $runner->run() );
				self::assertSame( '', $wpdb->last_error, 'no database error' );
				self::assertSame( array( 'part_id', 'spec', 'number', 'text', 'indexed_at' ), $wpdb->get_col( 'SHOW COLUMNS FROM ' . $specs ), 'both columns dropped' ); // phpcs:ignore
				self::assertSame( MigrationRegistry::VERSION, get_option( Options::DB_VERSION ) );
				$after = get_option( Options::MIGRATIONS );
				self::assertIsArray( $after );
				self::assertSame( $states, array_diff_key( $after, array( 'schema_5' => true ) ), 'the rest are as they were' );
				self::assertFalse( $runner->needed() );

				// A 1.7.0 queue runner still at work writes as 1.7.0 did, naming neither column, and the table takes it.
				self::assertSame( 1, $wpdb->query( $wpdb->prepare( "REPLACE INTO %i (part_id, spec, number, text, indexed_at) VALUES (44, 'deck_width', 8.0000, NULL, '2026-12-04 09:00:00')", $specs ) ) ); // phpcs:ignore
				$this->service( SpecIndex::class )->replace( 43, array( new IndexedSpec( SpecKey::DeckWidth, '7.7500', Origin::Table, 'independent:129' ) ), $at );

				// A fresh repository, so nothing it read before the migration answers for the table.
				$read = ( new SpecIndexRepository() )->specsOf( 40, 41, 42, 43, 44 );
				self::assertSame( '8.0000', $read[40]->toIndex()['deck_width'] ?? null, 'the rows 1.7.0 wrote are read' );
				self::assertSame( '8.2500', $read[41]->toIndex()['deck_width'] ?? null, 'and those 1.6.0 wrote' );
				self::assertSame( 'mid', $read[41]->toIndex()['height_class'] ?? null );
				self::assertSame( '8.5000', $read[42]->toIndex()['deck_width'] ?? null, 'and the one written while it waited' );
				self::assertSame( '7.7500', $read[43]->toIndex()['deck_width'] ?? null );
				self::assertSame( '8.0000', $read[44]->toIndex()['deck_width'] ?? null, 'and the old runner\'s' );
				self::assertTrue( ( new SpecColumnsMigration() )->run( Cursor::start() )->done, 'a second run finds nothing to drop' );
				self::assertSame( array( 'part_id', 'spec', 'number', 'text', 'indexed_at' ), $wpdb->get_col( 'SHOW COLUMNS FROM ' . $specs ) ); // phpcs:ignore
			}
		);
	}

	// The 1.9.0 audit's ALL-A-4: 1.8.0's drop of the source columns throws where a column is still there after it, so
	// the runner fails the step, keeps the version behind and tries again later. Nothing ran that path.
	public function test_a_source_column_the_drop_leaves_fails_the_step_and_it_is_tried_again(): void {
		global $wpdb;
		$specs = Tables::specs();
		$this->withRealTables(
			function () use ( $wpdb, $specs ): void {
				delete_option( Options::DB_VERSION );
				delete_option( Options::MIGRATIONS );
				self::assertSame( RunResult::Finished, $this->service( MigrationRunner::class )->run() );
				$wpdb->query( 'ALTER TABLE ' . $specs . " ADD COLUMN source varchar(16) NOT NULL DEFAULT '', ADD COLUMN source_ref varchar(191) NOT NULL DEFAULT ''" ); // phpcs:ignore
				$states = get_option( Options::MIGRATIONS );
				self::assertIsArray( $states );
				unset( $states['schema_5'] );
				update_option( Options::MIGRATIONS, $states, false );
				update_option( Options::DB_VERSION, '10', true );
				// The database takes the statement and changes nothing, as a server that ignores it would.
				$ignore = static fn( string $query ): string => str_starts_with( $query, 'ALTER TABLE `' . $specs . '` DROP COLUMN' ) ? 'SELECT 1' : $query;
				add_filter( 'query', $ignore );
				$result = $this->service( MigrationRunner::class )->run();
				remove_filter( 'query', $ignore );

				self::assertSame( RunResult::Failed, $result );
				self::assertSame( '10', get_option( Options::DB_VERSION ), 'the version is left behind' );
				$state = MigrationState::fromArray( 'schema_5', $this->store->state( 'schema_5' ) );
				self::assertSame( MigrationStatus::Failed, $state->status );
				self::assertSame( 'The specs index still has source, source_ref.', $state->error );
				self::assertNotNull( $state->toArray()['retry_at'], 'it is tried again later' );
				self::assertCount( 1, self::pendingJobs( Options::JOB_MIGRATE ), 'the next attempt is scheduled' );

				delete_option( Options::MIGRATIONS );
				update_option( Options::MIGRATIONS, $states, false );
				self::assertSame( RunResult::Finished, $this->service( MigrationRunner::class )->run(), 'once the database takes it, the step finishes' );
				self::assertSame( array( 'part_id', 'spec', 'number', 'text', 'indexed_at' ), $wpdb->get_col( 'SHOW COLUMNS FROM ' . $specs ) ); // phpcs:ignore
			}
		);
	}

	// The 1.6.0 audit's S13-12: the shop keeps working while a migration waits (AUDIT.md, Upgrades). An update swaps the
	// files and queues the migrations; until the job runs, the code meets the schema it left behind. Here the parts
	// table lacks the look and card columns, as 0.9.0 left it, and the state route is asked before the runner.
	public function test_the_state_route_answers_with_no_database_error_while_a_migration_waits(): void {
		global $wpdb;
		$parts = Tables::parts();
		$this->withRealTables(
			function () use ( $wpdb, $parts ): void {
				global $EZSQL_ERROR;
				delete_option( Options::DB_VERSION );
				delete_option( Options::MIGRATIONS );
				self::assertSame( RunResult::Finished, $this->service( MigrationRunner::class )->run() );
				$wpdb->query( 'ALTER TABLE ' . $parts . ' DROP COLUMN look, DROP COLUMN card' ); // phpcs:ignore
				$states = get_option( Options::MIGRATIONS );
				self::assertIsArray( $states );
				unset( $states['schema_3'] );
				update_option( Options::MIGRATIONS, $states, false );
				update_option( Options::DB_VERSION, '6', true );

				$decks = self::factory()->term->create( array( 'taxonomy' => 'product_cat' ) );
				$deck  = new \WC_Product_Simple();
				$deck->set_name( 'Deck 8.25' );
				$deck->set_status( 'publish' );
				$deck->set_regular_price( '60' );
				$deck->update_meta_data( Options::META_SPECS, array( 'deck_width' => '8.2500' ) );
				$deck->save();
				wp_set_object_terms( $deck->get_id(), array( $decks ), 'product_cat' );
				$slots                        = KitDocuments::slots();
				$slots['slots']               = array( $slots['slots'][0] );
				$slots['slots'][0]['sources'] = array( 'categories' => array( $decks ) );
				$kit                          = KitFactory::kit( 'While it waits', array( Options::META_KIT_SLOTS => $slots ) )->get_id();
				wp_cache_flush();

				$errors    = is_array( $EZSQL_ERROR ) ? count( $EZSQL_ERROR ) : 0;
				$suppress  = $wpdb->suppress_errors( true );
				$responses = array();
				try {
					// The route registered here, as StateRouteTest does: an earlier test may have left the plugin's hooks off.
					$this->service( \CreativeBranding\SkateboardBuilder\Rest\StateRoute::class )->register();
					$this->restRoutes();
					foreach ( array( array(), array( 'picks' => array( 'deck' => $deck->get_id() ) ) ) as $query ) {
						$request = new \WP_REST_Request( 'GET', '/cbuild/v1/kits/' . $kit . '/state' );
						$request->set_query_params( $query );
						$responses[] = rest_get_server()->dispatch( $request )->get_status();
					}
				} finally {
					$wpdb->suppress_errors( $suppress );
					wp_delete_post( $kit, true );
					$deck->delete( true );
					wp_delete_term( $decks, 'product_cat' );
					// The schema put back whatever the asks said, so no later test meets the columns dropped.
					$this->service( MigrationRunner::class )->run();
				}
				$said = array_map( static fn( array $error ): string => (string) ( $error['error_str'] ?? '' ), array_slice( is_array( $EZSQL_ERROR ) ? $EZSQL_ERROR : array(), $errors ) );
				self::assertSame( array( 200, 200 ), $responses, 'the builder answers' );
				self::assertSame( array(), $said, 'and asks the database nothing the old schema lacks' );
				self::assertSame( MigrationRegistry::VERSION, get_option( Options::DB_VERSION ), 'the waiting migration ran' );
				self::assertContains( 'look', $wpdb->get_col( 'SHOW COLUMNS FROM ' . $parts ) ); // phpcs:ignore
			}
		);
	}

	// Audit 19, milestone 6 (D-169): 0.6.0 refuses a slot keyed with a word the build link keeps for itself, which a
	// kit saved by 0.5.0 may hold. 0.5.0 left schema version 3 with its four migrations done.
	public function test_a_site_on_0_5_0_with_a_slot_keyed_review_has_it_renamed_and_the_kit_reads(): void {
		$kit   = KitFactory::kit( 'Complete' )->get_id();
		$slots = KitDocuments::slots();
		$keys  = array_column( $slots['slots'], 'key' );
		$risers  = (int) array_search( 'risers', $keys, true );
		$slots['slots'][ $risers ]['key'] = 'review';
		$presets                        = array(
			'schema_version' => 1,
			'presets'        => array(
				array(
					'name'        => 'Street',
					'description' => 'A street build.',
					'picks'       => array(
						'deck'     => 11,
						'trucks'   => 21,
						'wheels'   => 31,
						'review'   => 12,
						'bearings' => 41,
						'hardware' => 51,
						'grip'     => 61,
					),
				),
			),
		);
		// As 0.5.0 saved it, which read it: JSON in the meta, written past 0.6.0's schema.
		update_post_meta( $kit, Options::META_KIT_SLOTS, wp_slash( (string) wp_json_encode( $slots ) ) );
		update_post_meta( $kit, Options::META_KIT_PRESETS, wp_slash( (string) wp_json_encode( $presets ) ) );
		wc_delete_product_transients( $kit );
		$this->service( Kits::class )->forget();
		self::assertNull( $this->service( Kits::class )->kit( $kit ), 'as 0.6.0 reads it before the migration' );

		$states = get_option( Options::MIGRATIONS );
		self::assertIsArray( $states );
		update_option(
			Options::MIGRATIONS,
			array_diff_key(
				$states,
				array(
					'reserved_slot_keys_1' => true,
					'spec_tables_2'        => true,
				)
			),
			false
		);
		update_option( Options::DB_VERSION, '3', true );
		// In the bin as the upgrade runs: restored later, it would keep its reserved key and stop reading, since the
		// migration does not run again (Cowork's review, minor 21).
		wp_trash_post( $kit );
		$runner = $this->service( MigrationRunner::class );
		self::assertTrue( $runner->needed() );
		self::assertSame( RunResult::Finished, $runner->run() );
		self::assertSame( MigrationRegistry::VERSION, get_option( Options::DB_VERSION ) );
		wp_untrash_post( $kit );
		wp_publish_post( $kit );

		$stored = json_decode( (string) get_post_meta( $kit, Options::META_KIT_SLOTS, true ), true );
		self::assertSame( 'review_slot', $stored['slots'][ $risers ]['key'] );
		self::assertSame( $slots['slots'][ $risers ]['label'], $stored['slots'][ $risers ]['label'] );
		self::assertSame(
			array(
				'deck'        => 11,
				'trucks'      => 21,
				'wheels'      => 31,
				'review_slot' => 12,
				'bearings'    => 41,
				'hardware'    => 51,
				'grip'        => 61,
			),
			json_decode( (string) get_post_meta( $kit, Options::META_KIT_PRESETS, true ), true )['presets'][0]['picks']
		);
		$this->service( Kits::class )->forget();
		$read = $this->service( Kits::class )->kit( $kit );
		self::assertNotNull( $read, 'the kit reads' );
		self::assertNotNull( $read->slots->get( 'review_slot' ) );

		// Run again, as a second request might: nothing more is renamed.
		( new ReservedSlotKeysMigration( $this->service( KitMeta::class ), $this->service( Logger::class ) ) )->run( Cursor::start() );
		self::assertSame( $stored, json_decode( (string) get_post_meta( $kit, Options::META_KIT_SLOTS, true ), true ) );
	}

	// The release audit's ALL-T-6 (D-2903): each earlier release that changed stored data has a case that starts from
	// that release's state and runs the real runner, and 1.10.0 had none. 1.9.0 left schema version 11 and its twelve
	// migrations done. The update writes each set-up kit's switches as its own, with none following the shop, so no
	// shop default reaches a kit saved before (D-2492, D-2542), and runs nothing else again.
	public function test_a_site_on_1_9_0_has_each_kits_switches_written_as_its_own_and_nothing_else_is_run_again(): void {
		// As 1.9.0 saved them: one kit with settings of its own, one with none, and one never set up, with no slots.
		$own      = array(
			'schema_version' => 1,
			'view_3d'        => true,
			'ratings'        => false,
		);
		$kits     = array(
			'own'   => KitFactory::kit( 'Kit with its own', array( Options::META_KIT_SETTINGS => $own ) )->get_id(),
			'plain' => KitFactory::kit( 'Kit with no settings' )->get_id(),
			'new'   => KitFactory::kit( 'Kit never set up', array( Options::META_KIT_SLOTS => null ) )->get_id(),
		);
		$stored   = static function ( int $kit ): ?array {
			$text = get_post_meta( $kit, Options::META_KIT_SETTINGS, true );
			return is_string( $text ) && '' !== $text ? json_decode( $text, true ) : null;
		};
		self::assertSame( array( $own, null, null ), array_map( $stored, array_values( $kits ) ), 'as 1.9.0 left them, with no list' );
		$before = array_map( static fn( int $kit ): KitSettings => KitSettings::fromDocument( $stored( $kit ) ), $kits );
		// The shop's defaults, none the plugin's: were one to reach a kit, the kit would read otherwise.
		$settings = get_option( Options::SETTINGS, array() );
		self::assertIsArray( $settings );
		update_option( Options::SETTINGS, array( 'switch_defaults' => array_fill_keys( array( 'guide', 'ratings', 'tricks', 'save_build', 'own_graphic' ), false ) + array( 'board_view' => '3d' ) ) + $settings );

		$states = get_option( Options::MIGRATIONS );
		self::assertIsArray( $states );
		self::assertSame( 'kit_switches_1', array_key_last( $states ), '1.10.0\'s one migration is the last' );
		$earlier = array_diff_key( $states, array( 'kit_switches_1' => true ) );
		self::assertCount( 12, $earlier, '1.9.0\'s twelve' );
		update_option( Options::MIGRATIONS, $earlier, false );
		update_option( Options::DB_VERSION, '11', true );

		$runner = $this->service( MigrationRunner::class );
		self::assertTrue( $runner->needed(), 'behind' );
		self::assertSame( RunResult::Finished, $runner->run() );
		self::assertSame( MigrationRegistry::VERSION, get_option( Options::DB_VERSION ) );
		$after = get_option( Options::MIGRATIONS );
		self::assertIsArray( $after );
		self::assertSame( $earlier, array_diff_key( $after, array( 'kit_switches_1' => true ) ), 'the twelve it had run are as they were' );
		self::assertSame( MigrationStatus::Done, MigrationState::fromArray( 'kit_switches_1', $after['kit_switches_1'] ?? null )->status );
		self::assertFalse( $runner->needed() );

		foreach ( array( 'own', 'plain' ) as $name ) {
			$document = $stored( $kits[ $name ] );
			self::assertIsArray( $document, $name );
			self::assertSame( array(), $document['shop_switches'] ?? null, $name . ': none follows the shop' );
			self::assertFalse( $document['own_graphic'] ?? null, $name . ': Your own graphic stays off (D-2495)' );
			self::assertEquals( $before[ $name ], KitSettings::fromDocument( $document ), $name . ': as 1.9.0 reads it after a rollback, as it was' );
			$this->service( Kits::class )->forget();
			self::assertEquals( $before[ $name ], $this->service( Kits::class )->kit( $kits[ $name ] )?->settings, $name . ': and as this release reads it, no shop default reaching it' );
		}
		self::assertSame( array( true, false ), array( $stored( $kits['own'] )['view_3d'] ?? null, $stored( $kits['own'] )['ratings'] ?? null ), 'what the kit set is kept' );
		self::assertNull( $stored( $kits['new'] ), 'a kit never set up is left, to start on the shop\'s defaults' );

		// A second run, as a second request might make: nothing is written again.
		$written = array_map( static fn( int $kit ): mixed => get_post_meta( $kit, Options::META_KIT_SETTINGS, true ), $kits );
		self::assertSame( RunResult::NotNeeded, $runner->run() );
		self::assertTrue( $this->service( KitSwitchesMigration::class )->run( Cursor::start() )->done, 'and the step itself, run again, finds each kit\'s list there' );
		self::assertSame( $written, array_map( static fn( int $kit ): mixed => get_post_meta( $kit, Options::META_KIT_SETTINGS, true ), $kits ) );
		self::assertSame( $after, get_option( Options::MIGRATIONS ), 'and no state changes' );
	}

	public function test_a_lock_row_holding_junk_is_not_taken_over(): void {
		global $wpdb;
		$wpdb->insert( $wpdb->options, array( 'option_name' => Options::MIGRATION_LOCK, 'option_value' => 'not a time', 'autoload' => 'off' ) );
		self::assertFalse( $this->store->acquireLock( 1_900_000_000, 300 ), 'a value that is not a time is left to a person' );
	}

	public function test_two_real_processes_racing_for_the_lock_one_wins(): void {
		if ( ! self::hasWpCli() ) {
			self::markTestSkipped( 'Needs wp on the path (wp-env).' );
		}
		// Two calls in one PHPUnit process pass even with a broken lock, and the test transaction hides one
		// connection's writes from another (D-021), so two `wp` processes race on the integration site.
		$this->raceForTheLock( 'fresh', static fn() => self::wp( 'option', 'delete', Options::MIGRATION_LOCK ) );

		// An expired lock: both see it expired, one compare-and-swap wins.
		$this->raceForTheLock(
			'expired',
			static function (): void {
				self::wp( 'option', 'delete', Options::MIGRATION_LOCK );
				$old = self::wpEval( 'global $wpdb; $wpdb->insert( $wpdb->options, array( "option_name" => "' . Options::MIGRATION_LOCK . '", "option_value" => (string) ( time() - 301 ), "autoload" => "off" ) ); echo "seeded";' );
				self::assertSame( 'seeded', $old['out'], $old['err'] );
			}
		);
	}

	/**
	 * Start two processes that take the lock at the same moment, and assert exactly one did. Each says whether it was
	 * up and waiting before the moment came: a process that boots after it takes the lock when it gets there, the two
	 * one after the other, and "lost, won" is then what a lock that is not atomic answers too (ALL-T-7, D-2969). A
	 * try in which either was late proves nothing, so it is made again with a later moment, the lock put back first.
	 *
	 * @param string           $case For the message.
	 * @param callable(): void $seed Puts the lock as the case starts from.
	 */
	private function raceForTheLock( string $case, callable $seed ): void {
		foreach ( array( 4, 8, 16 ) as $wait ) {
			$seed();
			$at    = time() + $wait;
			$code  = 'use CreativeBranding\SkateboardBuilder\Plugin; use CreativeBranding\SkateboardBuilder\Port\MigrationStore;';
			$code .= '$store = Plugin::container()->get( MigrationStore::class ); $early = microtime( true ) < ' . $at . ';';
			$code .= 'while ( microtime( true ) < ' . $at . ' ) { usleep( 2000 ); }';
			$code .= 'echo ( $early ? "waited " : "late " ) . ( $store->acquireLock( ' . $at . ', 300 ) ? "won" : "lost" );';
			$file  = tempnam( sys_get_temp_dir(), 'cbuild-race-' );
			file_put_contents( $file, "<?php\n" . $code ); // phpcs:ignore
			try {
				$a = self::startWp( array( 'eval-file', $file, '--skip-themes' ) );
				$b = self::startWp( array( 'eval-file', $file, '--skip-themes' ) );
				$x = self::finishWp( $a );
				$y = self::finishWp( $b );
			} finally {
				unlink( $file ); // phpcs:ignore
			}
			self::assertSame( 0, $x['code'], $x['err'] );
			self::assertSame( 0, $y['code'], $y['err'] );
			$outcomes = array( $x['out'], $y['out'] );
			sort( $outcomes );
			$value = self::wpEval( 'global $wpdb; echo (string) $wpdb->get_var( "SELECT option_value FROM {$wpdb->options} WHERE option_name = \'' . Options::MIGRATION_LOCK . '\'" );' );
			self::wp( 'option', 'delete', Options::MIGRATION_LOCK );
			if ( array() !== preg_grep( '/^late /', $outcomes ) ) {
				continue;
			}
			self::assertSame( array( 'waited lost', 'waited won' ), $outcomes, $case . ' lock: ' . implode( ', ', $outcomes ) );
			self::assertStringStartsWith( $at . ':', $value['out'], 'the winner\'s timestamp is in the row' );
			return;
		}
		self::fail( $case . ' lock: in three tries, up to sixteen seconds ahead, a process was not waiting when the moment came, so nothing raced.' );
	}

	public function test_the_fresh_version_is_read_past_the_object_cache(): void {
		global $wpdb;
		update_option( Options::DB_VERSION, '1', true );
		self::assertSame( '1', $this->store->schemaVersion() );
		$wpdb->update( $wpdb->options, array( 'option_value' => '0' ), array( 'option_name' => Options::DB_VERSION ) );
		self::assertSame( '1', $this->store->schemaVersion(), 'the cached answer' );
		self::assertSame( '0', $this->store->freshSchemaVersion(), 'the table' );
		delete_option( Options::DB_VERSION );
		self::assertSame( '0', $this->store->freshSchemaVersion(), 'none is 0' );
		self::assertSame( '0', $this->store->schemaVersion() );
	}

	public function test_a_run_stopped_halfway_resumes_through_the_queue_and_matches_an_uninterrupted_run(): void {
		delete_option( Options::DB_VERSION );
		$whole = new BatchMigration( 10, 3 );
		self::assertSame( RunResult::Finished, $this->runner( $whole )->run() );
		self::assertSame( array(), self::pendingJobs( Options::JOB_MIGRATE ), 'nothing queued when the budget holds' );

		delete_option( Options::DB_VERSION );
		delete_option( Options::MIGRATIONS );
		$stopped = new BatchMigration( 10, 3 );
		$runner  = $this->runner( $stopped );
		self::assertSame( RunResult::Continued, $runner->run( 0 ) );
		self::assertCount( 1, self::pendingJobs( Options::JOB_MIGRATE ), 'one job queued' );
		self::assertSame( 3, get_option( Options::MIGRATIONS )['batch_1']['cursor']['position'], 'the cursor is in the row' );
		self::assertNull( $this->store->lockValue(), 'the lock is released between batches' );
		self::assertFalse( get_option( Options::DB_VERSION ), 'not current yet' );

		// The job, as Action Scheduler would run it, until done.
		self::assertSame( RunResult::Continued, $runner->run( 0 ) );
		self::assertCount( 1, self::pendingJobs( Options::JOB_MIGRATE ), 'still one: the unique flag drops the second' );
		self::assertSame( RunResult::Continued, $runner->run( 0 ) );
		self::assertSame( RunResult::Finished, $runner->run( 0 ) );
		self::assertSame( $whole->rows, $stopped->rows, 'the same rows, no duplicate' );
		self::assertSame( MigrationRegistry::VERSION, get_option( Options::DB_VERSION ) );
		self::assertSame( 'done', get_option( Options::MIGRATIONS )['batch_1']['status'] );
		self::assertSame( RunResult::NotNeeded, $runner->run() );
	}

	/**
	 * Write the states' row as another process would: straight to the table, past this request's options cache.
	 *
	 * @param array<string, array<string, mixed>> $states States by migration.
	 */
	private function writeStatesRow( array $states ): void {
		global $wpdb;
		$wpdb->replace( $wpdb->options, array( 'option_name' => Options::MIGRATIONS, 'option_value' => serialize( $states ), 'autoload' => 'off' ) ); // phpcs:ignore
	}

	/**
	 * The states' row as the table holds it.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private function statesRow(): array {
		global $wpdb;
		$row = $wpdb->get_var( $wpdb->prepare( 'SELECT option_value FROM %i WHERE option_name = %s', $wpdb->options, Options::MIGRATIONS ) ); // phpcs:ignore
		return is_string( $row ) ? (array) unserialize( $row ) : array(); // phpcs:ignore
	}

	public function test_a_state_written_to_the_table_after_the_request_read_it_is_the_one_the_run_resumes_from(): void {
		delete_option( Options::DB_VERSION );
		delete_option( Options::MIGRATIONS );
		$m      = new BatchMigration( 10, 3 );
		$runner = $this->runner( $m );
		self::assertTrue( $runner->due(), 'init: this request reads the states, and finds none' );

		// Another process ran three batches, saved its cursor and released the lock.
		$this->writeStatesRow( array( 'batch_1' => ( new MigrationState( 'batch_1', MigrationStatus::Pending, Cursor::start() ) )->started( 1 )->advanced( Cursor::at( 9 ) )->toArray() ) );

		self::assertSame( RunResult::Finished, $runner->run() );
		self::assertSame( array( 10 ), $m->rows, 'resumed from the cursor in the table: no row written twice' );
		self::assertSame( 1, $this->statesRow()['batch_1']['attempts'], 'a continued run, not a new attempt' );
	}

	public function test_a_wait_written_to_the_table_after_the_request_read_it_is_kept(): void {
		delete_option( Options::DB_VERSION );
		delete_option( Options::MIGRATIONS );
		$m      = new BatchMigration( 10, 3 );
		$runner = $this->runner( $m );
		self::assertTrue( $runner->due(), 'init: this request reads the states, and finds none' );

		// Another process failed and recorded a wait of five minutes.
		$failed = ( new MigrationState( 'batch_1', MigrationStatus::Pending, Cursor::start() ) )->started( 1 )->failed( 'no', time() + 300 )->toArray(); // phpcs:ignore -- the test's own clock
		$this->writeStatesRow( array( 'batch_1' => $failed ) );

		self::assertSame( RunResult::Waiting, $runner->run() );
		self::assertSame( 0, $m->batches );
		self::assertSame( $failed, $this->statesRow()['batch_1'], 'the failure and its wait are not erased' );
		self::assertNull( $this->store->lockValue(), 'the lock taken to look is released' );
	}

	public function test_a_run_that_loses_its_lock_during_a_batch_writes_no_state(): void {
		delete_option( Options::DB_VERSION );
		delete_option( Options::MIGRATIONS );
		$theirs = array( 'slow_1' => ( new MigrationState( 'slow_1', MigrationStatus::Pending, Cursor::start() ) )->started( 1 )->advanced( Cursor::at( 9 ) )->toArray() );
		$write  = function () use ( $theirs ): void {
			global $wpdb;
			// The batch outlived the lock: another process took it over and has already run further.
			$wpdb->update( $wpdb->options, array( 'option_value' => '1900000000:' . str_repeat( 'f', 16 ) ), array( 'option_name' => Options::MIGRATION_LOCK ) );
			$this->writeStatesRow( $theirs );
		};
		$slow   = new class( $write ) implements Migration {
			public function __construct( private \Closure $write ) {}
			public function key(): string {
				return 'slow_1';
			}
			public function run( Cursor $cursor ): Cursor {
				unset( $cursor );
				( $this->write )();
				return Cursor::at( 3 );
			}
		};

		self::assertSame( RunResult::Locked, $this->runner( $slow )->run() );
		self::assertSame( 9, $this->statesRow()['slow_1']['cursor']['position'], 'the new holder\'s cursor stands' );
		self::assertStringStartsWith( '1900000000:', (string) $this->store->lockValue(), 'and so does its lock' );
		$this->store->clearLock();
	}

	public function test_a_job_out_of_budget_queues_its_own_continuation_from_inside_action_schedulers_runner(): void {
		delete_option( Options::DB_VERSION );
		delete_option( Options::MIGRATIONS );
		$m      = new BatchMigration( 10, 3 );
		$runner = $this->runner( $m );
		// The job as the plugin hooks it, over a migration of four batches and with no budget: one batch a run.
		remove_all_actions( Options::JOB_MIGRATE );
		add_action(
			Options::JOB_MIGRATE,
			static function () use ( $runner ): void {
				$runner->run( 0, true );
			}
		);
		$runner->queue();
		$first = self::pendingJobs( Options::JOB_MIGRATE );
		self::assertCount( 1, $first );

		// Action Scheduler marks the action as running, then runs it: its unique check now matches the job itself.
		\ActionScheduler_QueueRunner::instance()->process_action( $first[0], 'test' );

		self::assertSame( 1, $m->batches, 'the job ran one batch' );
		$next = self::pendingJobs( Options::JOB_MIGRATE );
		self::assertCount( 1, $next, 'and queued the rest itself, without waiting for a request to notice' );
		self::assertNotSame( $first[0], $next[0] );

		// Until it is done: each run queues the next, and the last queues nothing.
		for ( $i = 0; $i < 3; $i++ ) {
			$pending = self::pendingJobs( Options::JOB_MIGRATE );
			self::assertCount( 1, $pending );
			\ActionScheduler_QueueRunner::instance()->process_action( $pending[0], 'test' );
		}
		self::assertSame( array( 1, 2, 3, 4, 5, 6, 7, 8, 9, 10 ), $m->rows );
		self::assertSame( MigrationRegistry::VERSION, get_option( Options::DB_VERSION ) );
		self::assertSame( array(), self::pendingJobs( Options::JOB_MIGRATE ) );
	}

	// The 1.6.0 audit's S13-2: an exception's message may quote what it was given. The log names the exception's
	// class and code, and the suite's collecting handler checks every line after each test (tear_down()).
	public function test_a_failure_whose_message_quotes_an_address_logs_its_class_and_code_and_not_the_message(): void {
		delete_option( Options::DB_VERSION );
		\CreativeBranding\SkateboardBuilder\Tests\Support\LogCollector::$lines = array();
		self::assertSame( RunResult::Failed, $this->runner( new ThrowingMigration( 'no row for shopper+1@example.com from 203.0.113.7' ) )->run() );
		$lines = \CreativeBranding\SkateboardBuilder\Tests\Support\LogCollector::$lines;
		self::assertCount( 1, $lines, 'the failure is logged' );
		self::assertStringContainsString( 'RuntimeException', $lines[0] );
		self::assertStringContainsString( 'code 28', $lines[0] );
	}

	public function test_a_failure_is_logged_under_the_plugin_source_and_leaves_the_version_behind(): void {
		delete_option( Options::DB_VERSION );
		$entries = array();
		$logger  = new class( $entries ) implements \WC_Logger_Interface {
			/**
			 * @param array<int, array<string, mixed>> $entries By reference.
			 */
			public function __construct( public array &$entries ) {}
			public function add( $handle, $message, $level = \WC_Log_Levels::NOTICE ) {}
			public function log( $level, $message, $context = array() ) {
				$this->entries[] = array( 'level' => $level, 'message' => $message, 'context' => $context );
			}
			public function emergency( $message, $context = array() ) {}
			public function alert( $message, $context = array() ) {}
			public function critical( $message, $context = array() ) {}
			public function error( $message, $context = array() ) {}
			public function warning( $message, $context = array() ) {}
			public function notice( $message, $context = array() ) {}
			public function info( $message, $context = array() ) {}
			public function debug( $message, $context = array() ) {}
		};
		add_filter( 'woocommerce_logging_class', static fn() => $logger );

		self::assertSame( RunResult::Failed, $this->runner( new ThrowingMigration() )->run() );

		self::assertCount( 1, $logger->entries );
		self::assertSame( 'error', $logger->entries[0]['level'] );
		self::assertSame( Options::LOG_SOURCE, $logger->entries[0]['context']['source'], 'wc_get_logger() source' );
		self::assertSame( 'throwing_1', $logger->entries[0]['context']['migration'] );
		self::assertStringContainsString( 'RuntimeException, code 28', $logger->entries[0]['message'], 'the class and code, not the message (S13-2)' );
		self::assertFalse( get_option( Options::DB_VERSION ), 'left behind' );
		self::assertSame( 'failed', get_option( Options::MIGRATIONS )['throwing_1']['status'] );
		self::assertNull( $this->store->lockValue(), 'released' );
	}

	public function test_the_real_log_takes_the_entry(): void {
		// WooCommerce's own logger, through its handlers: the suite's LogCollector is one of them (D-1111, COH-11).
		\CreativeBranding\SkateboardBuilder\Tests\Support\LogCollector::$entries = array();
		$this->service( Logger::class )->log( Logger::INFO, 'Creative Skateboard Builder test entry', array( 'migration' => 'noop_1' ) );
		$entries = \CreativeBranding\SkateboardBuilder\Tests\Support\LogCollector::$entries;
		self::assertCount( 1, $entries, 'one line, under the plugin\'s source' );
		self::assertSame( 'info', $entries[0]['level'] );
		self::assertSame( 'Creative Skateboard Builder test entry', $entries[0]['message'] );
		self::assertSame( Options::LOG_SOURCE, $entries[0]['context']['source'] ?? null );
		self::assertSame( 'noop_1', $entries[0]['context']['migration'] ?? null );
	}

	public function test_the_queue_is_action_scheduler_with_the_plugin_group_and_the_unique_flag(): void {
		$queue = $this->service( Queue::class );
		self::assertFalse( $queue->isPending( Options::JOB_MIGRATE ) );
		$queue->enqueueUnique( Options::JOB_MIGRATE );
		$queue->enqueueUnique( Options::JOB_MIGRATE );
		self::assertTrue( $queue->isPending( Options::JOB_MIGRATE ) );
		self::assertCount( 1, self::pendingJobs( Options::JOB_MIGRATE ), 'queued once' );
		$action = \ActionScheduler::store()->fetch_action( (string) self::pendingJobs( Options::JOB_MIGRATE )[0] );
		self::assertSame( Options::QUEUE_GROUP, $action->get_group() );
		$queue->cancelAll( Options::JOB_MIGRATE );
		self::assertFalse( $queue->isPending( Options::JOB_MIGRATE ) );
	}

	public function test_the_clock_is_utc(): void {
		$now = $this->service( Clock::class )->now();
		self::assertSame( 'UTC', $now->getTimezone()->getName() );
		self::assertEqualsWithDelta( time(), $now->getTimestamp(), 2 );
	}
}
