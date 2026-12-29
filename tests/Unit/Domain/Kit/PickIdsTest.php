<?php
/**
 * A build's picks as their parts' IDs, in the kit's step order.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Kit;

use CreativeBranding\SkateboardBuilder\Domain\Kit\PickIds;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Picks;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Builds;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 whole read's DOM-12: a saved build's kept picks and a ready build's picks turned picks into IDs by slot,
 * in step order, each by hand.
 */
final class PickIdsTest extends TestCase {

	public function test_the_ids_follow_the_kits_steps_and_leave_an_empty_slot_out(): void {
		$kit   = KitDocuments::kit();
		$picks = Picks::none()->with( 'grip', Builds::grip( '9', 710 ) )->with( 'wheels', Builds::wheel( '54', 310 ) )->with( 'deck', Builds::deck( '8.0', 110 ) );
		$order = array_values( array_intersect( $kit->slots->keys(), array( 'deck', 'wheels', 'grip' ) ) );
		self::assertSame( array( 'deck', 'wheels', 'grip' ), $order, 'the usual kit puts the deck, then the wheels, then the grip' );
		self::assertSame(
			array(
				'deck'   => 110,
				'wheels' => 310,
				'grip'   => 710,
			),
			PickIds::of( $kit, $picks )
		);
		self::assertSame( array(), PickIds::of( $kit, Picks::none() ) );
	}

	public function test_a_slot_the_kit_does_not_have_is_left_out(): void {
		$kit = KitDocuments::kit();
		self::assertNotContains( 'stickers', $kit->slots->keys() );
		self::assertSame( array( 'deck' => 110 ), PickIds::of( $kit, Picks::none()->with( 'stickers', Builds::grip( '9', 900 ) )->with( 'deck', Builds::deck( '8.0', 110 ) ) ) );
	}

	public function test_no_other_class_walks_the_slots_into_ids(): void {
		self::assertSame( array( 'Domain/Kit/PickIds.php' ), SourceCode::matching( '/\$\w+\[\s*\$\w+\s*\]\s*=\s*\$part->id;/' ) );
	}
}
