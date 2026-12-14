<?php
/**
 * The hold on an order's graphic line while staff's decision on it is taken.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Repository;

use CreativeBranding\SkateboardBuilder\Port\ReviewLocks;
use CreativeBranding\SkateboardBuilder\Support\OptionCache;
use CreativeBranding\SkateboardBuilder\Support\ReviewLockKey;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- A repository: SQL lives here (docs/STANDARDS.md). The hold is read past the object cache on purpose (D-2830).

/**
 * An option of the line's own, `cbuild_refusing_<order>_<line>`, as the migration runner's lock is taken (D-021):
 * added in one `INSERT IGNORE`, held where it added the row; one older than `HELD` seconds, left by a request that
 * stopped, taken over by a compare-and-swap on the value read, held where it changed the row. `add_option()` can't do
 * it: core's adds with `ON DUPLICATE KEY UPDATE` (wp-includes/option.php:1144), so two requests both "add" it and both
 * hold the line (D-2830, which amends D-2691).
 *
 * @since 1.10.0
 */
final class ReviewLockRepository implements ReviewLocks {

	/**
	 * How long a hold lasts at most, in seconds: past it, the request that took it stopped (D-2691).
	 */
	private const int HELD = 300;

	/**
	 * The value each hold this request took was written with, by the option's name, so it lets go of its own alone.
	 *
	 * @var array<string, string>
	 */
	private array $held = array();

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 *
	 * @param int $order The order's ID.
	 * @param int $item  The line's ID.
	 * @param int $now   Now, as a Unix time on the Clock.
	 */
	public function lock( int $order, int $item, int $now ): bool {
		$key  = self::key( $order, $item );
		$mine = (string) $now;
		// Taken over once the hold is older than it lasts (D-2691), by the one rule (ALL-F-11, D-3420).
		if ( ! OptionLock::take( $key, $mine, static fn( string $since ): bool => is_numeric( $since ) && $now - (int) $since >= self::HELD ) ) {
			return false;
		}
		$this->held[ $key ] = $mine;
		return true;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 *
	 * @param int $order The order's ID.
	 * @param int $item  The line's ID.
	 */
	public function unlock( int $order, int $item ): void {
		global $wpdb;
		$key = self::key( $order, $item );
		if ( ! isset( $this->held[ $key ] ) ) {
			return;
		}
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE option_name = %s AND option_value = %s', $wpdb->options, $key, $this->held[ $key ] ) );
		unset( $this->held[ $key ] );
		OptionCache::forget( $key );
	}

	/**
	 * The option that holds a line.
	 *
	 * @param int $order The order's ID.
	 * @param int $item  The line's ID.
	 */
	private static function key( int $order, int $item ): string {
		return ReviewLockKey::of( $order, $item );
	}
}
