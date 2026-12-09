<?php
/**
 * The plugin's private post types' one set of arguments.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Support;

use CreativeBranding\SkateboardBuilder\Support\PrivatePostType;
use PHPUnit\Framework\TestCase;

/**
 * COH-B-5 (D-2288): the spec tables' and the shoppers' graphics' types are the shop's own records, never a page, each
 * touched only by who manages WooCommerce; what differs is named.
 */
final class PrivatePostTypeTest extends TestCase {

	public function test_a_private_type_is_shown_nowhere_and_only_the_shops_managers_touch_it(): void {
		$args = PrivatePostType::args( 'Spec tables', 'Spec table', true, array( 'title' ) );
		self::assertSame( array( 'name' => 'Spec tables', 'singular_name' => 'Spec table' ), $args['labels'] );
		foreach ( array( 'public', 'publicly_queryable', 'show_ui', 'show_in_nav_menus', 'show_in_rest', 'has_archive', 'rewrite', 'query_var', 'delete_with_user', 'map_meta_cap' ) as $off ) {
			self::assertFalse( $args[ $off ], $off );
		}
		self::assertTrue( $args['exclude_from_search'] );
		self::assertTrue( $args['can_export'] );
		self::assertSame( array( 'title' ), $args['supports'] );
		self::assertCount( 14, $args['capabilities'] );
		self::assertSame( array( 'manage_woocommerce' ), array_values( array_unique( $args['capabilities'] ) ) );
		self::assertSame( 'manage_woocommerce', $args['capabilities']['create_posts'] );
		$graphic = PrivatePostType::args( 'Shoppers\' graphics', 'Shopper\'s graphic', false, array( 'title', 'author' ) );
		self::assertFalse( $graphic['can_export'] );
		self::assertSame( array( 'title', 'author' ), $graphic['supports'] );
	}
}
