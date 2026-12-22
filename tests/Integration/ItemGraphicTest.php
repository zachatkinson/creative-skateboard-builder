<?php
/**
 * The graphic an order's line carries.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicLine;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Placement;
use CreativeBranding\SkateboardBuilder\Order\ItemGraphic;
use CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use WC_Order_Item_Fee;
use WC_Order_Item_Product;

/**
 * The 1.13.0 audit's W4-13 (D-3955): the review's box, the customer's thumbnail, the line's lead days and the order's
 * tokens read a product line's graphic through `ItemGraphic::of()`, from the meta its checkout wrote (D-2205).
 */
final class ItemGraphicTest extends IntegrationTestCase {

	public function test_a_product_line_with_a_graphic_gives_it_back(): void {
		$line = new GraphicLine( str_repeat( 'a', 32 ), 9, 12, new Placement( 0, 0, 215900, 0 ), 300, 215900, 812800 );
		$item = new WC_Order_Item_Product();
		$item->add_meta_data( GraphicLineKeys::LINE, $line->toArray(), true );

		self::assertEquals( $line, ItemGraphic::of( $item ) );
	}

	public function test_a_line_without_one_or_no_products_line_gives_none(): void {
		$fee = new WC_Order_Item_Fee();
		$fee->add_meta_data( GraphicLineKeys::LINE, array( 'token' => str_repeat( 'a', 32 ) ), true );
		$bad = new WC_Order_Item_Product();
		$bad->add_meta_data( GraphicLineKeys::LINE, 'not a line', true );

		self::assertNull( ItemGraphic::of( new WC_Order_Item_Product() ) );
		self::assertNull( ItemGraphic::of( $bad ) );
		self::assertNull( ItemGraphic::of( $fee ) );
		self::assertNull( ItemGraphic::of( null ) );
	}
}
