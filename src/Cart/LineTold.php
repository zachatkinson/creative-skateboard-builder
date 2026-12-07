<?php
/**
 * What a cart item is of a build, from the item alone.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

use Closure;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Words\OwnerWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A cart item's role, build and parent, and for a part its slot's label as the shopper reads it and its kit's name.
 * BuildLine reads the kit line's product through WooCommerce, so this is unit tested apart from it (TEST-1, D-2141).
 *
 * @since 1.9.0 Until 1.8.0, `BuildLine::told()`.
 *
 * @phpstan-type Told array{role: string, build: string, parent: string, slot: string, label: string, kit: string}
 */
final class LineTold {

	/**
	 * What the item is of a build, or null where it is of none.
	 *
	 * @since 1.9.0
	 *
	 * @param array<array-key, mixed>      $item  The cart item.
	 * @param array<array-key, mixed>|null $items The cart's items by cart key, or null for WooCommerce's cart.
	 * @param Closure(): Kits              $kits The shop's kits, asked for a part's slot alone.
	 * @param Closure(mixed): string       $name The name of the kit line's product, or none.
	 * @return Told|null
	 */
	public static function of( array $item, ?array $items, Closure $kits, Closure $name ): ?array {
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
		$line  = LineRoles::kit( $item, $items );
		$build = LineRoles::build( $line );
		$key   = $item[ Options::CART_SLOT ] ?? null;
		if ( null === $build || ! is_string( $key ) ) {
			return null;
		}
		$slot = $kits()->kit( $build->kit )?->slots->get( $key );
		return array(
			'role'   => Options::ROLE_PART,
			'build'  => $build->id,
			'parent' => Cast::str( $item[ Options::CART_PARENT ] ?? '' ),
			'slot'   => $key,
			'label'  => null === $slot ? $key : OwnerWords::label( $slot->label, $slot->key, $build->kit ),
			'kit'    => $name( $line['data'] ?? null ),
		);
	}
}
