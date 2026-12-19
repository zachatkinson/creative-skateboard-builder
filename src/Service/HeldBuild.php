<?php
/**
 * A build already in the cart.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Port\Cart;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Finds a build's lines in the cart, and how many of it the cart holds: what Edit build's add replaces (D-157), read
 * by both BuildCheck, to count the stock without it, and BuildAttach, to take it out (D-1223).
 *
 * @since 1.7.0
 */
final class HeldBuild {

	/**
	 * The lines of the build in the cart with this ID, and how many of it the cart holds, or null where no build has it.
	 *
	 * @since 1.7.0
	 *
	 * @param Cart   $cart The cart.
	 * @param string $id   A build's ID, or empty.
	 * @return array{list<string>, int}|null
	 */
	public static function in( Cart $cart, string $id ): ?array {
		if ( '' === $id ) {
			return null; // A plain add names no build: the cart's lines aren't read, each read the session's cart.
		}
		$lines = $cart->lines();
		$key   = BuildLine::key( $lines, $id );
		return null === $key ? null : array( array( ...$lines[ $key ]->children, $key ), $lines[ $key ]->quantity );
	}
}
