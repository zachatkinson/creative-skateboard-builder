<?php
/**
 * What is kept of a part against its stamp.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Adapter;

use CreativeBranding\SkateboardBuilder\Adapter\StampedKeep;
use CreativeBranding\SkateboardBuilder\Port\PartFacts;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2141): the object cache while a stamp holds, then the parts table, then the shop, and what each keeps.
 */
#[CoversClass( StampedKeep::class )]
final class StampedKeepTest extends TestCase {

	/** @var array<string, mixed> */
	private array $cache = array();

	/** @var list<array{string, array<string, mixed>}> */
	private array $held = array();

	/** @var list<list<int>> */
	private array $fresh = array();

	private PartFacts $facts;

	/** @var array<int, array{look: array<mixed>|null, card: array<mixed>|null}> */
	public static array $table = array();

	/** @var list<array{string, list<int>}> */
	public static array $asked = array();

	/** @var list<array{string, string, array<int, array<mixed>>}> */
	public static array $kept = array();

	protected function setUp(): void {
		self::$table = array();
		self::$asked = array();
		self::$kept  = array();
		$this->facts = new class() implements PartFacts {
			public function of( string $context, int ...$ids ): array {
				return array();
			}

			public function replace( string $context, array $ids, array $facts ): void {}

			public function forget( int ...$ids ): void {}

			public function forgetAll(): void {}

			public function kept( string $context, int ...$ids ): array {
				StampedKeepTest::$asked[] = array( $context, $ids );
				return StampedKeepTest::$table;
			}

			public function keep( string $context, string $column, array $values ): void {
				StampedKeepTest::$kept[] = array( $context, $column, $values );
			}

			public function clear( int ...$ids ): void {}
		};
	}

	/**
	 * The keep, over this test's cache.
	 */
	private function keep(): StampedKeep {
		return new StampedKeep(
			$this->facts,
			fn( string $key ): mixed => $this->cache[ $key ] ?? false,
			function ( string $key, array $entry ): void {
				$this->held[] = array( $key, $entry );
			}
		);
	}

	/**
	 * A value read back: a string, or null where it is none.
	 *
	 * @param array<int, mixed> $fresh The shop's answers, by ID.
	 * @return array<int, string>
	 */
	private function of( string $context, array $stamps, array $fresh = array() ): array {
		return $this->keep()->of(
			'look',
			$context,
			$stamps,
			static fn( mixed $kept ): ?string => is_array( $kept ) && is_string( $kept['v'] ?? null ) ? $kept['v'] : null,
			function ( array $ids ) use ( $fresh ): array {
				$this->fresh[] = $ids;
				return $fresh;
			}
		);
	}

	public function test_the_object_caches_value_is_used_while_its_stamp_holds_and_nothing_else_is_asked(): void {
		$this->cache['look_5'] = array(
			'stamp' => 's5',
			'looks' => array( 'eur' => array( 'v' => 'cached' ) ),
		);

		$this->cache['look_6'] = array(
			'stamp' => 's6',
			'looks' => array( 'eur' => array( 'v' => 'six' ) ),
		);

		self::assertSame(
			array(
				5 => 'cached',
				6 => 'six',
			),
			$this->of( 'eur', array( 5 => 's5', 6 => 's6' ) )
		);
		self::assertSame( array(), self::$asked, 'no table read' );
		self::assertSame( array(), $this->fresh, 'no shop read' );
		self::assertSame( array(), $this->held );
		self::assertSame( array(), self::$kept );
	}

	public function test_a_stale_stamp_or_a_broken_entry_goes_to_the_table_whose_value_is_put_in_the_cache_first(): void {
		$this->cache['look_5'] = array(
			'stamp' => 'old',
			'looks' => array( 'eur' => array( 'v' => 'stale' ) ),
		);
		$this->cache['look_6'] = array(
			'stamp' => 's6',
			'looks' => 'broken',
		);
		$this->cache['look_7'] = array(
			'stamp' => 's7',
			'looks' => array(
				'eur' => array( 'v' => 1 ),
				'usd' => array( 'v' => 'dollars' ),
			),
		);
		self::$table = array(
			5 => array(
				'look' => array(
					'stamp' => 's5',
					'look'  => array( 'v' => 'tabled' ),
				),
				'card' => null,
			),
			6 => array(
				'look' => array(
					'stamp' => 'old',
					'look'  => array( 'v' => 'stale' ),
				),
				'card' => null,
			),
			7 => array(
				'look' => array(
					'stamp' => 's7',
					'look'  => array( 'v' => 'seven' ),
				),
				'card' => null,
			),
			8 => array(
				'look' => array(
					'stamp' => 's8',
					'look'  => array( 'v' => 'not asked' ),
				),
				'card' => null,
			),
			9 => array(
				'look' => 'broken',
				'card' => null,
			),
		);

		self::assertSame( array( 5 => 'tabled', 7 => 'seven' ), $this->of( 'eur', array( 5 => 's5', 6 => 's6', 7 => 's7', 9 => 's9' ) ) );
		self::assertSame( array( array( 'eur', array( 5, 6, 7, 9 ) ) ), self::$asked );
		self::assertSame( array( array( 6, 9 ) ), $this->fresh, 'only what neither held' );
		self::assertSame(
			array(
				array(
					'look_5',
					array(
						'stamp' => 's5',
						'looks' => array( 'eur' => array( 'v' => 'tabled' ) ),
					),
				),
				array(
					'look_7',
					array(
						'stamp' => 's7',
						'looks' => array(
							'eur' => array( 'v' => 'seven' ),
							'usd' => array( 'v' => 'dollars' ),
						),
					),
				),
			),
			$this->held
		);
	}

	public function test_a_table_entry_with_no_value_of_its_kind_is_none(): void {
		self::$table = array(
			5 => array(
				'look' => array( 'stamp' => 's5' ),
				'card' => null,
			),
		);

		self::assertSame( array(), $this->of( 'eur', array( 5 => 's5' ) ) );
		self::assertSame( array( array( 5 ) ), $this->fresh );
	}

	public function test_what_the_shop_gives_is_kept_in_the_table_and_the_cache_with_the_newest_context_first_and_four_at_most(): void {
		$this->cache['look_5'] = array(
			'stamp' => 's5',
			'looks' => array(
				'a' => array( 'v' => 'A' ),
				'b' => array( 'v' => 'B' ),
				'c' => array( 'v' => 'C' ),
				'd' => array( 'v' => 'D' ),
			),
		);

		$found = $this->of(
			'eur',
			array( 5 => 's5', 6 => 's6' ),
			array(
				5  => array( 'v' => 'five' ),
				6  => array( 'v' => 2 ),
				77 => array( 'v' => 'not asked' ),
			)
		);

		self::assertSame( array( 5 => 'five' ), $found );
		self::assertSame( array( array( 5, 6 ) ), $this->fresh );
		self::assertSame(
			array(
				array(
					'eur',
					'look',
					array(
						5 => array(
							'stamp' => 's5',
							'look'  => array( 'v' => 'five' ),
						),
					),
				),
			),
			self::$kept
		);
		self::assertSame(
			array(
				array(
					'look_5',
					array(
						'stamp' => 's5',
						'looks' => array(
							'eur' => array( 'v' => 'five' ),
							'a'   => array( 'v' => 'A' ),
							'b'   => array( 'v' => 'B' ),
							'c'   => array( 'v' => 'C' ),
						),
					),
				),
			),
			$this->held
		);
	}

	public function test_a_context_held_but_unreadable_is_dropped_and_nothing_read_keeps_nothing(): void {
		$this->cache['look_5'] = array(
			'stamp' => 's5',
			'looks' => array(
				'eur' => array( 'v' => 3 ),
				'usd' => array( 'v' => 'dollars' ),
			),
		);

		self::assertSame( array(), $this->of( 'eur', array( 5 => 's5' ), array( 5 => array( 'v' => null ) ) ) );
		self::assertSame( array(), self::$kept, 'no empty keep' );
		self::assertSame( array(), $this->held );
	}

	public function test_a_shop_answer_for_a_part_the_cache_found_is_not_taken(): void {
		$this->cache['look_5'] = array(
			'stamp' => 's5',
			'looks' => array( 'eur' => array( 'v' => 'cached' ) ),
		);

		self::assertSame(
			array(
				5 => 'cached',
				6 => 'six',
			),
			$this->of(
				'eur',
				array( 5 => 's5', 6 => 's6' ),
				array(
					5 => array( 'v' => 'again' ),
					6 => array( 'v' => 'six' ),
				)
			)
		);
		self::assertSame( array( array( 6 ) ), $this->fresh );
		self::assertSame( array( 6 ), array_keys( self::$kept[0][2] ?? array() ) );
	}
}
