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
	 * The IDs a kit was read for.
	 *
	 * @var list<int>
	 */
	private array $read = array();

	/**
	 * The IDs asked whether they are public.
	 *
	 * @var list<int>
	 */
	private array $asked = array();

	private Kit $kit;

	protected function setUp(): void {
		$this->kit = ( new \ReflectionClass( Kit::class ) )->newInstanceWithoutConstructor();
	}

	/**
	 * Kits that count how often each is read, and a public check that counts too: ID 1 reads and is public, others read
	 * none and are not.
	 */
	private function held(): HeldKits {
		return new HeldKits(
			function ( int $id ): ?Kit {
				$this->read[] = $id;
				return 1 === $id ? $this->kit : null;
			},
			function ( int $id ): bool {
				$this->asked[] = $id;
				return 1 === $id;
			}
		);
	}

	/**
	 * Ask twice for kit 1 and whether it is public, and check each answer.
	 *
	 * @param HeldKits $held The kits.
	 */
	private function askedTwice( HeldKits $held ): void {
		self::assertSame( array( $this->kit, $this->kit, true, true ), array( $held->kit( 1 ), $held->kit( 1 ), $held->isPublic( 1 ), $held->isPublic( 1 ) ) );
	}

	public function test_outside_held_work_every_call_reads(): void {
		$this->askedTwice( $this->held() );
		self::assertSame( array( 1, 1 ), $this->read );
		self::assertSame( array( 1, 1 ), $this->asked );
	}

	public function test_held_work_reads_a_kit_and_its_publicity_once(): void {
		$held = $this->held();
		self::assertTrue( $held->hold() );
		$this->askedTwice( $held );
		self::assertSame( array( 1 ), $this->read );
		self::assertSame( array( 1 ), $this->asked );
	}

	public function test_a_kit_that_does_not_read_and_a_kit_that_is_not_public_are_held_too(): void {
		$held = $this->held();
		$held->hold();
		self::assertNull( $held->kit( 2 ) );
		self::assertNull( $held->kit( 2 ) );
		self::assertFalse( $held->isPublic( 2 ) );
		self::assertFalse( $held->isPublic( 2 ) );
		self::assertSame( array( 2 ), $this->read, 'a kit that is none is held as none' );
		self::assertSame( array( 2 ), $this->asked, 'an answer of false is held' );
	}

	public function test_held_work_started_inside_held_work_does_not_start_again(): void {
		$held = $this->held();
		self::assertTrue( $held->hold() );
		$held->kit( 1 );
		self::assertFalse( $held->hold(), 'the work that began holding releases it' );
		$held->kit( 1 );
		self::assertSame( array( 1 ), $this->read, 'what was read is not let go by the second start' );
	}

	public function test_release_lets_go_and_stops_holding(): void {
		$held = $this->held();
		$held->hold();
		$held->kit( 1 );
		$held->isPublic( 1 );
		$held->release();
		$held->kit( 1 );
		$held->kit( 1 );
		$held->isPublic( 1 );
		$held->isPublic( 1 );
		self::assertSame( array( 1, 1, 1 ), $this->read );
		self::assertSame( array( 1, 1, 1 ), $this->asked );
		self::assertTrue( $held->hold(), 'and it can hold again' );
		$held->kit( 1 );
		$held->kit( 1 );
		self::assertSame( array( 1, 1, 1, 1 ), $this->read );
	}
}
