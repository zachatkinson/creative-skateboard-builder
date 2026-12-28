<?php
/**
 * The specs index, in its table.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Repository;

use CreativeBranding\SkateboardBuilder\Domain\Spec\IndexedSpec;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKind;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Specs;
use CreativeBranding\SkateboardBuilder\Domain\Time\Moment;
use CreativeBranding\SkateboardBuilder\Port\SpecIndex;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\PluginException;
use CreativeBranding\SkateboardBuilder\Support\Tables;
use DateTimeImmutable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- A repository: SQL lives here (docs/STANDARDS.md). The table is the plugin's own; what is cached of it is cached by the services that read it, under keys that change when a part does (D-066).

/**
 * `{prefix}cbuild_specs`: a measure, a flag and a count in `number`, a choice in `text` (spec: Data model). Every read
 * goes by the primary key (part, spec) or by one of the two value indexes (spec and number, spec and text), which the
 * benchmark's EXPLAIN cases hold it to.
 *
 * @since 0.3.0
 */
final class SpecIndexRepository implements SpecIndex {

	/**
	 * The reindex's walk: the next parts with rows, by ID.
	 */
	private const string AFTER = 'SELECT DISTINCT part_id FROM %i WHERE part_id > %d ORDER BY part_id LIMIT %d';

	/**
	 * The write's head: every column the table has. The two source columns, unused from 1.7.0 (D-1344), were dropped
	 * by 1.8.0's schema 5.
	 */
	private const string REPLACE = 'REPLACE INTO %i (part_id, spec, number, text, indexed_at) VALUES ';

	/**
	 * What `specsOf()` read in this request, by the parts asked for. The cart asks for a build's parts once for its
	 * prices and again for each line's picture (D-202), so an answer is kept until this index is written.
	 *
	 * @var array<string, array<int, Specs>>
	 */
	private array $read = array();

	/**
	 * Make the index hold exactly these specs for a part. Two statements, not one transaction: between them a reader
	 * may see a spec the part has just lost beside its new values, for as long as one statement takes. The index is
	 * derived, and the cart checks a build again when it is added.
	 *
	 * @since 0.3.0
	 *
	 * @param int               $partId The part.
	 * @param list<IndexedSpec> $rows   Its specs, one per key.
	 * @param DateTimeImmutable $at     When they were read.
	 *
	 * @throws PluginException Where the database refused a write (ROT-S-4).
	 */
	public function replace( int $partId, array $rows, DateTimeImmutable $at ): void {
		global $wpdb;
		$this->read = array();
		if ( array() === $rows ) {
			$this->forget( $partId );
			return;
		}
		$when   = Moment::write( $at );
		$values = array();
		$args   = array( Tables::specs() );
		$kept   = array( Tables::specs(), $partId );
		foreach ( $rows as $row ) {
			$values[] = self::inText( $row->key->kind() ) ? '(%d, %s, NULL, %s, %s)' : '(%d, %s, %s, NULL, %s)';
			array_push( $args, $partId, $row->key->value, $row->text, $when );
			$kept[] = $row->key->value;
		}
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- The literal statement below, then only placeholders: one group per row, each of the two literals above.
		self::written( $wpdb->query( $wpdb->prepare( self::REPLACE . implode( ', ', $values ), $args ) ) );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Only placeholders are joined in: one %s per spec kept.
		self::written( $wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE part_id = %d AND spec NOT IN (' . Marks::of( '%s', count( $rows ) ) . ')', $kept ) ) );
	}

	/**
	 * Throw where the database refused a write: wpdb gives false and throws nothing, so a refused write would count
	 * as done, and the part's job would neither log it nor run again (the 1.14.0 rotation read's ROT-S-4). The
	 * message names no value: `IndexJobs::indexPart()` logs it with the part's ID, and wpdb has written the
	 * database's own error to PHP's log.
	 *
	 * @param int|bool $result What `wpdb::query()` gave.
	 *
	 * @throws PluginException Where it gave false.
	 */
	private static function written( int|bool $result ): void {
		if ( false === $result ) {
			throw new PluginException( 'The spec index could not be written.' );
		}
	}

	/**
	 * Remove everything the index holds for these parts.
	 *
	 * @since 0.3.0
	 *
	 * @param int ...$partIds The parts.
	 *
	 * @throws PluginException Where the database refused the delete (ROT-S-4).
	 */
	public function forget( int ...$partIds ): void {
		global $wpdb;
		$this->read = array();
		if ( array() === $partIds ) {
			return;
		}
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Only placeholders are joined in: one %d per part.
		self::written( $wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE part_id IN (' . Marks::of( '%d', count( $partIds ) ) . ')', array( Tables::specs(), ...array_values( $partIds ) ) ) ) );
	}

	/**
	 * The specs of each of these parts, in one query, or none where the same parts were read in this request and the
	 * index has not been written since.
	 *
	 * @since 0.3.0
	 *
	 * @param int ...$partIds The parts.
	 * @return array<int, Specs> By part.
	 */
	public function specsOf( int ...$partIds ): array {
		global $wpdb;
		if ( array() === $partIds ) {
			return array();
		}
		$asked = $partIds;
		sort( $asked );
		$key = implode( ',', $asked );
		if ( isset( $this->read[ $key ] ) ) {
			return $this->read[ $key ];
		}
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Only placeholders are joined in: one %d per part.
		$found = $wpdb->get_results( $wpdb->prepare( 'SELECT part_id, spec, number, text FROM %i WHERE part_id IN (' . Marks::of( '%d', count( $partIds ) ) . ')', array( Tables::specs(), ...array_values( $partIds ) ) ), ARRAY_A );
		$texts = array();
		foreach ( self::rows( $found ) as $row ) {
			$text = self::text( $row );
			if ( null !== $text ) {
				$texts[ Cast::int( $row['part_id'] ?? null ) ][ Cast::str( $row['spec'] ?? null ) ] = $text;
			}
		}
		$this->read[ $key ] = array_map( static fn( array $rows ): Specs => Specs::fromIndex( $rows ), $texts );
		return $this->read[ $key ];
	}

	/**
	 * The parts the index holds anything for, after a part ID, by ID.
	 *
	 * @since 0.3.0
	 *
	 * @param int $after The last part ID seen.
	 * @param int $limit How many at most.
	 * @return list<int>
	 */
	public function partsAfter( int $after, int $limit ): array {
		global $wpdb;
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- The statement is the constant below, a literal with placeholders.
		return self::ids( $wpdb->get_col( $wpdb->prepare( self::AFTER, Tables::specs(), $after, $limit ) ) );
	}

	/**
	 * What a query returned, as rows.
	 *
	 * @param mixed $found From `$wpdb->get_results()` with ARRAY_A.
	 * @return list<array<mixed>>
	 */
	private static function rows( mixed $found ): array {
		return array_values( array_filter( is_array( $found ) ? $found : array(), 'is_array' ) );
	}

	/**
	 * A row's value as `Specs::fromIndex()` reads it: a measure as the decimal the column holds, a flag and a count
	 * as whole digits, a choice as its text. Null for a key this version does not know, and for a row with its value
	 * in the wrong column.
	 *
	 * @param array<mixed> $row A row with `spec`, `number` and `text`.
	 */
	private static function text( array $row ): ?string {
		$key = SpecKey::tryFrom( Cast::str( $row['spec'] ?? null ) );
		if ( null === $key ) {
			return null;
		}
		$kind  = $key->kind();
		$value = $row[ self::inText( $kind ) ? 'text' : 'number' ] ?? null;
		if ( ! is_string( $value ) ) {
			return null;
		}
		return SpecKind::Flag === $kind || SpecKind::Count === $kind ? (string) (int) $value : $value;
	}

	/**
	 * A column of IDs as whole numbers.
	 *
	 * @param array<mixed> $column What the database returned.
	 * @return list<int>
	 */
	private static function ids( array $column ): array {
		return array_map( static fn( mixed $id ): int => is_numeric( $id ) ? (int) $id : 0, array_values( $column ) );
	}

	/**
	 * Whether a kind's value is kept in the text column, where the number column keeps the rest.
	 *
	 * @param SpecKind $kind The kind.
	 */
	private static function inText( SpecKind $kind ): bool {
		return SpecKind::Choice === $kind;
	}
}
