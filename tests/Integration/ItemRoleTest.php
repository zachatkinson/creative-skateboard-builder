<?php
/**
 * An order item's role in a build, asked in one place.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Order\ItemRole;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use WC_Order_Item_Fee;
use WC_Order_Item_Product;

/**
 * The 1.8.0 release audit's COH-9 (D-2052): every reader of an order asks `Order\ItemRole` whether an item is a
 * build's kit or one of its parts, as `_cbuild_role` says (spec: Data model, Order items).
 */
final class ItemRoleTest extends IntegrationTestCase {

	/**
	 * A product item with this role stored, or none.
	 *
	 * @param mixed $role What `_cbuild_role` holds, or null for nothing stored.
	 */
	private static function item( mixed $role ): WC_Order_Item_Product {
		$item = new WC_Order_Item_Product();
		if ( null !== $role ) {
			$item->add_meta_data( Options::ORDER_ROLE, $role, true );
		}
		return $item;
	}

	public function test_a_kits_item_and_a_parts_are_told_apart(): void {
		$kit  = self::item( Options::ROLE_KIT );
		$part = self::item( Options::ROLE_PART );
		self::assertSame( array( 'kit', true, false ), array( ItemRole::of( $kit ), ItemRole::kit( $kit ), ItemRole::part( $kit ) ) );
		self::assertSame( array( 'part', false, true ), array( ItemRole::of( $part ), ItemRole::kit( $part ), ItemRole::part( $part ) ) );
	}

	public function test_an_item_of_no_build_and_anything_else_have_no_role(): void {
		$fee = new WC_Order_Item_Fee();
		$fee->add_meta_data( Options::ORDER_ROLE, Options::ROLE_KIT, true );
		foreach ( array( 'nothing stored' => self::item( null ), 'another word' => self::item( 'Kit' ), 'a fee, marked' => $fee, 'no item' => null, 'an ID' => 7 ) as $said => $item ) {
			self::assertSame( array( '', false, false ), array( ItemRole::of( $item ), ItemRole::kit( $item ), ItemRole::part( $item ) ), $said );
		}
	}
}
