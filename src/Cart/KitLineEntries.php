<?php
/**
 * A kit's line's item data, from the line and its kit.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

use CreativeBranding\SkateboardBuilder\Front\BuilderAddress;
use CreativeBranding\SkateboardBuilder\Port\Kits;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What KitLineData adds to a kit's line (D-157, D-1217): its assembly and Edit build, placed for each cart that prints
 * them. KitLineData reads the line's product and its price in the cart through WooCommerce, so this is unit tested
 * apart from it (TEST-1, D-2141).
 *
 * @since 1.9.0 Until 1.8.0, `KitLineData::entries()`, `::placed()` and `::assembly()`.
 * @since 1.14.0 Reads the line's build and kit and asks `BuildLineEntries`, which `KitLineData` asks with them read
 *              once (the 1.14.0 whole read's SRV-63).
 */
final class KitLineEntries {

	/**
	 * The line's data with its assembly and Edit build added, or as it was where the line is of no kit the shop has.
	 *
	 * @since 1.9.0
	 *
	 * @param array<mixed>        $data    The line's item data so far.
	 * @param array<mixed, mixed> $item    The cart item.
	 * @param Kits                $kits    The shop's kits.
	 * @param BuilderAddress|null $address Where each kit's builder is, or none.
	 * @param string              $name    The line's product's name, with its place among its kit's builds where the
	 *                                     cart holds more than one (#412).
	 * @param bool                $priced  Whether the line's product costs anything.
	 * @param string              $fee     What the line charges in the cart, as HTML.
	 * @return array<mixed>
	 */
	public static function of( array $data, array $item, Kits $kits, ?BuilderAddress $address, string $name, bool $priced, string $fee ): array {
		$build = LineRoles::build( $item );
		$kit   = null === $build ? null : $kits->kit( $build->kit );
		if ( null === $build || null === $kit ) {
			return $data;
		}
		return BuildLineEntries::of( $data, $build, $kit, $address, $name, $priced, $fee );
	}
}
