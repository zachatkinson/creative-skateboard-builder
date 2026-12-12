<?php
/**
 * HoldingOrders.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\HoldingOrders;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * D-2747: the orders that hold a graphic, as the date it is kept until reads them: its list from 1.10.0, else the one
 * order 1.9.0 kept, and 0 is no order.
 */
#[CoversClass( HoldingOrders::class )]
final class HoldingOrdersTest extends TestCase {

	/**
	 * A graphic with its orders.
	 *
	 * @param int       $order  The one order 1.9.0 kept.
	 * @param list<int> $orders The list 1.10.0 keeps.
	 */
	private static function graphic( int $order, array $orders ): Graphic {
		return new Graphic( 'a', 'user:5', GraphicType::Png, 10, 10, 10, new DateTimeImmutable( '2026-12-01T00:00:00Z' ), $order, $orders );
	}

	public function test_the_list_is_read_else_the_one_order_and_no_order_is_none(): void {
		self::assertSame( array( 7, 9 ), HoldingOrders::of( self::graphic( 7, array( 7, 9 ) ) ), 'the list' );
		self::assertSame( array( 9 ), HoldingOrders::of( self::graphic( 4, array( 9 ) ) ), 'the list, not the one order' );
		self::assertSame( array( 42 ), HoldingOrders::of( self::graphic( 42, array() ) ), '1.9.0\'s one order' );
		self::assertSame( array(), HoldingOrders::of( self::graphic( 0, array() ) ), '1.9.0\'s 0, no order' );
		self::assertSame( array( 5 ), HoldingOrders::of( self::graphic( 0, array( 0, 5 ) ) ), 'a list, in order from 0' );
	}

	// ALL-E1 (D-2974): the adapter that changes the list reads the record's two fields by the same rule.
	public function test_a_records_two_fields_read_as_the_graphic_made_of_them(): void {
		$records = array(
			'the list'                        => array( array( 7, 9 ), 7 ),
			'the list, not the one order'     => array( array( 9 ), 4 ),
			'1.9.0\'s one order'              => array( array(), 42 ),
			'1.9.0\'s 0, no order'            => array( array(), 0 ),
			'a list, in order from 0'         => array( array( 0, 5 ), 0 ),
			'no order below 1'                => array( array(), -3 ),
			'a list of none, then the one'    => array( array( 0, -1 ), 6 ),
			'a list of none and no one order' => array( array( 0 ), 0 ),
		);
		$read    = array();
		foreach ( $records as $name => [ $orders, $order ] ) {
			$read[ $name ] = HoldingOrders::from( $orders, $order );
			self::assertSame( $read[ $name ], HoldingOrders::of( self::graphic( $order, $orders ) ), $name );
		}
		self::assertSame( array( array( 7, 9 ), array( 9 ), array( 42 ), array(), array( 5 ), array(), array( 6 ), array() ), array_values( $read ) );
	}
}
