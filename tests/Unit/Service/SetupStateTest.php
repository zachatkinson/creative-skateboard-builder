<?php
/**
 * SetupState: the one read of the shop's setup.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Port\CheckRuns;
use CreativeBranding\SkateboardBuilder\Port\GraphicDecks;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\ShopStanding;
use CreativeBranding\SkateboardBuilder\Service\CatalogueCheck;
use CreativeBranding\SkateboardBuilder\Service\SetupState;
use PHPUnit\Framework\TestCase;

/**
 * #391 (D-4065, D-4066, D-4071): the Overview's list and WooCommerce Home's task read the same facts.
 */
final class SetupStateTest extends TestCase {

	/**
	 * A state over these answers.
	 *
	 * @param list<int>                                                         $kits    The kits.
	 * @param list<int>                                                         $public  The public ones.
	 * @param list<int>                                                         $offered The ones that offer a graphic.
	 * @param array{ran: int, findings: list<array<mixed>>, fresh: bool}|null $last    The check's last run.
	 * @param int                                                               $decks   Decks that take a graphic.
	 * @param bool                                                              $lead    Whether the lead time is saved.
	 */
	private function state( array $kits, array $public, array $offered, ?array $last, int $decks, bool $lead ): SetupState {
		$port = $this->createMock( Kits::class );
		$port->expects( self::once() )->method( 'ids' )->willReturn( $kits );
		$port->method( 'isPublic' )->willReturnCallback( static fn( int $kit ): bool => in_array( $kit, $public, true ) );
		$graphic = self::createStub( GraphicDecks::class );
		$graphic->method( 'offered' )->willReturnCallback( static fn( int $kit ): bool => in_array( $kit, $offered, true ) );
		$runs = self::createStub( CheckRuns::class );
		$runs->method( 'last' )->willReturn( $last );
		$standing = self::createStub( ShopStanding::class );
		$standing->method( 'decks' )->willReturn( $decks );
		$standing->method( 'lead' )->willReturn( $lead );
		return new SetupState( $port, $graphic, $runs, $standing );
	}

	public function test_a_shop_with_nothing_set_up_has_every_fact_false_and_is_not_done(): void {
		$state = $this->state( array(), array(), array(), null, 0, false );
		$facts = $state->facts();
		self::assertSame( array( false, false, false, false, false, false, false, false ), array( $facts->kit, $facts->checked, $facts->emptySlot, $facts->fresh, $facts->offered, $facts->decks, $facts->lead, $facts->shown ) );
		self::assertFalse( $state->done() );
		self::assertSame( $facts, $state->facts(), 'read once' );
	}

	public function test_each_fact_is_read_from_its_port_and_every_step_done_is_done(): void {
		$state = $this->state( array( 4, 9 ), array( 9 ), array( 4 ), array( 'ran' => 1, 'findings' => array( array( 'code' => 'missing_spec' ) ), 'fresh' => true ), 2, true );
		$facts = $state->facts();
		self::assertSame( array( true, true, false, true, true, true, true, true ), array( $facts->kit, $facts->checked, $facts->emptySlot, $facts->fresh, $facts->offered, $facts->decks, $facts->lead, $facts->shown ) );
		self::assertTrue( $state->done() );
	}

	public function test_an_empty_slot_a_stale_run_or_no_public_kit_leaves_it_undone(): void {
		$empty = $this->state( array( 4 ), array( 4 ), array(), array( 'ran' => 1, 'findings' => array( array( 'code' => 'x' ), array( 'code' => CatalogueCheck::SLOT_EMPTY ) ), 'fresh' => true ), 0, false );
		self::assertTrue( $empty->facts()->emptySlot );
		self::assertFalse( $empty->facts()->offered );
		self::assertFalse( $empty->done() );
		$stale = $this->state( array( 4 ), array( 4 ), array(), array( 'ran' => 1, 'findings' => array( array() ), 'fresh' => false ), 0, false );
		self::assertFalse( $stale->facts()->fresh );
		self::assertFalse( $stale->facts()->emptySlot );
		self::assertFalse( $stale->done() );
		self::assertFalse( $this->state( array( 4 ), array(), array(), array( 'ran' => 1, 'findings' => array(), 'fresh' => true ), 0, false )->done() );
		self::assertTrue( $this->state( array( 4 ), array( 4 ), array(), array( 'ran' => 1, 'findings' => array(), 'fresh' => true ), 0, false )->done(), 'no kit offers a graphic: decks and lead are not asked' );
	}

	// The 1.14.0 audit's ADM-106: whether the list is hidden is the setup's, read and written through its port.
	public function test_the_list_hidden_is_the_setups_through_the_shops_standing(): void {
		$standing = $this->createMock( ShopStanding::class );
		$standing->expects( self::once() )->method( 'hidden' )->willReturn( true );
		$written = array();
		$standing->expects( self::exactly( 2 ) )->method( 'hide' )->willReturnCallback(
			static function ( bool $hidden ) use ( &$written ): void {
				$written[] = $hidden;
			}
		);
		$state = new SetupState( self::createStub( Kits::class ), self::createStub( GraphicDecks::class ), self::createStub( CheckRuns::class ), $standing );
		self::assertTrue( $state->hidden() );
		$state->hide( true );
		$state->hide( false );
		self::assertSame( array( true, false ), $written );
	}
}
