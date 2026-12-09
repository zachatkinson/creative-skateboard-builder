<?php
/**
 * The parts' photos read for the 3D view in the index job.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Service\PartPhotos;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakePartColours;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeWheelFaces;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeWheelPacks;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPartSlotKits;
use PHPUnit\Framework\TestCase;

/**
 * The 1.8.0 audit (D-2012): the 3D view's colours and faces were read from the parts' photos inside the shopper's
 * request. The index job reads them, each by what the kits offer the part as.
 */
final class PartPhotosTest extends TestCase {

	public function test_each_part_has_its_photo_read_as_the_slots_that_offer_it_draw_it(): void {
		$kits = new InMemoryKits();
		$kits->add( 77, Shop::kit(), Shop::parts() );
		$kits->add( 78, Shop::kit(), Shop::parts() );
		$kits->slotsOf = array(
			1 => array( SlotKey::WHEELS ),
			2 => array( SlotKey::TRUCKS ),
			3 => array( SlotKey::BEARINGS ),
			4 => array( SlotKey::HARDWARE ),
			5 => array( SlotKey::DECK, SlotKey::GRIP, SlotKey::RISERS, SlotKey::SPACERS ),
			6 => array( SlotKey::WHEELS, SlotKey::TRUCKS ),
		);
		$colours = new FakePartColours();
		$faces   = new FakeWheelFaces();
		$packs   = new FakeWheelPacks();
		( new PartPhotos( $kits, $colours, $faces, $packs ) )->warm( 1, 2, 3, 4, 5, 6, 7 );
		self::assertSame( array( 1, 6 ), $faces->asked, 'a wheel\'s face' );
		self::assertSame( array( 1, 6 ), $packs->asked, 'and a pack\'s' );
		self::assertSame( array( 2, 3, 4, 6 ), $colours->asked, 'trucks, bearings and hardware, coloured' );
		self::assertCount( 7, $kits->slotsAsked );
		self::assertCount( 2, $kits->slotsAsked[0], 'each part against every kit' );
	}

	public function test_no_part_reads_nothing(): void {
		$colours = new FakePartColours();
		$faces   = new FakeWheelFaces();
		$packs   = new FakeWheelPacks();
		( new PartPhotos( new InMemoryKits(), $colours, $faces, $packs ) )->warm();
		self::assertSame( array(), array( ...$colours->asked, ...$faces->asked, ...$packs->asked ) );
	}

	// The 1.9.0 audit's ALL-A2-3: each part's slots were asked a part at a time, a product read each, through every
	// index batch. Kits that answer for many are asked once for the batch (D-1774).
	public function test_a_batch_asks_the_kits_for_its_parts_slots_once(): void {
		$own = new InMemoryKits();
		$own->add( 77, Shop::kit(), Shop::parts() );
		$kits        = new InMemoryPartSlotKits( $own );
		$kits->slots = array(
			1 => array( SlotKey::WHEELS ),
			2 => array( SlotKey::TRUCKS ),
		);
		$colours = new FakePartColours();
		$faces   = new FakeWheelFaces();
		$packs   = new FakeWheelPacks();
		( new PartPhotos( $kits, $colours, $faces, $packs ) )->warm( 1, 2, 3 );
		self::assertSame( array( array( 'slotsOfEach', array( array( 1, 2, 3 ), 1 ) ) ), $kits->calls, 'once, for the three' );
		self::assertSame( array(), $own->slotsAsked, 'never a part at a time' );
		self::assertSame( array( 1 ), $faces->asked );
		self::assertSame( array( 2 ), $colours->asked );
	}
}
