<?php
/**
 * The order kits are offered in.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Front\KitOrder;
use PHPUnit\Framework\TestCase;

/**
 * The M17 second pass's FRONT-5 (D-1636): the start button and the start address each wrote "by menu order, then by
 * ID"; both now ask KitOrder.
 */
final class KitOrderTest extends TestCase {

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_menu_order'] );
	}

	public function test_kits_go_by_menu_order_then_by_id(): void {
		$GLOBALS['cbuild_test_menu_order'] = array(
			31 => 2,
			7  => 0,
			12 => 2,
			40 => -1,
		);
		self::assertSame( array( 40, 7, 12, 31 ), KitOrder::sort( array( 31, 7, 12, 40 ) ) );
		self::assertSame( array(), KitOrder::sort( array() ) );
	}

	public function test_a_kit_with_no_order_goes_as_zero(): void {
		$GLOBALS['cbuild_test_menu_order'] = array( 9 => 1 );
		self::assertSame( array( 3, 5, 9 ), KitOrder::sort( array( 9, 5, 3 ) ) );
	}
}
