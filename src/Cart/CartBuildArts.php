<?php
/**
 * The shopper's own graphic each build in their cart carries, read from the cart.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedArt;
use CreativeBranding\SkateboardBuilder\Port\CartArts;
use CreativeBranding\SkateboardBuilder\Support\ShopCart;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The graphic on a cart build's deck line (D-2205) and where it is placed, by the build's identifier: the kit's line
 * holds the build, and its deck's line the graphic (#384, D-3842).
 *
 * @since 1.13.0
 */
final class CartBuildArts implements CartArts {

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.13.0
	 *
	 * @param int    $kit   The kit product's ID.
	 * @param string $build The build's identifier in the cart.
	 * @return array{art: SavedArt|null}|null
	 */
	public function of( int $kit, string $build ): ?array {
		foreach ( ShopCart::items() as $line ) {
			$found = LineRoles::build( $line );
			if ( null !== $found && $build === $found->id && $kit === $found->kit ) {
				$placed = DeckLineGraphic::of( $line );
				return array( 'art' => null === $placed ? null : new SavedArt( $placed->token, $placed->placement->written() ) );
			}
		}
		return null;
	}
}
