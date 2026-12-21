<?php
/**
 * The parts table, in the database.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Repository;

use CreativeBranding\SkateboardBuilder\Domain\Kit\KeepRules;
use CreativeBranding\SkateboardBuilder\Domain\Kit\RankText;
use CreativeBranding\SkateboardBuilder\Port\Clock;
use CreativeBranding\SkateboardBuilder\Port\MigrationStore;
use CreativeBranding\SkateboardBuilder\Port\PartFact;
use CreativeBranding\SkateboardBuilder\Port\PartFacts;
use CreativeBranding\SkateboardBuilder\Port\PartMarks;
use CreativeBranding\SkateboardBuilder\Port\PartRows;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\Tables;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The plugin's own table; the table is what is kept, and a cache over it would be a second thing to keep current.

/**
 * `{prefix}cbuild_parts`: a row to a part and a price context (D-116). Every read goes by the primary key (part,
 * context) or by the key on a variation's parent, and every statement is prepared.
 *
 * @since 0.4.0
 */
final class PartFactsRepository implements PartFacts, PartMarks, PartRows {

	/**
	 * How many rows one INSERT writes.
	 */
	private const int CHUNK = 500;

	/**
	 * The looks or cards kept in one statement: each is a few kilobytes.
	 */
	private const int KEPT = 100;

	/**
	 * The key a part's rank is kept under beside its specs (D-434): no spec key starts with an underscore, so the
	 * specs read back leave it out. A row kept before 1.3.0 has none, and is read from the shop again.
	 */
	private const string RANK = '_rank';

	/**
	 * The schema version from which the look and card columns are there: 1.0.0's, whose last migration added them
	 * (D-289). A version is only ever raised, so it never changes.
	 */
	private const string LOOKS_FROM = '7';

	/**
	 * The context of a product's forget mark (#392, D-3875): no price context, which is an MD5 of 32 hex digits. The
	 * mark is in `brand`, and `read_at` is when it was set, so the daily purge deletes it a day on.
	 */
	private const string MARKS = 'forgotten';

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 *
	 * @param Clock $clock When a look or a card was kept, and whether it still is.
	 */
	public function __construct( private Clock $clock ) {}

	/**
	 * Where the schema's version is read, to leave the look and card columns alone until they are there (1.7.0,
	 * S13-12): none in a copy an earlier release's container built, which takes them as there.
	 *
	 * @var MigrationStore|null
	 */
	private ?MigrationStore $schema = null;

	/**
	 * The same, leaving the look and card columns alone while the migration that adds them waits (S13-12, D-1126).
	 * Only this release's container calls it (D-208).
	 *
	 * @since 1.7.0
	 *
	 * @param MigrationStore $schema Where the schema's version is kept.
	 */
	public function withSchema( MigrationStore $schema ): self {
		$copy         = clone $this;
		$copy->schema = $schema;
		return $copy;
	}

	/**
	 * The rows of these products and of their variations, by ID.
	 *
	 * @since 0.4.0
	 *
	 * @param string $context The price context.
	 * @param int    ...$ids  Products' and variations' IDs.
	 * @return array<int, PartFact>
	 */
	public function of( string $context, int ...$ids ): array {
		global $wpdb;
		if ( array() === $ids ) {
			return array();
		}
		$read = 'SELECT part_id, parent_id, sellable, brand, price, in_stock, stock, attributes, specs, read_at FROM %i WHERE context = %s AND ';
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Only placeholders are joined in: one %d per product.
		$facts = self::facts( $wpdb->get_results( $wpdb->prepare( $read . 'part_id IN (' . Marks::of( '%d', count( $ids ) ) . ')', array( Tables::parts(), $context, ...array_values( $ids ) ) ) ) );
		// Only a product that is no part itself can stand for variations: a second read for those, by the parent's key.
		$parents = array();
		foreach ( $facts as $fact ) {
			if ( ! $fact->sellable && 0 === $fact->of ) {
				$parents[] = $fact->id;
			}
		}
		if ( array() !== $parents ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Only placeholders are joined in: one %d per product.
			$facts += self::facts( $wpdb->get_results( $wpdb->prepare( $read . 'parent_id IN (' . Marks::of( '%d', count( $parents ) ) . ')', array( Tables::parts(), $context, ...$parents ) ) ) );
		}
		return $facts;
	}

	/**
	 * Make the table hold exactly these rows for these products and their variations, in one price context.
	 *
	 * @since 0.4.0
	 *
	 * @param string         $context The price context.
	 * @param list<int>      $ids     The products and variations read.
	 * @param list<PartFact> $facts   What was read of them and of their variations.
	 */
	public function replace( string $context, array $ids, array $facts ): void {
		global $wpdb;
		if ( array() === $ids ) {
			return;
		}
		$marks = Marks::of( '%d', count( $ids ) );
		$looks = $this->looks();
		// A part's look and card outlast a rewrite of its facts, a reindex's included, as `KeepRules` says (D-289). A
		// save changes the stamp each is kept against, so it is read again then.
		$before = $looks ? self::before( $context, $facts ) : array();
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Only placeholders are joined in: one %d per product.
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE context = %s AND ( part_id IN (' . $marks . ') OR parent_id IN (' . $marks . ') )', array( Tables::parts(), $context, ...$ids, ...$ids ) ) );
		foreach ( array_chunk( $facts, self::CHUNK ) as $chunk ) {
			self::write( $context, $chunk, $before, $looks );
		}
	}

	/**
	 * Forget these products in every price context, with their variations and the rows of their parents.
	 *
	 * @since 0.4.0
	 *
	 * @param int ...$ids Products' and variations' IDs.
	 */
	public function forget( int ...$ids ): void {
		global $wpdb;
		if ( array() === $ids ) {
			return;
		}
		$ids   = array_values( $ids );
		$marks = Marks::of( '%d', count( $ids ) );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Only placeholders are joined in: one %d per product.
		$parents = $wpdb->get_col( $wpdb->prepare( 'SELECT DISTINCT parent_id FROM %i WHERE parent_id > 0 AND part_id IN (' . $marks . ')', array( Tables::parts(), ...$ids ) ) );
		$own     = array_values( array_unique( array_merge( $ids, array_map( static fn( mixed $id ): int => Cast::int( $id ), $parents ) ) ) );
		// Read again from the shop by the next request that needs them, as a row an hour old is (`Adapter\WooKits`),
		// and written again with their looks and cards kept (D-289): a reindex forgets every part's facts and none
		// of its pictures.
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Only placeholders are joined in: one %d per product.
		$wpdb->query( $wpdb->prepare( 'UPDATE %i SET read_at = 0 WHERE part_id IN (' . Marks::of( '%d', count( $own ) ) . ') OR parent_id IN (' . $marks . ')', array( Tables::parts(), ...$own, ...$ids ) ) );
		// After the rows, so a read that began before this forget and writes after it finds the mark moved (#392).
		$this->markForgotten( ...$own );
	}

	/**
	 * Forget every row.
	 *
	 * @since 0.4.0
	 */
	public function forgetAll(): void {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i', Tables::parts() ) );
		$this->markForgotten( 0 );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.13.0
	 *
	 * @param int ...$ids Products' IDs.
	 * @return array<int, string>
	 */
	public function marks( int ...$ids ): array {
		global $wpdb;
		$ids   = array_values( array_unique( array( 0, ...$ids ) ) );
		$found = array_fill_keys( $ids, '' );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Only placeholders are joined in: one %d per product.
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT part_id, brand FROM %i WHERE context = %s AND part_id IN (' . Marks::of( '%d', count( $ids ) ) . ')', array( Tables::parts(), self::MARKS, ...$ids ) ) );
		foreach ( is_array( $rows ) ? $rows : array() as $row ) {
			if ( is_object( $row ) ) {
				$found[ Cast::int( $row->part_id ?? null ) ] = Cast::str( $row->brand ?? null );
			}
		}
		return $found;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.7.0
	 *
	 * @param int $until The time, in UTC seconds.
	 */
	public function age( int $until ): void {
		global $wpdb;
		// One statement, whatever the table holds; looks and cards stay (D-289, D-1773).
		$wpdb->query( $wpdb->prepare( 'UPDATE %i SET read_at = %d WHERE read_at > %d', Tables::parts(), $until, $until ) );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.7.0
	 *
	 * @param string $context The price context.
	 * @param int    $until   The time, in UTC seconds.
	 * @param int    $after   The last part listed before; 0 for the first.
	 * @param int    $most    How many at most.
	 * @return list<int>
	 */
	public function readBy( string $context, int $until, int $after, int $most ): array {
		global $wpdb;
		// The primary key, (part_id, context), walks the parts in order.
		$ids = $wpdb->get_col( $wpdb->prepare( 'SELECT part_id FROM %i WHERE part_id > %d AND context = %s AND read_at <= %d ORDER BY part_id LIMIT %d', Tables::parts(), $after, $context, $until, max( 1, $most ) ) );
		return array_values( array_map( static fn( mixed $id ): int => Cast::int( $id ), $ids ) );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.7.0
	 *
	 * @param int $before The time, in UTC seconds.
	 * @param int $most   How many at most.
	 */
	public function purge( int $before, int $most ): int {
		global $wpdb;
		$deleted = $wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE read_at < %d ORDER BY part_id LIMIT %d', Tables::parts(), $before, max( 1, $most ) ) );
		return is_int( $deleted ) ? $deleted : 0;
	}

	/**
	 * Each part's look and card as kept beside its facts in a price context (D-289).
	 *
	 * @since 1.0.0
	 *
	 * @param string $context The price context.
	 * @param int    ...$ids  Products' and variations' IDs.
	 * @return array<int, array{look: array<mixed>|null, card: array<mixed>|null}>
	 */
	public function kept( string $context, int ...$ids ): array {
		global $wpdb;
		if ( array() === $ids || ! $this->looks() ) {
			return array();
		}
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Only placeholders are joined in: one %d per product.
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT part_id, look, card FROM %i WHERE context = %s AND part_id IN (' . Marks::of( '%d', count( $ids ) ) . ')', array( Tables::parts(), $context, ...array_values( $ids ) ) ) );
		$kept = array();
		$now  = $this->clock->now()->getTimestamp();
		foreach ( is_array( $rows ) ? $rows : array() as $row ) {
			if ( ! is_object( $row ) ) {
				continue;
			}
			$kept[ Cast::int( $row->part_id ?? null ) ] = array(
				'look' => self::decoded( $row->look ?? null, $now ),
				'card' => self::decoded( $row->card ?? null, $now ),
			);
		}
		return $kept;
	}

	/**
	 * Keep these parts' looks, or their cards, beside their facts in a price context, a chunk to a statement.
	 *
	 * @since 1.0.0
	 *
	 * @param string                   $context The price context.
	 * @param 'look'|'card'            $column  Which is kept.
	 * @param array<int, array<mixed>> $values  By part.
	 */
	public function keep( string $context, string $column, array $values ): void {
		global $wpdb;
		if ( ! $this->looks() ) {
			return;
		}
		foreach ( array_chunk( $values, self::KEPT, true ) as $chunk ) {
			$cases = array();
			$args  = array( Tables::parts(), $column );
			$until = KeepRules::until( $this->clock->now()->getTimestamp() );
			foreach ( $chunk as $id => $value ) {
				$cases[] = 'WHEN %d THEN %s';
				array_push(
					$args,
					$id,
					(string) wp_json_encode(
						array(
							'until' => $until,
							'kept'  => $value,
						)
					)
				);
			}
			array_push( $args, $context, ...array_keys( $chunk ) );
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Only placeholders are joined in: one WHEN and one %d per product.
			$wpdb->query( $wpdb->prepare( 'UPDATE %i SET %i = CASE part_id ' . implode( ' ', $cases ) . ' END WHERE context = %s AND part_id IN (' . Marks::of( '%d', count( $chunk ) ) . ')', $args ) );
		}
	}

	/**
	 * Forget these parts' looks and cards in every price context: something a card shows moved. Their facts are
	 * forgotten by the same hooks (`Hooks\CardHooks`), and a row written since is kept, so a request that settles a
	 * move after it has read the part again keeps what it read.
	 *
	 * @since 1.0.0
	 *
	 * @param int ...$ids Products' and variations' IDs.
	 */
	public function clear( int ...$ids ): void {
		global $wpdb;
		if ( array() === $ids || ! $this->looks() ) {
			return;
		}
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Only placeholders are joined in: one %d per product.
		$wpdb->query( $wpdb->prepare( 'UPDATE %i SET look = NULL, card = NULL WHERE part_id IN (' . Marks::of( '%d', count( $ids ) ) . ')', array( Tables::parts(), ...array_values( $ids ) ) ) );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.13.0
	 *
	 * @param list<int>          $ids   The products read.
	 * @param array<int, string> $marks Their marks before the read, by ID, and every product's under 0.
	 * @return list<int>
	 */
	public function moved( array $ids, array $marks ): array {
		if ( array() === $ids ) {
			return array();
		}
		$now = $this->marks( ...$ids );
		if ( ( $marks[0] ?? '' ) !== $now[0] ) {
			return $ids;
		}
		return array_values( array_filter( $ids, static fn( int $id ): bool => ( $now[ $id ] ?? '' ) !== ( $marks[ $id ] ?? '' ) ) );
	}

	/**
	 * Give these products a new forget mark, one for this forget: a mark never comes back, so a read that saw the one
	 * before always finds it moved (#392, D-3875).
	 *
	 * @param int ...$ids Products' IDs, or 0 for every product.
	 */
	private function markForgotten( int ...$ids ): void {
		global $wpdb;
		$mark = bin2hex( random_bytes( 16 ) );
		$now  = $this->clock->now()->getTimestamp();
		$args = array( Tables::parts() );
		foreach ( $ids as $id ) {
			array_push( $args, $id, self::MARKS, $mark, $now );
		}
		array_push( $args, $mark, $now );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Only placeholders are joined in: one group per product.
		$wpdb->query( $wpdb->prepare( 'INSERT INTO %i (part_id, context, brand, read_at) VALUES ' . implode( ', ', array_fill( 0, count( $ids ), '(%d, %s, %s, %d)' ) ) . ' ON DUPLICATE KEY UPDATE brand = %s, read_at = %d', $args ) );
	}

	/**
	 * The rows these facts' parts had that keep a look or a card, by part, to write them again with.
	 *
	 * @param string         $context The price context.
	 * @param list<PartFact> $facts   What was read.
	 * @return array<int, object>
	 */
	private static function before( string $context, array $facts ): array {
		global $wpdb;
		$fact_ids = array_map( static fn( PartFact $fact ): int => $fact->id, $facts );
		if ( array() === $fact_ids ) {
			return array();
		}
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Only placeholders are joined in: one %d per product.
		$rows   = $wpdb->get_results( $wpdb->prepare( 'SELECT part_id, price, in_stock, stock, look, card FROM %i WHERE context = %s AND ( look IS NOT NULL OR card IS NOT NULL ) AND part_id IN (' . Marks::of( '%d', count( $fact_ids ) ) . ')', array( Tables::parts(), $context, ...$fact_ids ) ) );
		$before = array();
		foreach ( is_array( $rows ) ? $rows : array() as $row ) {
			if ( is_object( $row ) ) {
				$before[ Cast::int( $row->part_id ?? null ) ] = $row;
			}
		}
		return $before;
	}

	/**
	 * Write a chunk of facts in one statement, each with the look and card its row kept.
	 *
	 * @param string             $context The price context.
	 * @param list<PartFact>     $chunk   What is written.
	 * @param array<int, object> $before  The rows that kept a look or a card, by part.
	 * @param bool               $looks   Whether the look and card columns are there.
	 */
	private static function write( string $context, array $chunk, array $before, bool $looks ): void {
		global $wpdb;
		$values = array();
		$args   = array( Tables::parts() );
		foreach ( $chunk as $fact ) {
			$old      = $before[ $fact->id ] ?? null;
			$look     = self::keptLook( $old );
			$card     = self::keptCard( $old, $fact );
			$values[] = self::group( $fact, $looks, $look, $card );
			array_push( $args, ...self::values( $context, $fact, $look, $card ) );
		}
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Only placeholders are joined in: one group per row, its NULLs written in.
		$wpdb->query( $wpdb->prepare( 'REPLACE INTO %i (part_id, context, parent_id, sellable, brand, price, in_stock, stock, attributes, specs, read_at' . ( $looks ? ', look, card' : '' ) . ') VALUES ' . implode( ', ', $values ), $args ) );
	}

	/**
	 * A row's group of placeholders, its NULLs written in.
	 *
	 * @param PartFact    $fact  What is written.
	 * @param bool        $looks Whether the look and card columns are there.
	 * @param string|null $look  The look kept.
	 * @param string|null $card  The card kept.
	 */
	private static function group( PartFact $fact, bool $looks, ?string $look, ?string $card ): string {
		$kept = $looks ? ', ' . self::mark( $look ) . ', ' . self::mark( $card ) : '';
		return '(%d, %s, %d, %d, %s, %d, %d, ' . ( null === $fact->stock ? 'NULL' : '%d' ) . ', %s, %s, %d' . $kept . ')';
	}

	/**
	 * A kept text's placeholder, or NULL where none is kept.
	 *
	 * @param string|null $kept The look or the card.
	 */
	private static function mark( ?string $kept ): string {
		return null === $kept ? 'NULL' : '%s';
	}

	/**
	 * A row's values for its group's placeholders, in order.
	 *
	 * @param string      $context The price context.
	 * @param PartFact    $fact    What is written.
	 * @param string|null $look    The look kept.
	 * @param string|null $card    The card kept.
	 * @return list<int|string>
	 */
	private static function values( string $context, PartFact $fact, ?string $look, ?string $card ): array {
		$values = array( $fact->id, $context, $fact->of, $fact->sellable ? 1 : 0, $fact->brand, $fact->price, $fact->inStock ? 1 : 0 );
		if ( null !== $fact->stock ) {
			$values[] = $fact->stock;
		}
		array_push( $values, (string) wp_json_encode( (object) $fact->attributes ), (string) wp_json_encode( (object) ( array( self::RANK => null === $fact->rank ? '' : (string) $fact->rank ) + $fact->specs ) ), $fact->readAt );
		foreach ( array( $look, $card ) as $kept ) {
			if ( null !== $kept ) {
				$values[] = $kept;
			}
		}
		return $values;
	}

	/**
	 * The look a row kept: `KeepRules` keeps it through any change to the part's facts.
	 *
	 * @param object|null $old The row before.
	 */
	private static function keptLook( ?object $old ): ?string {
		$look = $old->look ?? null;
		return is_string( $look ) ? $look : null;
	}

	/**
	 * The card a row kept, where `KeepRules` keeps it through this rewrite.
	 *
	 * @param object|null $old  The row before.
	 * @param PartFact    $fact What is written.
	 */
	private static function keptCard( ?object $old, PartFact $fact ): ?string {
		$card = $old->card ?? null;
		if ( null === $old || ! is_string( $card ) ) {
			return null;
		}
		$was = array( Cast::int( $old->price ?? null ), 1 === Cast::int( $old->in_stock ?? null ), null === ( $old->stock ?? null ) ? null : Cast::int( $old->stock ) );
		return KeepRules::cardKept( $was, array( $fact->price, $fact->inStock, $fact->stock ) ) ? $card : null;
	}

	/**
	 * Whether the look and card columns are there: the schema has reached the version that added them, 1.0.0's 7
	 * (`PartsLooksMigration`, D-289), or no store says otherwise. Until then a part's look and card are read each
	 * time, as they were before 1.0.0 (S13-12, D-1126). The version is an autoloaded option, so this asks nothing.
	 */
	private function looks(): bool {
		return null === $this->schema || version_compare( $this->schema->schemaVersion(), self::LOOKS_FROM, '>=' );
	}

	/**
	 * A kept look or card as it was kept, or null where none is, its hour is over or it does not read.
	 *
	 * @param mixed $column The column's value.
	 * @param int   $now    The time, a UTC timestamp.
	 * @return array<mixed>|null
	 */
	private static function decoded( mixed $column, int $now ): ?array {
		if ( ! is_string( $column ) || '' === $column ) {
			return null;
		}
		$value = json_decode( $column, true );
		if ( ! is_array( $value ) || ! KeepRules::believed( Cast::int( $value['until'] ?? null ), $now ) || ! is_array( $value['kept'] ?? null ) ) {
			return null;
		}
		return $value['kept'];
	}

	/**
	 * Rows as facts, by part.
	 *
	 * @param mixed $found What the database returned: rows as objects.
	 * @return array<int, PartFact>
	 */
	private static function facts( mixed $found ): array {
		$facts = array();
		foreach ( is_array( $found ) ? $found : array() as $row ) {
			if ( ! is_object( $row ) ) {
				continue;
			}
			$row   = get_object_vars( $row );
			$id    = Cast::int( $row['part_id'] ?? null );
			$specs = self::texts( $row['specs'] ?? null );
			$rank  = $specs[ self::RANK ] ?? null;
			unset( $specs[ self::RANK ] );
			$facts[ $id ] = new PartFact(
				$id,
				Cast::int( $row['parent_id'] ?? null ),
				1 === Cast::int( $row['sellable'] ?? null ),
				Cast::str( $row['brand'] ?? null ),
				max( 0, Cast::int( $row['price'] ?? null ) ),
				1 === Cast::int( $row['in_stock'] ?? null ),
				null === ( $row['stock'] ?? null ) ? null : Cast::int( $row['stock'] ),
				self::texts( $row['attributes'] ?? null ),
				$specs,
				// A row kept before 1.3.0 holds no rank: read again from the shop, as a row an hour old is.
				null === $rank ? 0 : Cast::int( $row['read_at'] ?? null ),
				RankText::read( $rank )
			);
		}
		return $facts;
	}

	/**
	 * A column of JSON as text by name: what is not that is left out.
	 *
	 * @param mixed $column What the database returned.
	 * @return array<string, string>
	 */
	private static function texts( mixed $column ): array {
		$read  = json_decode( Cast::str( $column ), true );
		$texts = array();
		foreach ( is_array( $read ) ? $read : array() as $name => $text ) {
			if ( is_string( $text ) ) {
				$texts[ (string) $name ] = $text;
			}
		}
		return $texts;
	}
}
