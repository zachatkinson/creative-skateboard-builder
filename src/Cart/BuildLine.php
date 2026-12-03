<?php
/**
 * What a line of the cart is of a build, as the carts word it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

use Closure;
use CreativeBranding\SkateboardBuilder\Front\StateAnswer;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\Options;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Says what a cart item is of a build, for the carts to word: its role, its build and parent, and for a part its
 * slot's label as the shopper reads it and its kit's name. The role is `LineRoles`'s (the 1.6.0 audit's S4-3 and
 * S4-4, D-1217).
 *
 * @since 1.7.0 From 0.5.0 to 1.6.0, in `ShowHooks`.
 */
final class BuildLine {

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param Closure(): Kits $kits The shop's kits, for a slot's label.
	 */
	public function __construct( private Closure $kits ) {}

	/**
	 * What a cart item is of a build, or null for a line of none.
	 *
	 * @since 1.7.0
	 *
	 * @param array<array-key, mixed> $item The cart item.
	 * @return array{role: string, build: string, parent: string, slot: string, label: string, kit: string}|null
	 */
	public function told( array $item ): ?array {
		$build = LineRoles::build( $item );
		if ( null !== $build ) {
			return array(
				'role'   => Options::ROLE_KIT,
				'build'  => $build->id,
				'parent' => '',
				'slot'   => '',
				'label'  => '',
				'kit'    => '',
			);
		}
		$line  = LineRoles::kit( $item );
		$build = LineRoles::build( $line );
		$key   = $item[ Options::CART_SLOT ] ?? null;
		if ( null === $build || ! is_string( $key ) ) {
			return null;
		}
		$slot    = ( $this->kits )()->kit( $build->kit )?->slots->get( $key );
		$product = $line['data'] ?? null;
		return array(
			'role'   => Options::ROLE_PART,
			'build'  => $build->id,
			'parent' => Cast::str( $item[ Options::CART_PARENT ] ?? '' ),
			'slot'   => $key,
			'label'  => null === $slot ? $key : StateAnswer::label( $slot->label, $slot->key, $build->kit ),
			'kit'    => $product instanceof WC_Product ? $product->get_name() : '',
		);
	}

	/**
	 * A part's name with its slot's label.
	 *
	 * @since 1.7.0
	 *
	 * @param string $label The slot's label.
	 * @param string $name  The part's name, which may be a link.
	 */
	public static function named( string $label, string $name ): string {
		/* translators: 1: a slot's label, such as Deck; 2: the product's name, which may be a link. */
		return sprintf( __( '%1$s: %2$s', 'creative-skateboard-builder' ), $label, $name );
	}
}
