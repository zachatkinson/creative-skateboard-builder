<?php
/**
 * The layer image a part's kept card holds.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Adapter;

use CreativeBranding\SkateboardBuilder\Adapter\KeptCardLayer;
use PHPUnit\Framework\TestCase;

/**
 * `Adapter\KeptCardLayer`: what the deck step's boards read of a part's kept card in place of building the part
 * again (D-3785).
 */
final class KeptCardLayerTest extends TestCase {

	public function test_a_card_kept_under_the_parts_stamp_gives_its_layer_image_in_any_context(): void {
		self::assertSame( 12, KeptCardLayer::of( array( 'stamp' => 'now', 'cards' => array( 'gb' => array( 'layer' => 12 ) ) ), 'now' ) );
		self::assertSame( 0, KeptCardLayer::of( array( 'stamp' => 'now', 'cards' => array( 'gb' => array( 'layer' => 0 ) ) ), 'now' ), 'none, said as 0' );
		self::assertSame(
			7,
			KeptCardLayer::of(
				array(
					'stamp' => 'now',
					'cards' => array(
						'old'  => 'no card',
						'1.11' => array( 'name' => 'Kept without one' ),
						'odd'  => array( 'layer' => '9' ),
						'gb'   => array( 'layer' => 7 ),
						'us'   => array( 'layer' => 8 ),
					),
				),
				'now'
			),
			'the first context that keeps one'
		);
	}

	public function test_an_entry_that_keeps_none_under_the_parts_stamp_gives_null(): void {
		$card = array( 'gb' => array( 'layer' => 12 ) );
		self::assertNull( KeptCardLayer::of( array( 'stamp' => 'then', 'cards' => $card ), 'now' ), 'another stamp' );
		self::assertNull( KeptCardLayer::of( array( 'cards' => $card ), 'now' ), 'no stamp' );
		self::assertNull( KeptCardLayer::of( array( 'stamp' => 'now', 'cards' => 'cards' ), 'now' ), 'no cards' );
		self::assertNull( KeptCardLayer::of( array( 'stamp' => 'now' ), 'now' ), 'no cards at all' );
		self::assertNull( KeptCardLayer::of( array( 'stamp' => 'now', 'cards' => array( 'gb' => array( 'name' => 'Kept by 1.11.0' ) ) ), 'now' ), 'a card an earlier release kept' );
		self::assertNull( KeptCardLayer::of( array( 'stamp' => 'now', 'cards' => array() ), 'now' ), 'an empty entry' );
		self::assertNull( KeptCardLayer::of( false, 'now' ), 'nothing kept' );
	}
}
