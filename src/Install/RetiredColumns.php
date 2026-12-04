<?php
/**
 * The columns a release retires.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Install;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Drops the columns a release retires, which dbDelta(), `Schema`'s, never does (L3-6, D-1955). A class of its own, not a
 * method on `Schema`, which 1.7.0 shipped (D-1351).
 *
 * @since 1.8.0
 */
final class RetiredColumns {

	/**
	 * Drop the columns of a table that a release has retired, those of them it still has. dbDelta() adds and widens
	 * columns but never drops one (`wp-admin/includes/upgrade.php:2936`), so a migration names them, as core drops its
	 * own by hand (`:1850`). Idempotent: a second run finds none.
	 *
	 * @since 1.8.0
	 *
	 * @param string $table   The table's full name.
	 * @param string ...$gone The columns to drop.
	 * @return list<string> Those of them the table still has afterwards: none, unless the drop failed.
	 */
	public static function drop( string $table, string ...$gone ): array {
		global $wpdb;
		$there = array_values( array_intersect( $gone, self::columns( $table ) ) );
		if ( array() !== $there ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Only placeholders are joined in: one %i per column. A migration, once.
			$wpdb->query( $wpdb->prepare( 'ALTER TABLE %i ' . implode( ', ', array_fill( 0, count( $there ), 'DROP COLUMN %i' ) ), array( $table, ...$there ) ) );
		}
		return array_values( array_intersect( $gone, self::columns( $table ) ) );
	}

	/**
	 * A table's columns, by name.
	 *
	 * @param string $table The table's full name.
	 * @return list<string>
	 */
	private static function columns( string $table ): array {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Asked by a migration, around its change.
		$found = $wpdb->get_col( $wpdb->prepare( 'SHOW COLUMNS FROM %i', $table ) );
		return array_values( array_map( 'strval', array_filter( $found, 'is_scalar' ) ) );
	}
}
