<?php
/**
 * Which of a kit's builds in the cart a build is.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A build's place among the builds of its kit in the cart, in the cart's order, so two builds of one kit can be told
 * apart: "Complete skateboard (1 of 2)" (Cowork's 1.12.0 review, #388, D-3845).
 *
 * @since 1.13.0
 */
final class BuildCount {

	/**
	 * The build's place and how many builds of its kit the cart holds, from each line's kit: 0 for a line that is no
	 * kit's. A line that is no kit's is one of one.
	 *
	 * @since 1.13.0
	 *
	 * @param array<array-key, int> $kits Each line's kit, by its cart key, in the cart's order.
	 * @param array-key             $key  The kit's line's cart key.
	 * @return array{0: int, 1: int}
	 */
	public static function of( array $kits, int|string $key ): array {
		$kit = $kits[ $key ] ?? 0;
		if ( 0 === $kit ) {
			return array( 1, 1 );
		}
		// Each of the kit's lines by its place among them, from 0.
		$same = array_flip( array_keys( array_filter( $kits, static fn( int $each ): bool => $each === $kit ) ) );
		return array( $same[ $key ] + 1, count( $same ) );
	}
}
