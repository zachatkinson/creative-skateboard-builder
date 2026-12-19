<?php
/**
 * What the shop said of a build's parts, held while a page reads many builds.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Adapter;

use CreativeBranding\SkateboardBuilder\Adapter\HeldFacts;
use CreativeBranding\SkateboardBuilder\Port\PartFact;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * D-3745: while work is held an ID is read from the shop once, and outside it every call reads the shop (issue #26).
 */
#[CoversClass( HeldFacts::class )]
final class HeldFactsTest extends TestCase {

	/**
	 * A fact for one ID.
	 *
	 * @param int $id The ID.
	 */
	private static function fact( int $id ): PartFact {
		return new PartFact( $id, 0, true, 'brand', 100 + $id, true, null, array(), array(), 1_800_000_000 );
	}

	/**
	 * A shop that says a fact for each ID and keeps what it was asked.
	 *
	 * @param list<list<int>> $asked Filled as it is asked, one entry a call.
	 * @return \Closure(list<int>): array<int, PartFact>
	 */
	private static function shop( array &$asked ): \Closure {
		return static function ( array $ids ) use ( &$asked ): array {
			$asked[] = $ids;
			$said    = array();
			foreach ( $ids as $id ) {
				$said[ $id ] = self::fact( $id );
			}
			return $said;
		};
	}

	public function test_outside_held_work_every_call_reads_the_shop(): void {
		$asked = array();
		$held  = new HeldFacts();
		$held->of( array( 1, 2 ), self::shop( $asked ) );
		$held->of( array( 1, 2 ), self::shop( $asked ) );
		self::assertSame( array( array( 1, 2 ), array( 1, 2 ) ), $asked );
	}

	public function test_held_work_reads_an_id_once_and_asks_only_for_what_is_missing(): void {
		$asked = array();
		$held  = new HeldFacts();
		$held->hold();
		$first = $held->of( array( 1, 2 ), self::shop( $asked ) );
		$again = $held->of( array( 2, 3 ), self::shop( $asked ) );
		$third = $held->of( array( 1, 2, 3 ), self::shop( $asked ) );
		self::assertSame( array( array( 1, 2 ), array( 3 ) ), $asked, 'each ID asked once' );
		self::assertSame( array( 1, 2 ), array_keys( $first ) );
		self::assertSame( array( 2, 3 ), array_keys( $again ), 'only the IDs asked for, not all that were said' );
		self::assertSame( array( 1, 2, 3 ), array_keys( $third ) );
		self::assertSame( 102, $third[2]->price );
	}

	public function test_an_id_the_shop_does_not_say_is_asked_again(): void {
		$asked = array();
		$held  = new HeldFacts();
		$held->hold();
		$none = static function ( array $ids ) use ( &$asked ): array {
			$asked[] = $ids;
			return array();
		};
		self::assertSame( array(), $held->of( array( 9 ), $none ) );
		self::assertSame( array(), $held->of( array( 9 ), $none ) );
		self::assertSame( array( array( 9 ), array( 9 ) ), $asked );
	}

	public function test_nothing_is_asked_when_every_id_is_held(): void {
		$asked = array();
		$held  = new HeldFacts();
		$held->hold();
		$held->of( array( 1 ), self::shop( $asked ) );
		$held->of( array( 1 ), static fn( array $ids ): array => self::fail( 'asked for ' . implode( ',', $ids ) ) );
		self::assertCount( 1, $asked );
	}

	public function test_drop_forgets_what_was_said_and_goes_on_holding(): void {
		$asked = array();
		$held  = new HeldFacts();
		$held->hold();
		$held->of( array( 1 ), self::shop( $asked ) );
		$held->drop();
		$held->of( array( 1 ), self::shop( $asked ) );
		$held->of( array( 1 ), self::shop( $asked ) );
		self::assertSame( array( array( 1 ), array( 1 ) ), $asked );
	}

	public function test_drop_outside_held_work_starts_nothing(): void {
		$asked = array();
		$held  = new HeldFacts();
		$held->drop();
		$held->of( array( 1 ), self::shop( $asked ) );
		$held->of( array( 1 ), self::shop( $asked ) );
		self::assertCount( 2, $asked );
	}

	public function test_release_lets_go_and_stops_holding(): void {
		$asked = array();
		$held  = new HeldFacts();
		$held->hold();
		$held->of( array( 1 ), self::shop( $asked ) );
		$held->release();
		$held->of( array( 1 ), self::shop( $asked ) );
		$held->of( array( 1 ), self::shop( $asked ) );
		self::assertCount( 3, $asked );
	}
}
