<?php
/**
 * A specs sheet's pack on a size's row.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Port\PackHolders;
use CreativeBranding\SkateboardBuilder\Port\WheelPacks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A pack is kept on its product, as the Part specs panel keeps it (D-1901), and each size takes it (#256, D-2171): a
 * `pack_wheels` cell on a size's row is refused, and says the product's row is where it goes; the Catalogue check asks
 * the sizes the kits offer.
 *
 * @since 1.9.0
 */
final class PackOnSize {

	/**
	 * Why the cell is refused. The problem's text names the product.
	 *
	 * @since 1.9.0
	 */
	public const string CODE = 'pack_on_size';

	/**
	 * The product whose row a part's pack goes on, where the part is one of its sizes; null for a part whose own row it
	 * is.
	 *
	 * @since 1.9.0
	 *
	 * @param array<int, int> $holders The product whose pack each part takes, by part.
	 * @param int             $part    The row's part.
	 */
	public static function product( array $holders, int $part ): ?int {
		$holder = $holders[ $part ] ?? $part;
		return $holder === $part ? null : $holder;
	}

	/**
	 * The packs as they tell each size's product, or null for packs that tell none, as a request that began on 1.8.0
	 * holds (D-1352).
	 *
	 * @since 1.9.0
	 *
	 * @param WheelPacks $packs The packs.
	 */
	public static function holders( WheelPacks $packs ): ?PackHolders {
		return $packs instanceof PackHolders ? $packs : null;
	}

	/**
	 * The pack each of these parts is drawn from, by part, for those a pack holds: its own, or its product's where it
	 * is one of the product's sizes (#256, D-2171). Packs that tell no size's product, as a request that began on 1.8.0
	 * holds, take each part as its own. The 3D view's faces and the Catalogue check both ask it (the 1.9.0 release
	 * audit's COH-A9, D-2336).
	 *
	 * @since 1.9.0
	 *
	 * @param WheelPacks $packs The packs.
	 * @param list<int>  $parts The parts.
	 * @return array<int, int> The pack's product, by part.
	 */
	public static function packed( WheelPacks $packs, array $parts ): array {
		$all = array() === $parts ? array() : $packs->all();
		if ( array() === $all ) {
			return array();
		}
		$holders = self::holders( $packs )?->holders( ...$parts ) ?? array_combine( $parts, $parts );
		return array_filter( $holders, static fn( int $holder ): bool => isset( $all[ $holder ] ) );
	}

	/**
	 * The sizes' products among these, for their names.
	 *
	 * @since 1.9.0
	 *
	 * @param array<int, int> $holders The product whose pack each part takes, by part.
	 * @return list<int>
	 */
	public static function products( array $holders ): array {
		$products = array();
		foreach ( $holders as $part => $holder ) {
			if ( $holder !== $part ) {
				$products[] = $holder;
			}
		}
		return $products;
	}
}
