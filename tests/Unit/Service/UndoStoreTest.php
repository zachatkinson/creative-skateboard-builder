<?php
/**
 * UndoStore.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Domain\Saved\KeptBuild;
use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedBuild;
use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedPrices;
use CreativeBranding\SkateboardBuilder\Service\BuildState;
use CreativeBranding\SkateboardBuilder\Service\SavedBuilds;
use CreativeBranding\SkateboardBuilder\Service\UndoStore;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\CountingUuids;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeMoney;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemorySavedBuilds;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryShopSettings;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryShopperSession;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;

/**
 * The 1.6.0 audit's S3-9 and the cohesion review's C-78 (D-1128): Undo's rules, out of the hook class. A build just
 * deleted is offered once, on the next view of My builds, for 15 minutes from the Delete, to the customer who
 * deleted it, and not after an erasure.
 */
final class UndoStoreTest extends TestCase {

	private const int ANA = 7;

	private const int BEN = 8;

	private InMemoryShopperSession $session;

	private FakeClock $clock;

	private InMemorySavedBuilds $store;

	private UndoStore $undo;

	protected function setUp(): void {
		$this->session = new InMemoryShopperSession();
		$this->clock   = new FakeClock();
		$this->store   = new InMemorySavedBuilds();
		$saved         = new SavedBuilds( $this->store, new BuildState( new InMemoryKits(), new InMemoryShopSettings(), new FakeLogger(), new FakeMoney() ), new CountingUuids(), $this->clock, new FakeLogger() );
		$this->undo    = new UndoStore( $this->session, $this->clock, static fn(): SavedBuilds => $saved );
	}

	private static function build( int $user = self::ANA ): SavedBuild {
		$at = new DateTimeImmutable( '2026-11-01 12:00:00', new DateTimeZone( 'UTC' ) );
		return new SavedBuild( '6f1c2b8e-1d5a-4c3b-9e7f-0a1b2c3d4e5f', $user, 9, array( 'deck' => 101 ), true, 'Mine', $at, $at, new SavedPrices( 'CAD', array( 'deck' => 6000 ), 6000 ) );
	}

	public function test_a_deleted_build_is_offered_once_to_its_customer_then_forgotten(): void {
		self::assertNull( $this->undo->offer( self::ANA ), 'nothing kept' );
		self::assertSame( 0, $this->session->writes, 'and the session is not written for it' );
		$this->undo->keep( self::build() );
		self::assertNull( $this->undo->offer( self::BEN ), 'another customer is offered nothing' );
		self::assertSame( array(), $this->session->kept, 'and the copy goes' );

		$this->undo->keep( self::build() );
		$offered = $this->undo->offer( self::ANA );
		self::assertNotNull( $offered );
		self::assertSame( KeptBuild::write( self::build() ), KeptBuild::write( $offered ), 'the build whole, prices and times included' );
		self::assertNotNull( $this->undo->take( self::ANA, self::build()->uuid ), 'Undo still finds it after the offer' );
		self::assertNull( $this->undo->offer( self::ANA ), 'the next view offers nothing' );
		self::assertSame( array(), $this->session->kept );
	}

	public function test_undo_takes_only_the_build_it_kept_for_its_customer(): void {
		$this->undo->keep( self::build() );
		self::assertNull( $this->undo->take( self::BEN, self::build()->uuid ), 'another customer' );
		self::assertNull( $this->undo->take( self::ANA, '0a1b2c3d-1d5a-4c3b-9e7f-6f1c2b8e4e5f' ), 'another build' );
		self::assertNotNull( $this->undo->take( self::ANA, self::build()->uuid ) );
		$this->undo->drop();
		self::assertNull( $this->undo->take( self::ANA, self::build()->uuid ), 'dropped' );
	}

	public function test_undo_ends_fifteen_minutes_after_the_delete(): void {
		$this->undo->keep( self::build() );
		$this->clock->advance( 15 * 60 );
		self::assertNotNull( $this->undo->take( self::ANA, self::build()->uuid ), 'at fifteen minutes to the second' );
		$this->clock->advance( 1 );
		self::assertNull( $this->undo->take( self::ANA, self::build()->uuid ), 'a second past' );
		self::assertSame( array(), $this->session->kept, 'and the copy goes as it is read' );
	}

	public function test_a_customer_erased_since_the_delete_is_offered_nothing(): void {
		$this->undo->keep( self::build() );
		$this->store->markErased( self::ANA, $this->clock->now()->getTimestamp() );
		self::assertNull( $this->undo->offer( self::ANA ) );
		self::assertSame( array(), $this->session->kept );
	}

	public function test_a_copy_that_does_not_read_is_dropped_not_kept(): void {
		$this->undo->keep( self::build() );
		$kept = $this->session->kept[ UndoStore::KEY ];
		self::assertIsArray( $kept );
		self::assertSame( KeptBuild::write( self::build() ) + array( 'shown' => false, 'deleted' => $this->clock->now()->getTimestamp() ), $kept, 'kept as 1.6.0 kept it, so a copy from before the update still reads' );
		$this->session->kept[ UndoStore::KEY ] = array( 'created' => 'yesterday' ) + $kept;
		self::assertNull( $this->undo->take( self::ANA, self::build()->uuid ) );
		self::assertSame( array(), $this->session->kept, 'an unparsed time drops the copy (S3-9)' );

		$this->session->kept[ UndoStore::KEY ] = array( 'deleted' => '1800000000' ) + $kept;
		self::assertNull( $this->undo->offer( self::ANA ), 'a copy whose time does not read' );
		self::assertSame( array(), $this->session->kept );

		$this->session->kept[ UndoStore::KEY ] = array( 'uuid' => self::build()->uuid );
		self::assertNull( $this->undo->offer( self::ANA ), 'a copy from before 1.0.0 has no time' );
		self::assertSame( array(), $this->session->kept );
	}
}
