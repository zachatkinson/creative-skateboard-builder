<?php
/**
 * OrdersListAddress: the Orders list's screens and address, each written once.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Support;

use CreativeBranding\SkateboardBuilder\Support\OrdersListAddress;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 audit's ADM-101 and SRV-7 (D-4140): the workshop's columns, the Overview's view and the ticket's back link
 * name the Orders list from one home, with HPOS on and off.
 */
final class OrdersListAddressTest extends TestCase {

	public function test_the_screens_are_the_hpos_lists_and_the_posts_list(): void {
		self::assertSame( array( 'woocommerce_page_wc-orders', 'admin_page_wc-orders', 'edit-shop_order' ), OrdersListAddress::screens() );
	}

	public function test_the_list_is_named_in_one_place(): void {
		self::assertSame( array( 'Support/OrdersListAddress.php' ), SourceCode::holding( "'edit-shop_order'" ), 'the screens' );
		self::assertSame( array( 'Support/OrdersListAddress.php' ), SourceCode::holding( "'edit.php?post_type=shop_order'" ), 'the address with HPOS off' );
	}
}
