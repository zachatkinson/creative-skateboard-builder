<?php
/**
 * Where a slot's size is measured to another pick's.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Fit;

use CreativeBranding\SkateboardBuilder\Domain\Fit\SizeTarget;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Parts;
use PHPUnit\Framework\TestCase;

/**
 * The 1.9.0 release audit's COH-A17 (D-2336): the closest part and the size picker each kept the truck's target.
 */
final class SizeTargetTest extends TestCase {

	public function test_a_truck_is_measured_to_the_decks_width_and_no_other_slot_to_a_pick(): void {
		$build = Parts::picks(
			array(
				SlotKey::DECK   => Parts::of( array( 'deck_width' => '8.25', 'deck_length' => '32' ), 101 ),
				SlotKey::WHEELS => Parts::of( array( 'wheel_diameter' => '54' ), 303 ),
			)
		);
		self::assertEquals( Measure::inches( 82500 ), SizeTarget::of( SlotKey::TRUCKS, $build ) );
		self::assertNull( SizeTarget::of( SlotKey::WHEELS, $build ) );
		self::assertNull( SizeTarget::of( SlotKey::DECK, $build ) );
		self::assertNull( SizeTarget::of( SlotKey::TRUCKS, Parts::picks( array() ) ), 'no deck yet' );
	}
}
