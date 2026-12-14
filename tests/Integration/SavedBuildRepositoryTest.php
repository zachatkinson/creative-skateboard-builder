<?php
/**
 * The saved builds' table, read and written for each row's owner alone.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedArt;
use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedBuild;
use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedPrices;
use CreativeBranding\SkateboardBuilder\Front\RememberedWidth;
use CreativeBranding\SkateboardBuilder\Port\LastSavedBuild;
use CreativeBranding\SkateboardBuilder\Port\SavedBuildStore;
use CreativeBranding\SkateboardBuilder\Repository\LastSavedBuildRepository;
use CreativeBranding\SkateboardBuilder\Repository\SavedBuildRepository;
use CreativeBranding\SkateboardBuilder\Support\Tables;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Spec, Security: "Saved builds are read and changed only by the customer who owns them, checked on every request."
 * Roadmap, milestone 8: IDOR tests, with another customer's ID and a guessed UUID (D-217).
 */
final class SavedBuildRepositoryTest extends IntegrationTestCase {

	private SavedBuildStore $store;

	public function set_up(): void {
		parent::set_up();
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i', Tables::builds() ) );
		$this->store = $this->service( SavedBuildStore::class );
	}

	private static function utc( string $when ): DateTimeImmutable {
		return new DateTimeImmutable( $when, new DateTimeZone( 'UTC' ) );
	}

	private static function build( string $uuid, int $user, string $name, string $when = '2026-11-17 10:00:00' ): SavedBuild {
		return new SavedBuild( $uuid, $user, 12, array( 'deck' => 21, 'trucks' => 22 ), true, $name, self::utc( $when ), self::utc( $when ) );
	}

	public function test_the_container_gives_the_repository(): void {
		self::assertInstanceOf( SavedBuildRepository::class, $this->store );
	}

	public function test_a_build_is_kept_and_read_back_as_it_was_written(): void {
		self::assertTrue( $this->store->put( self::build( 'a0000000-0000-4000-8000-000000000001', 7, 'Mine & yours "quoted"' ) ) );
		self::assertEquals( self::build( 'a0000000-0000-4000-8000-000000000001', 7, 'Mine & yours "quoted"' ), $this->store->find( 7, 'a0000000-0000-4000-8000-000000000001' ) );
		self::assertSame( 1, $this->store->count( 7 ) );
	}

	// Spec (configurator): A saved build that has changed (D-254), "in the saved build's picks document (no new column)".
	public function test_a_builds_prices_are_kept_beside_its_picks_and_a_build_saved_before_has_none(): void {
		$uuid   = 'a0000000-0000-4000-8000-000000000009';
		$prices = new SavedPrices( 'CAD', array( 'deck' => 6000, 'trucks' => 5000 ), 11000 );
		$build  = new SavedBuild( $uuid, 7, 12, array( 'deck' => 21, 'trucks' => 22 ), true, '', self::utc( '2026-11-17 10:00:00' ), self::utc( '2026-11-17 10:00:00' ), $prices );
		self::assertTrue( $this->store->put( $build ) );
		self::assertEquals( $build, $this->store->find( 7, $uuid ) );
		global $wpdb;
		$stored = json_decode( (string) $wpdb->get_var( $wpdb->prepare( 'SELECT picks FROM %i WHERE uuid = %s', Tables::builds(), $uuid ) ), true );
		self::assertSame( array( 'deck' => 21, 'trucks' => 22, '_prices' => array( 'currency' => 'CAD', 'lines' => array( 'deck' => 6000, 'trucks' => 5000 ), 'total' => 11000 ) ), $stored, 'one document, which 0.9.0 reads as its picks alone' );

		$wpdb->query( $wpdb->prepare( 'UPDATE %i SET picks = %s WHERE uuid = %s', Tables::builds(), '{"deck":21,"_prices":{"currency":"CAD","lines":{"deck":"60"},"total":6000}}', $uuid ) );
		self::assertNull( $this->store->find( 7, $uuid )?->prices, 'prices that do not read are none' );
		self::assertNull( $this->store->find( 7, 'a0000000-0000-4000-8000-000000000001' ), 'and a build saved before 1.0.0 has none' );
	}

	// Zach's answer to the spec review's S6 (D-2150): a saved build keeps the graphic placed on its deck, in the picks
	// document beside the prices, under a key that is no slot key, so 1.8.0 reads the picks alone and no column is added.
	public function test_a_builds_graphic_is_kept_beside_its_picks_and_one_that_does_not_read_is_none(): void {
		$uuid  = 'a0000000-0000-4000-8000-000000000010';
		$art   = new SavedArt( '0123456789abcdef0123456789abcdef', '0,-1200,150000,90' );
		$build = new SavedBuild( $uuid, 7, 12, array( 'deck' => 21 ), true, '', self::utc( '2026-12-07 10:00:00' ), self::utc( '2026-12-07 10:00:00' ), null, $art );
		self::assertTrue( $this->store->put( $build ) );
		self::assertEquals( $build, $this->store->find( 7, $uuid ) );
		global $wpdb;
		$stored = json_decode( (string) $wpdb->get_var( $wpdb->prepare( 'SELECT picks FROM %i WHERE uuid = %s', Tables::builds(), $uuid ) ), true );
		self::assertSame( array( 'deck' => 21, '_art' => $art->toArray() ), $stored );

		$wpdb->query( $wpdb->prepare( 'UPDATE %i SET picks = %s WHERE uuid = %s', Tables::builds(), '{"deck":21,"_art":{"token":"../x","at":"0,0,1,0"}}', $uuid ) );
		$read = $this->store->find( 7, $uuid );
		self::assertNull( $read?->art, 'a graphic that does not read is none' );
		self::assertSame( array( 'deck' => 21 ), $read?->picks, 'and the picks read as they were' );
	}

	public function test_another_customer_reads_changes_and_deletes_none_of_a_customers_builds(): void {
		$hers = self::build( 'a0000000-0000-4000-8000-000000000002', 7, 'Hers' );
		$this->store->put( $hers );

		self::assertNull( $this->store->find( 8, $hers->uuid ), 'another customer\'s ID' );
		self::assertNull( $this->store->find( 7, 'a0000000-0000-4000-8000-00000000ffff' ), 'a guessed UUID' );
		self::assertSame( array(), $this->store->of( 8 ) );
		self::assertFalse( $this->store->delete( 8, $hers->uuid ) );
		// Written by another customer under her UUID: neither an update of hers nor a row of his.
		self::assertFalse( $this->store->put( self::build( $hers->uuid, 8, 'Taken' ) ), 'nothing written is said' );
		self::assertEquals( $hers, $this->store->find( 7, $hers->uuid ) );
		self::assertSame( 0, $this->store->count( 8 ) );
		self::assertSame( 0, $this->store->forget( 8 ) );
		self::assertSame( 1, $this->store->count( 7 ) );
	}

	public function test_a_customers_builds_come_the_last_saved_first_and_go_together(): void {
		$this->store->put( self::build( 'a0000000-0000-4000-8000-000000000003', 7, 'Old', '2026-11-01 08:00:00' ) );
		$this->store->put( self::build( 'a0000000-0000-4000-8000-000000000004', 7, 'New', '2026-11-16 08:00:00' ) );
		$this->store->put( self::build( 'a0000000-0000-4000-8000-000000000005', 8, 'His' ) );
		self::assertSame( array( 'New', 'Old' ), array_map( static fn( SavedBuild $build ): string => $build->name, $this->store->of( 7 ) ) );

		$renamed = self::build( 'a0000000-0000-4000-8000-000000000003', 7, 'Renamed', '2026-11-01 08:00:00' )->with( 12, array( 'deck' => 23 ), false, 'Renamed', self::utc( '2026-11-17 09:00:00' ) );
		$this->store->put( $renamed );
		self::assertEquals( $renamed, $this->store->find( 7, $renamed->uuid ) );
		self::assertSame( array( 'Renamed', 'New' ), array_map( static fn( SavedBuild $build ): string => $build->name, $this->store->of( 7 ) ) );
		self::assertTrue( $this->store->put( $renamed ), 'written again unchanged: it holds it' );
		self::assertSame( 2, $this->store->count( 7 ), 'written again unchanged: no second row' );

		self::assertTrue( $this->store->delete( 7, $renamed->uuid ) );
		self::assertSame( 1, $this->store->forget( 7 ) );
		self::assertSame( 0, $this->store->count( 7 ) );
		self::assertSame( 1, $this->store->count( 8 ) );
	}

	// The M9 audit's minor 10: a customer's builds are read to the most kept, and a new one past it is refused by the
	// insert itself, so two saves at once can't both pass the count. One already kept is still written again.
	public function test_a_customer_keeps_the_most_and_no_more_whatever_the_count_said(): void {
		for ( $n = 1; $n <= SavedBuildStore::MOST; $n++ ) {
			self::assertTrue( $this->store->put( self::build( sprintf( '00000000-0000-4000-8000-%012d', $n ), 7, 'Build ' . $n ) ) );
		}
		self::assertFalse( $this->store->put( self::build( '00000000-0000-4000-8000-999999999999', 7, 'One more' ) ) );
		self::assertSame( SavedBuildStore::MOST, $this->store->count( 7 ) );
		self::assertCount( SavedBuildStore::MOST, $this->store->of( 7 ) );
		self::assertTrue( $this->store->put( self::build( sprintf( '00000000-0000-4000-8000-%012d', 1 ), 7, 'Renamed' ) ), 'one already kept' );
		self::assertTrue( $this->store->put( self::build( '00000000-0000-4000-8000-999999999999', 8, 'Another customer' ) ) );

		global $wpdb;
		$this->store->of( 7 );
		self::assertStringContainsString( 'LIMIT ' . SavedBuildStore::MOST, (string) $wpdb->last_query );
	}

	public function test_a_write_the_database_refuses_is_said(): void {
		global $wpdb;
		$build = self::build( 'a0000000-0000-4000-8000-000000000009', 7, 'Lost' );
		$fail  = static fn( string $query ): string => str_contains( $query, Tables::builds() ) && 1 === preg_match( '/^\s*(UPDATE|INSERT)/', $query ) ? 'SELECT * FROM cbuild_no_such_table' : $query;
		add_filter( 'query', $fail );
		$shown = $wpdb->show_errors( false );
		try {
			self::assertFalse( $this->store->put( $build ) );
		} finally {
			$wpdb->show_errors( $shown );
			remove_filter( 'query', $fail );
		}
		self::assertNull( $this->store->find( 7, $build->uuid ) );
	}

	// The release audit's ALL-D-4 (D-3026): the deck step's question read a customer's whole list, up to a hundred builds
	// with their picks, for the first of them. `Port\LastSavedBuild` reads that one.
	public function test_the_last_build_is_the_one_saved_last_and_the_customers_own(): void {
		$last = $this->service( LastSavedBuild::class );
		self::assertInstanceOf( LastSavedBuildRepository::class, $last );
		self::assertNull( $last->last( 7 ), 'none saved' );
		$this->store->put( self::build( 'a0000000-0000-4000-8000-000000000001', 7, 'First', '2026-11-17 10:00:00' ) );
		$this->store->put( self::build( 'a0000000-0000-4000-8000-000000000002', 7, 'Build', '2026-11-19 10:00:00' ) );
		$this->store->put( self::build( 'a0000000-0000-4000-8000-000000000003', 7, 'Build', '2026-11-18 10:00:00' ) );
		$this->store->put( self::build( 'a0000000-0000-4000-8000-000000000004', 8, 'Build', '2026-11-20 10:00:00' ) );
		self::assertSame( 'a0000000-0000-4000-8000-000000000002', $last->last( 7 )?->uuid );
		self::assertEquals( $this->store->of( 7 )[0], $last->last( 7 ), 'the first of the list, as before' );
		self::assertSame( 'a0000000-0000-4000-8000-000000000004', $last->last( 8 )?->uuid );
		self::assertNull( $last->last( 9 ) );
	}

	public function test_the_deck_steps_question_reads_one_build_and_not_the_customers_list(): void {
		$user = self::factory()->user->create();
		wp_set_current_user( $user );
		$this->store->put( self::build( 'a0000000-0000-4000-8000-000000000001', $user, 'Build', '2026-11-17 10:00:00' ) );
		$this->store->put( self::build( 'a0000000-0000-4000-8000-000000000002', $user, 'Build', '2026-11-19 10:00:00' ) );
		$asked = array();
		$note  = static function ( string $sql ) use ( &$asked ): string {
			if ( str_contains( $sql, Tables::builds() ) ) {
				$asked[] = $sql;
			}
			return $sql;
		};
		add_filter( 'query', $note );
		$this->service( RememberedWidth::class )->of( 12 );
		remove_filter( 'query', $note );
		self::assertNotSame( array(), $asked, 'the saved builds were asked' );
		// Each read bounded to one build: the newest by LIMIT 1, then that build by its UUID. A read of 50, or of
		// every build, failed none of the check this replaced (the 1.11.0 audit's ALL-L3-2).
		self::assertMatchesRegularExpression( '/ORDER BY .* LIMIT 1$/', trim( $asked[0] ), 'the newest alone' );
		foreach ( $asked as $sql ) {
			self::assertMatchesRegularExpression( '/(LIMIT 1|AND uuid = \'[^\']+\')$/', trim( $sql ), 'one build at a time' );
		}
	}
}
