<?php
/**
 * The parts the Catalogue check's form picked to offer again.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Check;

use CreativeBranding\SkateboardBuilder\Admin\Check\PickedParts;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2141): what Offer reads of the form before it asks WordPress which parts the user may edit, which OfferTest
 * runs in wp-env.
 */
#[CoversClass( PickedParts::class )]
final class PickedPartsTest extends TestCase {

	public function test_each_part_is_a_posts_id_once_in_the_order_picked(): void {
		self::assertSame(
			array(
				'ids'  => array( 12, 7, 30 ),
				'left' => 0,
			),
			PickedParts::of( array( '12', 7, '12', '007', '0', '-3', 'x', array( 5 ), '30' ), 10 )
		);
	}

	public function test_a_press_offers_at_most_its_share_and_counts_the_rest(): void {
		self::assertSame(
			array(
				'ids'  => array( 1, 2 ),
				'left' => 1,
			),
			PickedParts::of( array( '1', '2', '3' ), 2 )
		);
		self::assertSame( 0, PickedParts::of( array( '1', '2' ), 2 )['left'] );
	}

	public function test_nothing_sent_picks_nothing(): void {
		$none = array(
			'ids'  => array(),
			'left' => 0,
		);
		self::assertSame( $none, PickedParts::of( null, 100 ) );
		self::assertSame( $none, PickedParts::of( '12', 100 ) );
	}
}
