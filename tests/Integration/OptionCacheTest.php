<?php
/**
 * What another process writes to an option, read past the cache.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Adapter\OptionReindexStore;
use CreativeBranding\SkateboardBuilder\Repository\MigrationRepository;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;

/**
 * The 1.6.0 audit's S2-7 (D-1130): the reindex's state and the migrations' lock are written by other requests, a
 * queue's job among them. A read that must see them drops the option's cached copy, through one helper, and reads
 * the table. Run under `composer test:integration:object-cache` too, where the cache outlives the request.
 */
final class OptionCacheTest extends IntegrationTestCase {

	protected function tearDown(): void {
		delete_option( Options::REINDEX );
		parent::tearDown();
	}

	public function test_a_state_another_process_wrote_is_read_from_the_table_not_the_cache(): void {
		global $wpdb;
		update_option( Options::REINDEX, array( 'status' => 'idle' ), false );
		self::assertSame( array( 'status' => 'idle' ), get_option( Options::REINDEX ), 'cached' );
		// Another process, around the options API.
		$wpdb->update( $wpdb->options, array( 'option_value' => maybe_serialize( array( 'status' => 'running' ) ) ), array( 'option_name' => Options::REINDEX ) );
		self::assertSame( array( 'status' => 'idle' ), get_option( Options::REINDEX ), 'the cache still has the old copy' );
		self::assertSame( array( 'status' => 'running' ), $this->service( OptionReindexStore::class )->load(), 'the store reads the table' );
	}

	public function test_a_state_another_process_added_is_read_though_the_cache_noted_it_missing(): void {
		global $wpdb;
		delete_option( Options::REINDEX );
		self::assertFalse( get_option( Options::REINDEX ), 'noted missing' );
		$wpdb->insert(
			$wpdb->options,
			array(
				'option_name'  => Options::REINDEX,
				'option_value' => maybe_serialize( array( 'status' => 'queued' ) ),
				'autoload'     => 'off',
			)
		);
		self::assertSame( array( 'status' => 'queued' ), $this->service( OptionReindexStore::class )->load() );
	}

	public function test_the_migrations_lock_another_process_took_is_read_from_the_table(): void {
		global $wpdb;
		$store = $this->service( MigrationRepository::class );
		$store->clearLock();
		self::assertNull( $store->lockValue() );
		self::assertTrue( $store->acquireLock( 1_900_000_000, 60 ) );
		$wpdb->update( $wpdb->options, array( 'option_value' => '1900000001:theirs' ), array( 'option_name' => Options::MIGRATION_LOCK ) );
		self::assertSame( '1900000001:theirs', $store->lockValue() );
		self::assertFalse( $store->acquireLock( 1_900_000_010, 60 ), 'theirs is held' );
		$store->clearLock();
		self::assertNull( $store->lockValue() );
	}
}
