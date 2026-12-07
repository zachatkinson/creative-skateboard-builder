<?php
/**
 * The upkeep the plugin owes a site: the daily purge, and an import's expiry left unscheduled.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Install;

use CreativeBranding\SkateboardBuilder\Install\Migrations\Cursor;
use CreativeBranding\SkateboardBuilder\Install\Migrations\UpkeepMigration;
use CreativeBranding\SkateboardBuilder\Install\UpkeepOwed;
use CreativeBranding\SkateboardBuilder\Port\ImportExpiry;
use CreativeBranding\SkateboardBuilder\Port\PartsUpkeep;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeQueue;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryImportStore;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2018): ActivationTest proves these in wp-env; with --with-uncovered no mutant of theirs went unread.
 */
final class UpkeepOwedTest extends TestCase {

	private const int NOW = 1_800_000_000;

	public function test_the_daily_purge_is_owed_from_a_day_on_and_no_expiry_without_an_import(): void {
		$queue = new FakeQueue();
		$owed  = new UpkeepMigration( new UpkeepOwed( new InMemoryImportStore(), $queue, new FakeClock( self::NOW ) ) );
		self::assertSame( 'upkeep_1', $owed->key() );
		self::assertTrue( $owed->run( Cursor::start() )->done );
		self::assertSame( array( PartsUpkeep::PURGE => array( self::NOW + 86400, 86400 ) ), $queue->recurring );
		self::assertSame( array(), $queue->scheduled, 'no import, no expiry' );
	}

	public function test_an_import_left_has_its_expiry_an_hour_and_a_second_after_it_was_read_and_never_before_now(): void {
		$store        = new InMemoryImportStore();
		$store->state = array( 'at' => self::NOW - 600 );
		$queue        = new FakeQueue();
		( new UpkeepOwed( $store, $queue, new FakeClock( self::NOW ) ) )->ensure();
		self::assertSame( array( ImportExpiry::JOB => self::NOW - 600 + 3601 ), $queue->scheduled );

		$store->state = array( 'at' => self::NOW - 7200 );
		$late         = new FakeQueue();
		( new UpkeepOwed( $store, $late, new FakeClock( self::NOW ) ) )->ensure();
		self::assertSame( array( ImportExpiry::JOB => self::NOW ), $late->scheduled, 'past its hour: now' );
	}

	public function test_an_import_whose_time_is_no_number_is_read_as_at_the_epoch(): void {
		$store        = new InMemoryImportStore();
		$store->state = array( 'at' => '12' );
		$queue        = new FakeQueue();
		( new UpkeepOwed( $store, $queue, new FakeClock( 0 ) ) )->ensure();
		self::assertSame( array( ImportExpiry::JOB => 3601 ), $queue->scheduled );
	}

	public function test_an_expiry_already_waiting_is_left_as_it_is(): void {
		$store        = new InMemoryImportStore();
		$store->state = array( 'at' => self::NOW );
		$queue        = new FakeQueue();
		$queue->schedule( self::NOW + 5, ImportExpiry::JOB );
		$queue->pending[ ImportExpiry::JOB ] = true;
		( new UpkeepOwed( $store, $queue, new FakeClock( self::NOW ) ) )->ensure();
		self::assertSame( self::NOW + 5, $queue->scheduled[ ImportExpiry::JOB ] ?? null );
	}
}
