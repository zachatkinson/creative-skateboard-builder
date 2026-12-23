<?php
/**
 * A kit line's place among its kit's builds in WooCommerce's cart.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

use CreativeBranding\SkateboardBuilder\Support\ShopCart;
use CreativeBranding\SkateboardBuilder\Words\BuildCountWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Where the cart holds more than one build of a kit, each kit line's place among them, which its name, its Edit
 * build's and its remove's say in both carts: "Complete skateboard (1 of 2)" (#412, D-4083). Counted as the notices
 * count it (`BuildCount`, #388, D-3845), from WooCommerce's cart.
 *
 * @since 1.14.0
 */
final class KitPlace {

	/**
	 * A cart item's place among its kit's builds in WooCommerce's cart, and how many there are: one of one for a line
	 * that is no kit's, or not in the cart.
	 *
	 * @since 1.14.0
	 *
	 * @param array<array-key, mixed> $item The cart item.
	 * @return array{0: int, 1: int}
	 */
	public static function of( array $item ): array {
		return BuildCount::of( BuildCount::items( ShopCart::items() ), is_string( $item['key'] ?? null ) ? $item['key'] : '' );
	}

	/**
	 * A kit line's name with its place, where the cart holds more than one build of its kit; else the name alone.
	 *
	 * @since 1.14.0
	 *
	 * @param string                  $name The kit's name.
	 * @param array<array-key, mixed> $item The kit's line.
	 */
	public static function named( string $name, array $item ): string {
		return BuildCountWords::named( $name, ...self::of( $item ) );
	}
}
