<?php
/**
 * The kits a page of builds reads, held while it reads them.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Adapter;

use CreativeBranding\SkateboardBuilder\Adapter\HeldKits;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * D-3745: while work is held a kit is read once and whether it is public is worked out once; outside it every call reads.
 */
#[CoversClass( HeldKits::class )]
final class HeldKitsTest extends TestCase {

	/**
	 * Kits that count how often each is read, and a public check that counts too.
	 *
	 * @param list<int> $read   Filled with each ID a kit was read for.
	 * @param list<int> $public Filled with each ID asked whether it is public.
	 * @param Kit|null  $kit    What the shop reads for ID 1; other IDs read none.
	 */
	private static function held( array &$read, array &$public, ?Kit $kit ): HeldKits {
		return new HeldKits(
			static function ( int $id ) use ( &$read, $kit ): ?Kit {
				$read[] = $id;
				return 1 === $id ? $kit : null;
			},
			static function ( int $id ) use ( &$public ): bool {
				$public[] = $id;
				return 1 === $id;
			}
		);
	}

	private static function kit(): Kit {
		return ( new \ReflectionClass( Kit::class ) )->newInstanceWithoutConstructor();
	}

	public function test_outside_held_work_every_call_reads(): void {
		$read   = array();
		$public = array();
		$kit    = self::kit();
		$held   = self::held( $read, $public, $kit );
		self::assertSame( $kit, $held->kit( 1 ) );
		self::assertSame( $kit, $held->kit( 1 ) );
		self::assertTrue( $held->isPublic( 1 ) );
		self::assertTrue( $held->isPublic( 1 ) );
		self::assertSame( array( 1, 1 ), $read );
		self::assertSame( array( 1, 1 ), $public );
	}

	public function test_held_work_reads_a_kit_and_its_publicity_once(): void {
		$read   = array();
		$public = array();
		$kit    = self::kit();
		$held   = self::held( $read, $public, $kit );
		self::assertTrue( $held->hold() );
		self::assertSame( $kit, $held->kit( 1 ) );
		self::assertSame( $kit, $held->kit( 1 ) );
		self::assertTrue( $held->isPublic( 1 ) );
		self::assertTrue( $held->isPublic( 1 ) );
		self::assertSame( array( 1 ), $read );
		self::assertSame( array( 1 ), $public );
	}

	public function test_a_kit_that_does_not_read_and_a_kit_that_is_not_public_are_held_too(): void {
		$read   = array();
		$public = array();
		$held   = self::held( $read, $public, self::kit() );
		$held->hold();
		self::assertNull( $held->kit( 2 ) );
		self::assertNull( $held->kit( 2 ) );
		self::assertFalse( $held->isPublic( 2 ) );
		self::assertFalse( $held->isPublic( 2 ) );
		self::assertSame( array( 2 ), $read, 'a kit that is none is held as none' );
		self::assertSame( array( 2 ), $public, 'an answer of false is held' );
	}

	public function test_held_work_started_inside_held_work_does_not_start_again(): void {
		$read   = array();
		$public = array();
		$held   = self::held( $read, $public, self::kit() );
		self::assertTrue( $held->hold() );
		$held->kit( 1 );
		self::assertFalse( $held->hold(), 'the work that began holding releases it' );
		$held->kit( 1 );
		self::assertSame( array( 1 ), $read, 'what was read is not let go by the second start' );
	}

	public function test_release_lets_go_and_stops_holding(): void {
		$read   = array();
		$public = array();
		$held   = self::held( $read, $public, self::kit() );
		$held->hold();
		$held->kit( 1 );
		$held->isPublic( 1 );
		$held->release();
		$held->kit( 1 );
		$held->kit( 1 );
		$held->isPublic( 1 );
		$held->isPublic( 1 );
		self::assertSame( array( 1, 1, 1 ), $read );
		self::assertSame( array( 1, 1, 1 ), $public );
		self::assertTrue( $held->hold(), 'and it can hold again' );
		$held->kit( 1 );
		$held->kit( 1 );
		self::assertSame( array( 1, 1, 1, 1 ), $read );
	}
}
