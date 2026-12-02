<?php
/**
 * The saved builds' table.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Repository;

use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedBuild;
use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedPrices;
use CreativeBranding\SkateboardBuilder\Port\SavedBuildStore;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\Tables;
use DateTimeImmutable;
use DateTimeZone;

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
final class SavedBuildRepository implements SavedBuildStore {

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
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT uuid, user_id, kit_id, picks, assembly, name, created_at, updated_at FROM %i WHERE user_id = %d ORDER BY updated_at DESC, id DESC LIMIT %d', Tables::builds(), $user, self::MOST ) );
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
		return self::build( $wpdb->get_row( $wpdb->prepare( 'SELECT uuid, user_id, kit_id, picks, assembly, name, created_at, updated_at FROM %i WHERE user_id = %d AND uuid = %s', Tables::builds(), $user, $uuid ) ) );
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
		$created = self::utc( $build->created );
		$updated = self::utc( $build->updated );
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
		return 1 === $wpdb->query( $wpdb->prepare( 'INSERT IGNORE INTO %i (uuid, user_id, kit_id, picks, assembly, name, created_at, updated_at) SELECT %s, %d, %d, %s, %d, %s, %s, %s FROM DUAL WHERE (SELECT kept.n FROM (SELECT COUNT(*) AS n FROM %i WHERE user_id = %d) AS kept) < %d', Tables::builds(), $build->uuid, $build->user, $build->kit, $picks, $build->assembly ? 1 : 0, $build->name, $created, $updated, Tables::builds(), $build->user, self::MOST ) );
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
		$at = get_user_option( Options::ERASED, $user );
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
			delete_user_option( $user, Options::ERASED );
			return;
		}
		update_user_option( $user, Options::ERASED, $at );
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
		$picks    = array();
		$document = Cast::map( json_decode( Cast::str( $row['picks'] ?? null ), true ) );
		foreach ( $document as $slot => $part ) {
			if ( is_string( $slot ) && is_int( $part ) && $part > 0 ) {
				$picks[ $slot ] = $part;
			}
		}
		$utc     = new DateTimeZone( 'UTC' );
		$created = DateTimeImmutable::createFromFormat( '!Y-m-d H:i:s', Cast::str( $row['created_at'] ?? null ), $utc );
		$updated = DateTimeImmutable::createFromFormat( '!Y-m-d H:i:s', Cast::str( $row['updated_at'] ?? null ), $utc );
		if ( false === $created || false === $updated ) {
			return null;
		}
		$assembly = Cast::str( $row['assembly'] ?? null );
		return new SavedBuild( Cast::str( $row['uuid'] ?? null ), Cast::int( $row['user_id'] ?? null ), Cast::int( $row['kit_id'] ?? null ), $picks, '1' === $assembly, Cast::str( $row['name'] ?? null ), $created, $updated, SavedPrices::fromArray( $document[ self::PRICES ] ?? null ) );
	}

	/**
	 * The picks document: slot keys to IDs, and from 1.0.0 the prices beside them under `_prices`, which is no slot
	 * key, so an earlier release reads the picks alone (D-254).
	 *
	 * @param SavedBuild $build The build.
	 * @return array<string, mixed>
	 */
	private static function document( SavedBuild $build ): array {
		if ( null === $build->prices ) {
			return $build->picks;
		}
		return $build->picks + array( self::PRICES => $build->prices->toArray() );
	}

	/**
	 * A moment as the table keeps it.
	 *
	 * @param DateTimeImmutable $at The moment.
	 */
	private static function utc( DateTimeImmutable $at ): string {
		return $at->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' );
	}
}
