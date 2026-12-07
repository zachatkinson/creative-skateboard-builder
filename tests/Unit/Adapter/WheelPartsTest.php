<?php
/**
 * The parts a kit takes as wheels.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Adapter;

use CreativeBranding\SkateboardBuilder\Adapter\WheelParts;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPartSlotKits;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2141): a part a kit's wheels slot takes, every part asked at once where the kits can.
 */
#[CoversClass( WheelParts::class )]
final class WheelPartsTest extends TestCase {

	public function test_the_parts_a_kit_takes_as_wheels_asked_one_at_a_time_of_kits_that_cannot_answer_for_all(): void {
		$kits = new InMemoryKits();
		$kits->add( 3, KitDocuments::kit(), array() );
		$kits->add( 4, KitDocuments::kit(), array() );
		$kits->slotsOf = array(
			11 => array( 'deck', 'wheels' ),
			12 => array( 'deck' ),
			13 => array( 'wheels' ),
		);

		self::assertSame( array( 11, 13 ), WheelParts::of( array( 11, 12, 13, 14 ), $kits ) );
		self::assertCount( 4, $kits->slotsAsked );
		self::assertSame( array( 2, 2, 2, 2 ), array_map( 'count', $kits->slotsAsked ), 'every kit' );
	}

	public function test_kits_that_answer_for_every_part_are_asked_once(): void {
		$kits = new InMemoryKits();
		$kits->add( 3, KitDocuments::kit(), array() );
		$each        = new InMemoryPartSlotKits( $kits );
		$each->slots = array(
			12 => array( 'wheels' ),
			11 => array( 'trucks' ),
		);

		self::assertSame( array( 12 ), WheelParts::of( array( 11, 12, 14 ), $each ) );
		self::assertSame( array( array( 'slotsOfEach', array( array( 11, 12, 14 ), 1 ) ) ), $each->calls );
		self::assertSame( array(), $kits->slotsAsked );
	}

	public function test_the_kits_named_alone_are_asked_d_2193(): void {
		$kits = new InMemoryKits();
		$kits->add( 3, KitDocuments::kit(), array() );
		$kits->add( 4, KitDocuments::kit(), array() );
		$kits->slotsOf = array(
			11 => array( 'wheels' ),
			12 => array( 'deck' ),
		);
		$one           = KitDocuments::kit();

		self::assertSame( array( 11 ), WheelParts::taken( array( 11, 12 ), $kits, $one ) );
		self::assertSame( array( array( $one ), array( $one ) ), $kits->slotsAsked, 'the one kit, a part at a time' );
		self::assertSame( 0, $kits->read, 'the shop\'s kits not read' );

		$each        = new InMemoryPartSlotKits( $kits );
		$each->slots = array( 12 => array( 'wheels' ) );
		self::assertSame( array( 12 ), WheelParts::taken( array( 11, 12 ), $each, $one ) );
		self::assertSame( array( array( 'slotsOfEach', array( array( 11, 12 ), 1 ) ) ), $each->calls );
	}

	public function test_no_part_reads_no_kit(): void {
		$kits = new InMemoryKits();

		self::assertSame( array(), WheelParts::of( array(), $kits ) );
		self::assertSame( 0, $kits->read );
	}
}
