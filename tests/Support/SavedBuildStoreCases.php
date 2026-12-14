<?php
/**
 * What any store of saved builds must do.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedBuild;
use CreativeBranding\SkateboardBuilder\Port\SavedBuildStore;
use DateTimeImmutable;
use DateTimeZone;

/**
 * The port's cases, run on the table's repository (integration) and on the in-memory store the unit tests of every
 * service use, so the two cannot drift apart (the 1.11.0 release audit's ALL-K-4): the order, ties included, the most
 * a customer keeps, and another customer's UUID.
 */
trait SavedBuildStoreCases {

	/**
	 * The store under test, empty.
	 */
	abstract protected function savedBuilds(): SavedBuildStore;

	/**
	 * A customer's build of the kit, saved at a moment.
	 *
	 * @param string $uuid Its UUID.
	 * @param int    $user The customer.
	 * @param string $name Its name.
	 * @param string $when When it was saved, in UTC.
	 */
	private static function saved( string $uuid, int $user, string $name, string $when = '2026-11-17 10:00:00' ): SavedBuild {
		$at = new DateTimeImmutable( $when, new DateTimeZone( 'UTC' ) );
		return new SavedBuild( $uuid, $user, 12, array( 'deck' => 21, 'trucks' => 22 ), true, $name, $at, $at );
	}

	/**
	 * The names of a customer's builds, in the store's order.
	 *
	 * @param SavedBuildStore $store The store.
	 * @param int             $user  The customer.
	 * @return list<string>
	 */
	private static function names( SavedBuildStore $store, int $user ): array {
		return array_map( static fn( SavedBuild $build ): string => $build->name, $store->of( $user ) );
	}

	public function test_another_customer_reads_changes_and_deletes_none_of_a_customers_builds(): void {
		$store = $this->savedBuilds();
		$hers  = self::saved( 'a0000000-0000-4000-8000-000000000002', 7, 'Hers' );
		$store->put( $hers );

		self::assertNull( $store->find( 8, $hers->uuid ), 'another customer\'s ID' );
		self::assertNull( $store->find( 7, 'a0000000-0000-4000-8000-00000000ffff' ), 'a guessed UUID' );
		self::assertSame( array(), $store->of( 8 ) );
		self::assertFalse( $store->delete( 8, $hers->uuid ) );
		// Written by another customer under her UUID: neither an update of hers nor a row of his.
		self::assertFalse( $store->put( self::saved( $hers->uuid, 8, 'Taken' ) ), 'nothing written is said' );
		self::assertEquals( $hers, $store->find( 7, $hers->uuid ) );
		self::assertSame( 0, $store->count( 8 ) );
		self::assertSame( 0, $store->forget( 8 ) );
		self::assertSame( 1, $store->count( 7 ) );
	}

	public function test_a_customers_builds_come_the_last_saved_first_and_go_together(): void {
		$store = $this->savedBuilds();
		$store->put( self::saved( 'a0000000-0000-4000-8000-000000000003', 7, 'Old', '2026-11-01 08:00:00' ) );
		$store->put( self::saved( 'a0000000-0000-4000-8000-000000000004', 7, 'New', '2026-11-16 08:00:00' ) );
		$store->put( self::saved( 'a0000000-0000-4000-8000-000000000005', 8, 'His' ) );
		self::assertSame( array( 'New', 'Old' ), self::names( $store, 7 ) );

		$renamed = self::saved( 'a0000000-0000-4000-8000-000000000003', 7, 'Renamed', '2026-11-01 08:00:00' )->with( 12, array( 'deck' => 23 ), false, 'Renamed', new DateTimeImmutable( '2026-11-17 09:00:00', new DateTimeZone( 'UTC' ) ) );
		$store->put( $renamed );
		self::assertEquals( $renamed, $store->find( 7, $renamed->uuid ) );
		self::assertSame( array( 'Renamed', 'New' ), self::names( $store, 7 ) );
		self::assertTrue( $store->put( $renamed ), 'written again unchanged: it holds it' );
		self::assertSame( 2, $store->count( 7 ), 'written again unchanged: no second row' );

		self::assertTrue( $store->delete( 7, $renamed->uuid ) );
		self::assertSame( 1, $store->forget( 7 ) );
		self::assertSame( 0, $store->count( 7 ) );
		self::assertSame( 1, $store->count( 8 ) );
	}

	public function test_builds_saved_at_one_moment_come_the_last_written_first(): void {
		$store = $this->savedBuilds();
		foreach ( array( 'First', 'Second', 'Third' ) as $n => $name ) {
			$store->put( self::saved( sprintf( 'b0000000-0000-4000-8000-%012d', $n ), 7, $name ) );
		}
		self::assertSame( array( 'Third', 'Second', 'First' ), self::names( $store, 7 ) );
		$store->put( self::saved( 'b0000000-0000-4000-8000-000000000000', 7, 'First again' ) );
		self::assertSame( array( 'Third', 'Second', 'First again' ), self::names( $store, 7 ), 'written again, a row keeps its place' );
	}

	// The M9 audit's minor 10: a customer's builds are read to the most kept, and a new one past it is refused. One
	// already kept is still written again.
	public function test_a_customer_keeps_the_most_and_no_more_whatever_the_count_said(): void {
		$store = $this->savedBuilds();
		for ( $n = 1; $n <= SavedBuildStore::MOST; $n++ ) {
			self::assertTrue( $store->put( self::saved( sprintf( '00000000-0000-4000-8000-%012d', $n ), 7, 'Build ' . $n ) ) );
		}
		self::assertFalse( $store->put( self::saved( '00000000-0000-4000-8000-999999999999', 7, 'One more' ) ) );
		self::assertSame( SavedBuildStore::MOST, $store->count( 7 ) );
		self::assertCount( SavedBuildStore::MOST, $store->of( 7 ) );
		self::assertTrue( $store->put( self::saved( sprintf( '00000000-0000-4000-8000-%012d', 1 ), 7, 'Renamed' ) ), 'one already kept' );
		self::assertTrue( $store->put( self::saved( '00000000-0000-4000-8000-999999999999', 8, 'Another customer' ) ) );
	}
}
