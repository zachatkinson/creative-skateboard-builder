<?php
/**
 * What the Store API's cart says of each line: its fields and the line a part goes with.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Cart;

use CreativeBranding\SkateboardBuilder\Cart\CartLineExtension;
use CreativeBranding\SkateboardBuilder\Support\Options;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2018): the schema and the parent's key need no WooCommerce; the registration and each line's answer are
 * CartShowTest's in wp-env.
 */
final class CartLineExtensionTest extends TestCase {

	public function test_the_store_apis_parent_is_the_kits_line_for_a_part_and_the_line_itself_for_any_other(): void {
		self::assertSame( 'k1', CartLineExtension::parent( 'p1', array( Options::CART_PARENT => 'k1' ) ) );
		self::assertSame( 'p1', CartLineExtension::parent( 'p1', array( Options::CART_PARENT => '' ) ) );
		self::assertSame( 'p1', CartLineExtension::parent( 'p1', array( Options::CART_PARENT => 7 ) ) );
		self::assertSame( 'p1', CartLineExtension::parent( 'p1', array() ) );
		self::assertSame( 'p1', CartLineExtension::parent( 'p1', 'k1' ) );
	}

	public function test_the_store_apis_fields_are_each_described_read_only_strings(): void {
		$schema = CartLineExtension::schema();
		self::assertSame( CartLineExtension::fields(), array_keys( $schema ) );
		self::assertSame( array( 'role', 'build', 'parent', 'slot', 'name', 'removed' ), CartLineExtension::fields() );
		foreach ( $schema as $key => $field ) {
			self::assertSame( array( 'description', 'type', 'context', 'readonly' ), array_keys( $field ), $key );
			self::assertNotSame( '', $field['description'], $key );
			self::assertSame( array( 'string', array( 'view', 'edit' ), true ), array( $field['type'], $field['context'], $field['readonly'] ), $key );
		}
		self::assertSame( 'For a part, its kit\'s cart item key.', $schema['parent']['description'] );
	}
}
