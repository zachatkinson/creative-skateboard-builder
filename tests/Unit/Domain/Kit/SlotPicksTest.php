<?php
/**
 * A build's picks, each with its slot.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Kit;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotPicks;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Slots;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use PHPUnit\Framework\TestCase;

/**
 * C-112 (D-1353): what `Kits::picked()` is asked, written once.
 */
final class SlotPicksTest extends TestCase {

	public function test_each_pick_of_a_slot_goes_with_its_slot_in_the_picks_order_and_another_key_is_left_out(): void {
		$slots = Slots::fromDocument( KitDocuments::slots() );
		$asked = SlotPicks::asked(
			$slots,
			array(
				SlotKey::WHEELS => 12,
				'cupholder'     => 99,
				SlotKey::DECK   => 10,
			)
		);
		self::assertSame( array( SlotKey::WHEELS, SlotKey::DECK ), array_keys( $asked ) );
		self::assertSame( array( $slots->get( SlotKey::WHEELS ), 12 ), $asked[ SlotKey::WHEELS ] );
		self::assertSame( array( $slots->get( SlotKey::DECK ), 10 ), $asked[ SlotKey::DECK ] );
		self::assertSame( array(), SlotPicks::asked( $slots, array() ) );
	}
}
