<?php
/**
 * A build's lines in a classic cart and checkout.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

use CreativeBranding\SkateboardBuilder\Front\Words\LineWords;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\ShopCart;
use CreativeBranding\SkateboardBuilder\Support\ThemeClasses;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Draws a build's lines where PHP draws the cart, through WooCommerce's classic line filters: a part named with its
 * slot, indented, its quantity a number and with no remove link, and a kit's line with no bare price (the 1.6.0
 * audit's S4-4, D-1217).
 *
 * @since 1.7.0 From 0.5.0 to 1.6.0, in `ShowHooks`.
 */
final class ClassicLines {

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param BuildLine $line What a line is of a build.
	 */
	public function __construct( private BuildLine $line ) {}

	/**
	 * A kit's price and subtotal in a classic cart and checkout: none. Its item data says the amount after
	 * "Assembly".
	 *
	 * @since 1.7.0
	 *
	 * @param mixed $html The price.
	 * @param mixed $item The cart item.
	 */
	public function price( mixed $html, mixed $item = null ): mixed {
		$told = is_array( $item ) ? $this->line->told( $item ) : null;
		return null !== $told && Options::ROLE_KIT === $told['role'] ? '' : $html;
	}

	/**
	 * A part's name in a classic cart: its slot's label, then the name.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed $name The line's name, which may be a link.
	 * @param mixed $item The cart item.
	 */
	public function name( mixed $name, mixed $item = null ): mixed {
		$told = is_string( $name ) && is_array( $item ) ? $this->line->told( $item ) : null;
		if ( null === $told || Options::ROLE_PART !== $told['role'] || ! is_string( $name ) ) {
			return $name;
		}
		return LineWords::named( esc_html( $told['label'] ), $name );
	}

	/**
	 * A line's row in a classic cart and in the classic mini-cart widget: a class for a kit's line and one for a
	 * part's.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed $classes The row's classes.
	 * @param mixed $item    The cart item.
	 */
	public function row( mixed $classes, mixed $item = null ): mixed {
		$told = is_string( $classes ) && is_array( $item ) ? $this->line->told( $item ) : null;
		if ( null === $told || ! is_string( $classes ) ) {
			return $classes;
		}
		return $classes . ' ' . ( Options::ROLE_KIT === $told['role'] ? ThemeClasses::CLASS_KIT : ThemeClasses::CLASS_PART );
	}

	/**
	 * A part's quantity in a classic cart: the number, with no field to change it by.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed $field The quantity field.
	 * @param mixed $item  The cart item.
	 */
	public function quantity( mixed $field, mixed $item = null ): mixed {
		$told = is_array( $item ) ? $this->line->told( $item ) : null;
		if ( null === $told || Options::ROLE_PART !== $told['role'] || ! is_array( $item ) ) {
			return $field;
		}
		return '<span class="' . ThemeClasses::CLASS_QUANTITY . '">' . esc_html( number_format_i18n( Cast::int( $item['quantity'] ?? 0 ) ) ) . '</span>';
	}

	/**
	 * A part's remove link in a classic cart: none. The kit's line removes the build.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed $link The link.
	 * @param mixed $key  The line's cart key.
	 */
	public function remove( mixed $link, mixed $key = '' ): mixed {
		$item = is_string( $key ) ? ShopCart::item( $key ) : array();
		$told = array() === $item ? null : $this->line->told( $item );
		return null !== $told && Options::ROLE_PART === $told['role'] ? '' : $link;
	}
}
