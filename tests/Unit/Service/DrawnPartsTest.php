<?php
/**
 * The parts the kits offer in a slot the picture draws.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Service\DrawnParts;
use CreativeBranding\SkateboardBuilder\Service\PartSlotsOf;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Parts;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPartSlotKits;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * The 1.8.0 release audit's TEST-1: the IDs the renditions' update step reads (PERF-7, D-1774), from the kits'
 * slots' sources where the kits can say, and from their offered parts where they can't. Unit tested, so Infection
 * mutates it.
 */
#[CoversClass( DrawnParts::class )]
#[UsesClass( PartSlotsOf::class )]
final class DrawnPartsTest extends TestCase {

	public function test_the_drawn_slots_sources_name_the_ids_once_each_in_order_with_no_part_loaded(): void {
		$inner = new InMemoryKits();
		$inner->add( 1, PartSlotsOfTest::kit(), array() );
		$inner->add( 2, PartSlotsOfTest::kit( true, 11 ), array() );
		$kits        = new InMemoryPartSlotKits( $inner );
		$kits->found = array(
			'10' => array( 9, 3 ),
			'11' => array( 3, 1 ),
			'20' => array( 5 ),
			'30' => array( 8 ),
			'40' => array( 40 ),
			'70' => array( 2 ),
		);

		self::assertSame( array( 1, 2, 3, 5, 8, 9 ), DrawnParts::ids( $kits ), 'deck, trucks, wheels and grip; not risers (40)' );
		self::assertSame( array(), $inner->candidatesAsked, 'no part loaded' );
	}

	public function test_kits_that_cant_say_give_their_offered_parts_in_order(): void {
		$kits = new InMemoryKits();
		$kits->add(
			1,
			PartSlotsOfTest::kit(),
			array(
				'deck'   => array( Parts::of( array(), 9 ), Parts::of( array(), 3 ) ),
				'risers' => array( Parts::of( array(), 40 ) ),
				'grip'   => array( Parts::of( array(), 3 ) ),
			)
		);
		$kits->add( 2, PartSlotsOfTest::kit(), array( 'wheels' => array( Parts::of( array(), 1 ) ) ) );

		self::assertSame( array( 9, 3, 1 ), DrawnParts::of( $kits ), 'each once, in the order offered; risers are not drawn' );
		self::assertSame( array( 1, 3, 9 ), DrawnParts::ids( $kits ) );
	}
}
