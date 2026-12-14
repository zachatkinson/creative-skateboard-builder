<?php
/**
 * The hold on an order's graphic line while staff decide it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Repository\ReviewLockRepository;
use CreativeBranding\SkateboardBuilder\Support\ReviewLockKey;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;

/**
 * The release audit's SEC-1 and TEST-6 (D-2830, which amends D-2691): one request holds a line at a time, in MySQL,
 * whatever another request does between this one's statements; a hold left by a request that stopped is taken over
 * after five minutes, by one request alone.
 */
final class ReviewLockTest extends IntegrationTestCase {

	private const ORDER = 41;

	private const ITEM = 7;

	private const NOW = 1765000000;

	private const KEY = ReviewLockKey::PREFIX . self::ORDER . '_' . self::ITEM;

	public function test_a_hold_another_request_adds_at_the_same_moment_is_held_by_that_request_alone(): void {
		// Another request adds the row just before this one's statement reaches MySQL: core's add_option() would
		// overwrite it (ON DUPLICATE KEY UPDATE, option.php:1144) and both would hold the line.
		$this->beforeQuery( 'INSERT', static fn() => self::insertRow( (string) ( self::NOW - 1 ) ) );
		self::assertFalse( ( new ReviewLockRepository() )->lock( self::ORDER, self::ITEM, self::NOW ) );
		self::assertSame( (string) ( self::NOW - 1 ), self::stored(), 'the other request\'s hold untouched' );
	}

	public function test_a_hold_left_301_seconds_ago_is_taken_over_and_one_left_299_seconds_ago_is_not(): void {
		self::insertRow( (string) ( self::NOW - 299 ) );
		self::assertFalse( ( new ReviewLockRepository() )->lock( self::ORDER, self::ITEM, self::NOW ), 'still held' );
		self::assertSame( (string) ( self::NOW - 299 ), self::stored() );
		self::assertTrue( ( new ReviewLockRepository() )->lock( self::ORDER, self::ITEM, self::NOW + 2 ), 'left 301 seconds ago' );
		self::assertSame( (string) ( self::NOW + 2 ), self::stored() );
		self::assertSame( (string) ( self::NOW + 2 ), get_option( self::KEY ), 'the options API reads the table\'s' );
	}

	// The boundary itself (the 1.11.0 audit's ALL-L3-6): five minutes to the second is stale, so `<` and `<=` differ here.
	public function test_a_hold_left_exactly_300_seconds_ago_is_taken_over(): void {
		self::insertRow( (string) ( self::NOW - 300 ) );
		self::assertTrue( ( new ReviewLockRepository() )->lock( self::ORDER, self::ITEM, self::NOW ), 'left five minutes ago' );
		self::assertSame( (string) self::NOW, self::stored() );
	}

	public function test_of_two_requests_that_find_a_hold_stale_one_takes_it_over(): void {
		self::insertRow( (string) ( self::NOW - 400 ) );
		// The other request takes it over just before this one's compare-and-swap reaches MySQL.
		$this->beforeQuery( 'UPDATE', static fn() => self::setRow( (string) ( self::NOW - 1 ) ) );
		self::assertFalse( ( new ReviewLockRepository() )->lock( self::ORDER, self::ITEM, self::NOW ) );
		self::assertSame( (string) ( self::NOW - 1 ), self::stored() );
	}

	public function test_a_request_lets_go_of_its_own_hold_and_not_one_taken_over_since(): void {
		$first = new ReviewLockRepository();
		self::assertTrue( $first->lock( self::ORDER, self::ITEM, self::NOW ) );
		self::assertSame( (string) self::NOW, get_option( self::KEY ) );
		$first->unlock( self::ORDER, self::ITEM );
		self::assertNull( self::stored(), 'let go' );
		self::assertFalse( get_option( self::KEY ), 'and the options API knows it' );

		self::assertTrue( $first->lock( self::ORDER, self::ITEM, self::NOW ) );
		$second = new ReviewLockRepository();
		self::assertTrue( $second->lock( self::ORDER, self::ITEM, self::NOW + 301 ), 'the first stopped' );
		$first->unlock( self::ORDER, self::ITEM );
		self::assertSame( (string) ( self::NOW + 301 ), self::stored(), 'the second\'s hold stays' );
		( new ReviewLockRepository() )->unlock( self::ORDER, self::ITEM );
		self::assertSame( (string) ( self::NOW + 301 ), self::stored(), 'a request that holds nothing lets nothing go' );
		$second->unlock( self::ORDER, self::ITEM );
		self::assertNull( self::stored() );
	}

	public function test_a_hold_is_not_autoloaded(): void {
		self::assertTrue( ( new ReviewLockRepository() )->lock( self::ORDER, self::ITEM, self::NOW ) );
		global $wpdb;
		self::assertSame( 'off', $wpdb->get_var( $wpdb->prepare( 'SELECT autoload FROM %i WHERE option_name = %s', $wpdb->options, self::KEY ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * Run a step once, just before the first query of the kind that names the line's hold reaches MySQL.
	 *
	 * @param string   $verb The query's first word.
	 * @param callable $step The other request's step.
	 */
	private function beforeQuery( string $verb, callable $step ): void {
		$done = false;
		add_filter(
			'query',
			static function ( string $query ) use ( $verb, $step, &$done ): string {
				if ( ! $done && str_starts_with( ltrim( $query ), $verb ) && str_contains( $query, self::KEY ) ) {
					$done = true;
					$step();
				}
				return $query;
			}
		);
	}

	/**
	 * Add the hold's row as another request would.
	 *
	 * @param string $value The time it was taken.
	 */
	private static function insertRow( string $value ): void {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'INSERT INTO %i (option_name, option_value, autoload) VALUES (%s, %s, %s)', $wpdb->options, self::KEY, $value, 'off' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * Change the hold's row as another request would.
	 *
	 * @param string $value The time it was taken over.
	 */
	private static function setRow( string $value ): void {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'UPDATE %i SET option_value = %s WHERE option_name = %s', $wpdb->options, $value, self::KEY ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * The hold's value as the table has it, or null.
	 */
	private static function stored(): ?string {
		global $wpdb;
		$value = $wpdb->get_var( $wpdb->prepare( 'SELECT option_value FROM %i WHERE option_name = %s', $wpdb->options, self::KEY ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return is_string( $value ) ? $value : null;
	}
}
