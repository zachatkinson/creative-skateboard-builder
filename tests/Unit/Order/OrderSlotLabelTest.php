<?php
/**
 * The label an order's part is shown under.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Order;

use CreativeBranding\SkateboardBuilder\Order\OrderSlotLabel;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2018): the order's screens and emails name a part by its slot's label now, or the label it was sold under
 * where the kit or the slot is gone.
 */
final class OrderSlotLabelTest extends TestCase {

	public function test_a_slot_the_kit_still_has_is_named_as_it_is_now_and_any_other_as_it_was_sold(): void {
		$kits = new InMemoryKits();
		$kits->add( 900, Shop::kit(), Shop::parts() );
		$kits->add( 0, Shop::kit(), Shop::parts() );
		self::assertSame( 'Trucks', OrderSlotLabel::of( $kits, 900, 'trucks', 'Old trucks' ) );
		self::assertSame( 'Tail', OrderSlotLabel::of( $kits, 900, 'tail', 'Tail' ), 'a slot the kit has no longer' );
		self::assertSame( 'Old trucks', OrderSlotLabel::of( $kits, 901, 'trucks', 'Old trucks' ), 'a kit gone' );
		self::assertSame( 'Old trucks', OrderSlotLabel::of( $kits, 0, 'trucks', 'Old trucks' ), 'no kit is ever asked for 0' );
	}

	public function test_a_translation_plugins_label_is_the_one_shown(): void {
		$kits = new InMemoryKits();
		$kits->add( 900, Shop::kit(), Shop::parts() );
		$GLOBALS['cbuild_test_filters']['cbuild_slot_label'] = static fn( string $label, string $slot, int $kit ): string => $label . ' (' . $slot . ', ' . $kit . ')';
		try {
			self::assertSame( 'Trucks (trucks, 900)', OrderSlotLabel::of( $kits, 900, 'trucks', 'Old trucks' ) );
		} finally {
			unset( $GLOBALS['cbuild_test_filters']['cbuild_slot_label'] );
		}
	}
}
