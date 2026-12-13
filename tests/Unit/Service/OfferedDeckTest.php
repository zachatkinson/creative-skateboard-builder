<?php
/**
 * OfferedDeck.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Service\OfferedDeck;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Parts;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeMoney;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryShopSettings;
use PHPUnit\Framework\TestCase;

/**
 * The release audit's PERF-4 (D-3055): one deck read as a kit's deck step offers it, with no other slot's parts read:
 * the part and its kit, or null where the kit is gone, the part is no deck of its deck step's, the shop no longer
 * sells it, or the shop's builds can't be priced.
 */
final class OfferedDeckTest extends TestCase {

	private const int KIT = 7;

	private const int DECK = 101;

	private const int TRUCKS = 201;

	private InMemoryKits $kits;

	private FakeMoney $money;

	protected function setUp(): void {
		$this->kits  = new InMemoryKits();
		$this->money = new FakeMoney();
		$this->kits->add(
			self::KIT,
			KitDocuments::kit(),
			array(
				'deck'   => array( Parts::of( array( 'deck_width' => '8.5', 'deck_length' => '32' ), self::DECK ) ),
				'trucks' => array( Parts::of( array( 'axle_width' => '8.5' ), self::TRUCKS ) ),
			)
		);
	}

	private function deck(): OfferedDeck {
		return new OfferedDeck( $this->kits, new InMemoryShopSettings(), $this->money );
	}

	public function test_a_deck_of_the_kits_deck_step_is_answered_with_its_kit_and_nothing_else_is_read(): void {
		$found = $this->deck()->of( self::KIT, self::DECK );
		self::assertNotNull( $found );
		self::assertSame( self::DECK, $found[0]->id );
		self::assertSame( $this->kits->kit( self::KIT ), $found[1] );
		self::assertSame( array( self::DECK ), $this->kits->picked );
		self::assertSame( 1, $this->kits->readings, 'the shop read once, for the one part' );
		self::assertSame( 0, $this->kits->offered, 'no slot\'s parts' );
	}

	public function test_a_part_that_is_no_deck_of_the_step_or_is_gone_is_none(): void {
		self::assertNull( $this->deck()->of( self::KIT, self::TRUCKS ), 'another slot\'s part' );
		self::assertNull( $this->deck()->of( self::KIT, 999 ), 'not the shop\'s' );
		$this->kits->now[ self::DECK ] = false;
		self::assertNull( $this->deck()->of( self::KIT, self::DECK ), 'gone from the shop since it was kept' );
	}

	public function test_a_kit_that_is_gone_is_none_and_reads_no_part(): void {
		self::assertNull( $this->deck()->of( 8, self::DECK ) );
		self::assertSame( 0, $this->kits->readings );
	}

	public function test_a_shop_whose_builds_cannot_be_priced_is_none_and_reads_no_part(): void {
		$this->money->decimals = 9;
		self::assertNull( $this->deck()->of( self::KIT, self::DECK ) );
		self::assertSame( 0, $this->kits->readings );
	}
}
