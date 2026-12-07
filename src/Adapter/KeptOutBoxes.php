<?php
/**
 * The "Not offered in the builder" boxes to untick to offer parts again.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use Closure;
use CreativeBranding\SkateboardBuilder\Port\PartsKeptOut;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WooPartsKeptOut::offer()'s rule (1.5.0, D-351): a part kept out by its own box has that box unticked, and one kept
 * out by its product's has the product's; a product's box is unticked once for all its variations. WooPartsKeptOut
 * unticks them through WooCommerce's CRUD, so the rule is unit tested apart from it (TEST-1, D-2141).
 *
 * @since 1.9.0 Until 1.8.0, part of `WooPartsKeptOut::offer()`.
 */
final class KeptOutBoxes {

	/**
	 * The products and variations whose boxes to untick, each once, in the parts' order.
	 *
	 * @since 1.9.0
	 *
	 * @param array<int, string> $kept    PartsKeptOut::OWN or ::PRODUCT, by part.
	 * @param Closure(int): int  $product A variation's product, 0 where it has none.
	 * @return list<int>
	 */
	public static function of( array $kept, Closure $product ): array {
		$boxes = array();
		foreach ( $kept as $part => $from ) {
			$box           = PartsKeptOut::PRODUCT === $from ? $product( $part ) : $part;
			$boxes[ $box ] = $box;
		}
		return array_values( $boxes );
	}
}
