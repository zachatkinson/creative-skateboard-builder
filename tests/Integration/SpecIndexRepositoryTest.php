<?php
/**
 * The specs index's repository.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Domain\Spec\IndexedSpec;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Origin;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use CreativeBranding\SkateboardBuilder\Port\SpecIndex;
use CreativeBranding\SkateboardBuilder\Repository\SpecIndexRepository;
use CreativeBranding\SkateboardBuilder\Support\PluginException;
use CreativeBranding\SkateboardBuilder\Support\Tables;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\SpecIndexCases;
use DateTimeImmutable;
use DateTimeZone;

/**
 * The port's cases on the real table, what the table holds after a write, rows this version cannot read, and the
 * plans of the queries (roadmap, milestone 3: the query plans use the index).
 */
final class SpecIndexRepositoryTest extends IntegrationTestCase {

	use SpecIndexCases;

	protected function index(): SpecIndex {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i', Tables::specs() ) ); // phpcs:ignore
		return $this->service( SpecIndex::class );
	}

	public function test_the_container_gives_the_repository(): void {
		self::assertInstanceOf( SpecIndexRepository::class, $this->service( SpecIndex::class ) );
	}

	public function test_a_measure_a_flag_and_a_count_go_in_the_number_column_and_a_choice_in_the_text_column(): void {
		global $wpdb;
		$index = $this->index();
		$index->replace(
			41,
			array(
				new IndexedSpec( SpecKey::AxleWidth, '8.5000', Origin::Table, 'independent:149' ),
				new IndexedSpec( SpecKey::HeightClass, 'mid', Origin::Table, 'independent:149' ),
				new IndexedSpec( SpecKey::SetSize, '2', Origin::Field ),
				new IndexedSpec( SpecKey::SpacersBuiltIn, '0', Origin::Field ),
			),
			new DateTimeImmutable( '2026-11-10 09:30:00', new DateTimeZone( 'America/Toronto' ) )
		);
		$stored = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE part_id = 41 ORDER BY spec', Tables::specs() ), ARRAY_A ); // phpcs:ignore
		self::assertSame(
			array(
				array( 'part_id' => '41', 'spec' => 'axle_width', 'number' => '8.5000', 'text' => null, 'indexed_at' => '2026-11-10 14:30:00' ),
				array( 'part_id' => '41', 'spec' => 'height_class', 'number' => null, 'text' => 'mid', 'indexed_at' => '2026-11-10 14:30:00' ),
				array( 'part_id' => '41', 'spec' => 'set_size', 'number' => '2.0000', 'text' => null, 'indexed_at' => '2026-11-10 14:30:00' ),
				array( 'part_id' => '41', 'spec' => 'spacers_built_in', 'number' => '0.0000', 'text' => null, 'indexed_at' => '2026-11-10 14:30:00' ),
			),
			$stored,
			'the time is stored in UTC whatever zone it was given in'
		);
		$specs = $index->specsOf( 41 )[41];
		self::assertSame( 2, $specs->count( SpecKey::SetSize ) );
		self::assertFalse( $specs->flag( SpecKey::SpacersBuiltIn ) );
		self::assertTrue( $specs->has( SpecKey::SpacersBuiltIn ), 'a flag that says no is still a spec the part has' );
	}

	// Zach, 3 Dec (D-1344): no write names a source column, and from 1.8.0 the table has none (D-1955), even on a
	// database that refuses a row a column with no default is left out of.
	public function test_a_write_names_no_source_column_and_the_table_takes_it_under_strict_mode(): void {
		global $wpdb;
		$at    = new DateTimeImmutable( '2026-12-03 07:35:46', new DateTimeZone( 'UTC' ) );
		$index = new SpecIndexRepository();
		$sent  = array();
		$watch = static function ( string $query ) use ( &$sent ): string {
			$sent[] = $query;
			return $query;
		};
		$mode  = (string) $wpdb->get_var( 'SELECT @@SESSION.sql_mode' ); // phpcs:ignore
		$wpdb->query( "SET SESSION sql_mode = 'STRICT_ALL_TABLES'" ); // phpcs:ignore
		add_filter( 'query', $watch );
		try {
			$index->replace( 61, array( new IndexedSpec( SpecKey::DeckWidth, '7.7500', Origin::Attribute, 'pa_width' ) ), $at );
		} finally {
			remove_filter( 'query', $watch );
			$wpdb->query( $wpdb->prepare( 'SET SESSION sql_mode = %s', $mode ) ); // phpcs:ignore
		}
		self::assertSame( array( 'deck_width' => '7.7500' ), $index->specsOf( 61 )[61]->toIndex() );
		self::assertSame( array( 'part_id', 'spec', 'number', 'text', 'indexed_at' ), $wpdb->get_col( $wpdb->prepare( 'SHOW COLUMNS FROM %i', Tables::specs() ) ), 'no source column' ); // phpcs:ignore
		self::assertNotSame( array(), $sent );
		foreach ( $sent as $query ) {
			self::assertStringNotContainsString( 'source', $query );
		}
	}

	// The 1.14.0 rotation read's ROT-S-4: wpdb gives false for a statement the database refused, and throws nothing,
	// so a refused write counted as done and the part's job neither logged nor ran again. Each write now throws, which
	// `IndexJobs::indexPart()` logs and schedules again. It covers the REPLACE, the DELETE after it and forget().
	public function test_a_write_the_database_refuses_throws(): void {
		global $wpdb;
		$index = $this->index();
		$at    = new DateTimeImmutable( '2026-12-28 09:00:00', new DateTimeZone( 'UTC' ) );
		$spec  = array( new IndexedSpec( SpecKey::DeckWidth, '8.0000', Origin::Attribute, 'pa_width' ) );
		foreach ( array( 'REPLACE INTO', 'DELETE FROM' ) as $statement ) {
			$break = static fn( string $query ): string => str_starts_with( $query, $statement ) ? 'NOT ' . $query : $query;
			add_filter( 'query', $break );
			$quiet = $wpdb->suppress_errors( true );
			try {
				$index->replace( 62, $spec, $at );
				self::fail( 'a refused ' . $statement . ' passed as written' );
			} catch ( PluginException $refused ) {
				self::assertSame( 'The spec index could not be written.', $refused->getMessage(), $statement );
			} finally {
				remove_filter( 'query', $break );
				$wpdb->suppress_errors( $quiet );
			}
			if ( 'DELETE FROM' === $statement ) {
				add_filter( 'query', $break );
				$quiet = $wpdb->suppress_errors( true );
				try {
					$index->forget( 62 );
					self::fail( 'a refused forget() passed as written' );
				} catch ( PluginException $refused ) {
					self::assertSame( 'The spec index could not be written.', $refused->getMessage(), 'forget()' );
				} finally {
					remove_filter( 'query', $break );
					$wpdb->suppress_errors( $quiet );
				}
			}
		}
	}

	public function test_the_same_parts_read_again_in_a_request_cost_no_query_until_the_index_is_written(): void {
		$index = $this->index();
		$at    = new DateTimeImmutable( '2026-11-15 12:00:00', new DateTimeZone( 'UTC' ) );
		$index->replace( 41, array( new IndexedSpec( SpecKey::AxleWidth, '8.5000', Origin::Field ) ), $at );
		$index->replace( 42, array( new IndexedSpec( SpecKey::WheelDiameter, '54.0000', Origin::Field ) ), $at );
		self::assertTrue( $index->specsOf( 41, 42 )[41]->has( SpecKey::AxleWidth ) );

		$queries = get_num_queries();
		$again   = $index->specsOf( 42, 41 );
		self::assertSame( $queries, get_num_queries(), 'the cart\'s second read of a build\'s parts, in any order (D-202)' );
		self::assertSame( array( 41, 42 ), array_keys( $again ) );

		$index->replace( 41, array( new IndexedSpec( SpecKey::AxleWidth, '8.0000', Origin::Field ) ), $at );
		self::assertSame( 80000, $index->specsOf( 41, 42 )[41]->measure( SpecKey::AxleWidth )?->tenThousandths, 'a write reads the index again' );
		$index->forget( 42 );
		self::assertArrayNotHasKey( 42, $index->specsOf( 41, 42 ), 'and so does a part forgotten' );
	}

	public function test_a_row_this_version_cannot_read_is_passed_over(): void {
		global $wpdb;
		$index = $this->index();
		$index->replace( 51, array( new IndexedSpec( SpecKey::DeckWidth, '8.0000', Origin::Field ) ), new DateTimeImmutable( '2026-11-10 12:00:00', new DateTimeZone( 'UTC' ) ) );
		$row = array(
			'part_id'    => 51,
			'indexed_at' => '2026-11-10 12:00:00',
		);
		// A key a newer version added, and a value in each wrong column.
		$wpdb->insert( Tables::specs(), array( 'spec' => 'concave', 'text' => 'steep' ) + $row ); // phpcs:ignore
		$wpdb->insert( Tables::specs(), array( 'spec' => 'deck_length', 'number' => '32' ) + $row ); // phpcs:ignore
		$wpdb->insert( Tables::specs(), array( 'spec' => 'hole_pattern', 'number' => '1' ) + $row ); // phpcs:ignore
		$wpdb->insert( Tables::specs(), array( 'spec' => 'wheelbase', 'text' => '14' ) + $row ); // phpcs:ignore

		$specs = $index->specsOf( 51 )[51];
		self::assertSame( array( 'deck_length' => '32.0000', 'deck_width' => '8.0000' ), self::sorted( $specs->toIndex() ), 'a value is read whatever wrote it; the rest are passed over' );
	}

	/**
	 * Sorted by key.
	 *
	 * @param array<string, string> $rows Rows.
	 * @return array<string, string>
	 */
	private static function sorted( array $rows ): array {
		ksort( $rows );
		return $rows;
	}

	public function test_every_read_uses_an_index(): void {
		global $wpdb;
		$index = $this->index();
		$at    = new DateTimeImmutable( '2026-11-10 12:00:00', new DateTimeZone( 'UTC' ) );
		// Enough rows that the optimiser has a choice to make: 600 parts, three specs each.
		for ( $part = 1000; $part < 1600; $part++ ) {
			$index->replace(
				$part,
				array(
					new IndexedSpec( SpecKey::DeckWidth, number_format( 7.5 + ( $part % 16 ) / 8, 4 ), Origin::Field ),
					new IndexedSpec( SpecKey::DeckLength, '31.5000', Origin::Field ),
					new IndexedSpec( SpecKey::HolePattern, 0 === $part % 3 ? 'both' : 'new_school', Origin::Field ),
				),
				$at
			);
		}
		$wpdb->query( $wpdb->prepare( 'ANALYZE TABLE %i', Tables::specs() ) ); // phpcs:ignore

		// The SQL is the repository's own, heard as it runs: a query changed there is the query explained here (#19).
		$ran  = array();
		$hear = static function ( string $sql ) use ( &$ran ): string {
			if ( str_starts_with( $sql, 'SELECT' ) && str_contains( $sql, Tables::specs() ) ) {
				$ran[] = $sql;
			}
			return $sql;
		};
		add_filter( 'query', $hear );
		$index->specsOf( 1000, 1200, 1599 );
		$index->partsAfter( 1300, 100 );
		remove_filter( 'query', $hear );

		$keys = array( 'PRIMARY', 'PRIMARY' );
		self::assertCount( count( $keys ), $ran, 'one query for each read' );
		foreach ( $ran as $at => $sql ) {
			$plan = $wpdb->get_results( 'EXPLAIN ' . $sql, ARRAY_A ); // phpcs:ignore
			self::assertCount( 1, $plan, $sql );
			self::assertSame( $keys[ $at ], $plan[0]['key'], $sql );
			self::assertNotSame( 'ALL', $plan[0]['type'], 'a full scan: ' . $sql );
			self::assertStringNotContainsString( 'filesort', (string) $plan[0]['Extra'], $sql );
			self::assertLessThan( 1800, (int) $plan[0]['rows'], 'it reads a part of the table, not all 1,800 rows: ' . $sql );
		}
	}
}
