<?php
/**
 * Who a board was for, as an item of a personal data export.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Privacy;

use CreativeBranding\SkateboardBuilder\Order\BoardForSaid;
use CreativeBranding\SkateboardBuilder\Privacy\BoardForExportItem;
use PHPUnit\Framework\TestCase;

/**
 * D-3958: once an order holds it, `_cbuild_line_for` says something about the shopper (a first board, or a gift for
 * someone else), so the plugin's export lists it on each kit line of the orders billed to the address.
 */
final class BoardForExportItemTest extends TestCase {

	public function test_a_kit_line_with_an_answer_is_one_item_with_its_order_board_and_words(): void {
		self::assertSame(
			array(
				'group_id'          => 'cbuild-board-for',
				'group_label'       => 'Who ordered boards are for',
				'group_description' => 'Who you said each board you ordered is for, as the order keeps it.',
				'item_id'           => 'cbuild-board-for-41-7',
				'data'              => array(
					array(
						'name'  => 'Order',
						'value' => '1041',
					),
					array(
						'name'  => 'Board',
						'value' => 'Street complete',
					),
					array(
						'name'  => 'Who it\'s for',
						'value' => 'A gift',
					),
				),
			),
			BoardForExportItem::of( 41, '1041', 7, 'Street complete', 'gift' )
		);
	}

	public function test_a_line_without_an_answer_it_can_read_is_no_item(): void {
		foreach ( array( '', 'skip', 'ask', 'someone', null, array( 'gift' ) ) as $stored ) {
			self::assertNull( BoardForExportItem::of( 41, '1041', 7, 'Street complete', $stored ), var_export( $stored, true ) );
		}
	}

	public function test_each_answer_is_worded_as_the_order_screen_words_it(): void {
		self::assertSame( 'The shopper, who already skates', BoardForSaid::of( 'skate' ) );
		self::assertSame( 'The shopper\'s first board', BoardForSaid::of( 'first' ) );
		self::assertSame( 'A gift', BoardForSaid::of( 'gift' ) );
		self::assertNull( BoardForSaid::of( 'skip' ) );
		self::assertNull( BoardForSaid::of( 'ask' ) );
		self::assertNull( BoardForSaid::of( 'someone' ) );
		self::assertNull( BoardForSaid::of( 7 ) );
	}
}
