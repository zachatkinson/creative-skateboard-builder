<?php
/**
 * What a line of the cart is of a build.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

use CreativeBranding\SkateboardBuilder\Service\Build;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\ShopCart;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads a cart item, as WooCommerce's hooks hand it, as a build's: a kit's line is one whose build reads, and a part's
 * is one whose parent line is a kit's. Every hook of the cart asks this, so a line is one role everywhere (the 1.6.0
 * audit's S4-3, D-1216). The keys are as the session stored them, so they are read before they are believed.
 *
 * @since 1.7.0
 */
final class LineRoles {

	/**
	 * The build of a kit's line, or null for any other line.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed $item The cart item.
	 */
	public static function build( mixed $item ): ?Build {
		return Build::read( is_array( $item ) ? ( $item[ Options::CART_BUILD ] ?? null ) : null );
	}

	/**
	 * The kit's line of a part's line, from the lines handed in or else the cart; none for any other line.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed                        $item  The cart item.
	 * @param array<array-key, mixed>|null $items The cart's items by cart key, where the caller holds them.
	 * @return array<array-key, mixed>
	 */
	public static function kit( mixed $item, ?array $items = null ): array {
		$parent = is_array( $item ) ? ( $item[ Options::CART_PARENT ] ?? null ) : null;
		if ( ! is_string( $parent ) || '' === $parent ) {
			return array();
		}
		$line = null === $items ? ShopCart::item( $parent ) : ( $items[ $parent ] ?? null );
		return is_array( $line ) && null !== self::build( $line ) ? $line : array();
	}

	/**
	 * A line's role: `Options::ROLE_KIT`, `Options::ROLE_PART`, or '' for a line of no build.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed                        $item  The cart item.
	 * @param array<array-key, mixed>|null $items The cart's items by cart key, where the caller holds them.
	 */
	public static function role( mixed $item, ?array $items = null ): string {
		if ( null !== self::build( $item ) ) {
			return Options::ROLE_KIT;
		}
		return array() === self::kit( $item, $items ) ? '' : Options::ROLE_PART;
	}
}
