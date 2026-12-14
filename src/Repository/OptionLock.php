<?php
/**
 * A row of the options table taken as a lock.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Repository;

use Closure;
use CreativeBranding\SkateboardBuilder\Support\OptionCache;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- A repository: SQL lives here (docs/STANDARDS.md). The lock is read past the object cache on purpose (D-2830).

/**
 * The one rule for a lock kept as a row of the options table: taken in one statement, `INSERT IGNORE`, where no one
 * holds it; else the holder's value read past the cache and, where the caller judges it stale, taken over only from
 * that value, so of two requests that find it stale, one changes the row; and any cached copy dropped once it is taken.
 * The migration's lock and a review's hold each wrote it (the 1.11.0 audit's ALL-F-11, D-3420); the key, the value
 * written and when a holder is stale stay each caller's own.
 *
 * @since 1.11.0
 */
final class OptionLock {

	/**
	 * Whether the lock was taken, with this value written.
	 *
	 * @since 1.11.0
	 *
	 * @param string                $key   The option's name.
	 * @param string                $mine  The value to write.
	 * @param Closure(string): bool $stale Whether the holder's value, as read, is stale enough to take over.
	 */
	public static function take( string $key, string $mine, Closure $stale ): bool {
		global $wpdb;
		if ( 1 === $wpdb->query( $wpdb->prepare( 'INSERT IGNORE INTO %i (option_name, option_value, autoload) VALUES (%s, %s, %s)', $wpdb->options, $key, $mine, 'off' ) ) ) {
			OptionCache::forget( $key );
			return true;
		}
		$held = $wpdb->get_var( $wpdb->prepare( 'SELECT option_value FROM %i WHERE option_name = %s', $wpdb->options, $key ) );
		// Held, or let go between the two statements: the request that let it go decided.
		if ( ! is_string( $held ) || ! $stale( $held ) ) {
			return false;
		}
		if ( 1 === $wpdb->query( $wpdb->prepare( 'UPDATE %i SET option_value = %s WHERE option_name = %s AND option_value = %s', $wpdb->options, $mine, $key, $held ) ) ) {
			OptionCache::forget( $key );
			return true;
		}
		return false;
	}
}
