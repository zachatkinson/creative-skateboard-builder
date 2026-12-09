<?php
/**
 * The saved builds' table.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Repository;

use CreativeBranding\SkateboardBuilder\Domain\Saved\KeptBuild;
use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedArt;
use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedBuild;
use CreativeBranding\SkateboardBuilder\Port\ErasureMarks;
use CreativeBranding\SkateboardBuilder\Port\SavedBuildStore;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\StoredNames;
use CreativeBranding\SkateboardBuilder\Support\Tables;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- A repository: SQL lives here (docs/STANDARDS.md). The table is the plugin's own, and a customer's builds are read on their own pages alone, which no cache may share.

/**
 * `{prefix}cbuild_builds` (spec: Data model, Saved builds; `Install\Schema`). Every statement names the customer in its
 * WHERE, so no read or change reaches another customer's row, whatever UUID is asked for. The picks are JSON, slot key
 * to part ID; times are UTC.
 *
 * @since 0.8.0
 */
final class SavedBuildRepository implements SavedBuildStore, ErasureMarks {

	/**
	 * Where the picks document keeps the prices (D-254).
	 */
	private const string PRICES = '_prices';


	/**
	 * A customer's builds, the last saved first.
	 *
	 * @since 0.8.0
	 *
	 * @param int $user The customer's user ID.
	 * @return list<SavedBuild>
	 */
	public function of( int $user ): array {
		global $wpdb;
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- The one thing joined in is SavedBuildColumns::LIST, a literal list of the table's columns.
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT ' . SavedBuildColumns::LIST . ' FROM %i WHERE user_id = %d ORDER BY updated_at DESC, id DESC LIMIT %d', Tables::builds(), $user, self::MOST ) );
		$out  = array();
		foreach ( is_array( $rows ) ? $rows : array() as $row ) {
			$build = self::build( $row );
			if ( null !== $build ) {
				$out[] = $build;
			}
		}
		return $out;
	}

	/**
	 * One of a customer's builds, or null.
	 *
	 * @since 0.8.0
	 *
	 * @param int    $user The customer's user ID.
	 * @param string $uuid The build's UUID.
	 */
	public function find( int $user, string $uuid ): ?SavedBuild {
		global $wpdb;
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- The one thing joined in is SavedBuildColumns::LIST, a literal list of the table's columns.
		return self::build( $wpdb->get_row( $wpdb->prepare( 'SELECT ' . SavedBuildColumns::LIST . ' FROM %i WHERE user_id = %d AND uuid = %s', Tables::builds(), $user, $uuid ) ) );
	}

	/**
	 * How many builds a customer has.
	 *
	 * @since 0.8.0
	 *
	 * @param int $user The customer's user ID.
	 */
	public function count( int $user ): int {
		global $wpdb;
		return Cast::int( $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE user_id = %d', Tables::builds(), $user ) ) );
	}

	/**
	 * Keep a build: a new row, or the customer's own row written again. A UUID another customer holds is left alone.
	 *
	 * @since 0.8.0
	 *
	 * @param SavedBuild $build The build.
	 * @return bool Whether the table holds it now.
	 */
	public function put( SavedBuild $build ): bool {
		global $wpdb;
		$picks   = (string) wp_json_encode( self::document( $build ) );
		$kept    = KeptBuild::write( $build );
		$created = $kept['created'];
		$updated = $kept['updated'];
		$changed = $wpdb->query( $wpdb->prepare( 'UPDATE %i SET kit_id = %d, picks = %s, assembly = %d, name = %s, updated_at = %s WHERE user_id = %d AND uuid = %s', Tables::builds(), $build->kit, $picks, $build->assembly ? 1 : 0, $build->name, $updated, $build->user, $build->uuid ) );
		if ( false === $changed ) {
			return false;
		}
		if ( 0 !== $changed || null !== $this->find( $build->user, $build->uuid ) ) {
			return true;
		}
		// INSERT IGNORE: the UUID's unique key keeps another customer's row as it is, and nothing is inserted. The row is
		// written only while the customer keeps fewer than the most, counted in the same statement, so two saves at once
		// can't both pass a count made before (the M9 audit's minor 10).
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- The one thing joined in is SavedBuildColumns::LIST, a literal list of the table's columns.
		return 1 === $wpdb->query( $wpdb->prepare( 'INSERT IGNORE INTO %i (' . SavedBuildColumns::LIST . ') SELECT %s, %d, %d, %s, %d, %s, %s, %s FROM DUAL WHERE (SELECT kept.n FROM (SELECT COUNT(*) AS n FROM %i WHERE user_id = %d) AS kept) < %d', Tables::builds(), $build->uuid, $build->user, $build->kit, $picks, $build->assembly ? 1 : 0, $build->name, $created, $updated, Tables::builds(), $build->user, self::MOST ) );
	}

	/**
	 * Delete one of a customer's builds.
	 *
	 * @since 0.8.0
	 *
	 * @param int    $user The customer's user ID.
	 * @param string $uuid The build's UUID.
	 */
	public function delete( int $user, string $uuid ): bool {
		global $wpdb;
		return 1 === $wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE user_id = %d AND uuid = %s', Tables::builds(), $user, $uuid ) );
	}

	/**
	 * Delete every build of a customer's.
	 *
	 * @since 0.8.0
	 *
	 * @param int $user The customer's user ID.
	 */
	public function forget( int $user ): int {
		global $wpdb;
		return Cast::int( $wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE user_id = %d', Tables::builds(), $user ) ) );
	}

	/**
	 * When a customer's saved builds were last erased on this site: the user's option `{prefix}cbuild_erased`.
	 *
	 * @since 1.7.0
	 *
	 * @param int $user The customer's user ID.
	 */
	public function erased( int $user ): ?int {
		$at = get_user_option( StoredNames::ERASED, $user );
		return is_numeric( $at ) ? (int) $at : null;
	}

	/**
	 * Note when a customer's saved builds were erased on this site, or forget the time with null.
	 *
	 * @since 1.7.0
	 *
	 * @param int      $user The customer's user ID.
	 * @param int|null $at   The time, in UTC seconds, or null.
	 */
	public function markErased( int $user, ?int $at ): void {
		if ( null === $at ) {
			delete_user_option( $user, StoredNames::ERASED );
			return;
		}
		update_user_option( $user, StoredNames::ERASED, $at );
	}

	/**
	 * A row as a build, or null where it is none: picks that are not JSON of slot keys to IDs, or a time unread.
	 *
	 * @param mixed $row The row.
	 */
	private static function build( mixed $row ): ?SavedBuild {
		if ( ! is_object( $row ) ) {
			return null;
		}
		$row      = get_object_vars( $row );
		$document = Cast::map( json_decode( Cast::str( $row['picks'] ?? null ), true ) );
		// The table's columns as SavedBuild keeps a build (C-80): the prices sit beside the picks, under a key that is no
		// slot key, so the picks read leave them out.
		return KeptBuild::read(
			array(
				'uuid'     => Cast::str( $row['uuid'] ?? null ),
				'user'     => Cast::int( $row['user_id'] ?? null ),
				'kit'      => Cast::int( $row['kit_id'] ?? null ),
				'picks'    => $document,
				'assembly' => '1' === Cast::str( $row['assembly'] ?? null ),
				'name'     => Cast::str( $row['name'] ?? null ),
				'created'  => $row['created_at'] ?? null,
				'updated'  => $row['updated_at'] ?? null,
				'prices'   => $document[ self::PRICES ] ?? null,
				'art'      => $document[ SavedArt::KEY ] ?? null,
			)
		);
	}

	/**
	 * The picks document: slot keys to IDs, and from 1.0.0 the prices beside them under `_prices`, which is no slot
	 * key, so an earlier release reads the picks alone (D-254). From 1.9.0 the shopper's own graphic beside them too,
	 * under `_art`, where one is placed (D-2150).
	 *
	 * @param SavedBuild $build The build.
	 * @return array<string, mixed>
	 */
	private static function document( SavedBuild $build ): array {
		$document = $build->picks;
		if ( null !== $build->prices ) {
			$document[ self::PRICES ] = $build->prices->toArray();
		}
		if ( null !== $build->art ) {
			$document[ SavedArt::KEY ] = $build->art->toArray();
		}
		return $document;
	}
}
