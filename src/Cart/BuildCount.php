<?php
/**
 * Which of a kit's builds in the cart a build is.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

use CreativeBranding\SkateboardBuilder\Port\CartLine;
use CreativeBranding\SkateboardBuilder\Service\Build;
use CreativeBranding\SkateboardBuilder\Service\Verdict;
use CreativeBranding\SkateboardBuilder\Words\BuildCountWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A build's place among the builds of its kit in the cart, in the cart's order, so two builds of one kit can be told
 * apart: "Complete skateboard (1 of 2)" (Cowork's 1.12.0 review, #388, D-3845). The kits of the cart's lines are read
 * here, from WooCommerce's items or the cart port's lines, and a refused build's row is made here, for the classic
 * cart's notices and the Store API's answer alike (the 1.13.0 release audit's SRV-9).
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

	/**
	 * Each line's kit, by its cart key, from the cart's items as WooCommerce keeps them: 0 for a line that is no kit's.
	 *
	 * @since 1.13.0
	 *
	 * @param array<array-key, mixed> $items The cart's items, by cart key.
	 * @return array<array-key, int>
	 */
	public static function items( array $items ): array {
		return array_map( static fn( mixed $item ): int => LineRoles::build( $item )->kit ?? 0, $items );
	}

	/**
	 * Each line's kit, by its cart key, from the cart's lines: 0 for a line that is no kit's.
	 *
	 * @since 1.13.0
	 *
	 * @param array<string, CartLine> $lines The cart's lines, by cart key.
	 * @return array<string, int>
	 */
	public static function lines( array $lines ): array {
		return array_map( static fn( CartLine $line ): int => Build::read( $line->build )->kit ?? 0, $lines );
	}

	/**
	 * A refused build's row for the cart's notice: its verdict, its kit, and its kit's name with its place among the
	 * kit's builds.
	 *
	 * @since 1.13.0
	 *
	 * @param Verdict               $verdict The build's verdict.
	 * @param array<array-key, int> $kits    Each line's kit, by its cart key, in the cart's order.
	 * @param array-key             $key     The kit's line's cart key.
	 * @param string                $name    The kit's name.
	 * @return array{Verdict, int, string}
	 */
	public static function refused( Verdict $verdict, array $kits, int|string $key, string $name ): array {
		return array( $verdict, $kits[ $key ] ?? 0, BuildCountWords::named( $name, ...self::of( $kits, $key ) ) );
	}
}
