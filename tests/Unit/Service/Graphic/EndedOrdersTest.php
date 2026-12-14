<?php
/**
 * The orders that ended, from an adapter that may not say.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service\Graphic;

use CreativeBranding\SkateboardBuilder\Port\GraphicOrderEnds;
use CreativeBranding\SkateboardBuilder\Port\GraphicOrders;
use CreativeBranding\SkateboardBuilder\Service\EndedOrders;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

/**
 * D-2690: an adapter 1.9.0 shipped, without `GraphicOrderEnds`, says no order ended; one with it is asked only for
 * some orders.
 */
final class EndedOrdersTest extends TestCase {

	public function test_an_adapter_that_cant_say_ends_none_and_none_are_asked_of_one_that_can(): void {
		$plain = new class() implements GraphicOrders {
			public function held( array $orders ): array {
				return array();
			}
		};
		self::assertSame( array(), EndedOrders::of( $plain, array( 9 ) ) );
		$ends = new class() implements GraphicOrders, GraphicOrderEnds {
			/** @var list<list<int>> */
			public array $asked = array();
			public function held( array $orders ): array {
				return array();
			}
			public function ended( array $orders ): array {
				$this->asked[] = $orders;
				return array( 9 => new DateTimeImmutable( '@100' ) );
			}
		};
		self::assertSame( array(), EndedOrders::of( $ends, array() ) );
		self::assertSame( array(), $ends->asked, 'no query for no orders' );
		self::assertEquals( array( 9 => new DateTimeImmutable( '@100' ) ), EndedOrders::of( $ends, array( 9 ) ) );
		self::assertSame( array( array( 9 ) ), $ends->asked );
	}
}
