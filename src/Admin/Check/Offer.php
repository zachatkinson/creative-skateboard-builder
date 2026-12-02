<?php
/**
 * The Catalogue check's "Offer in the builder again".
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Check;

use CreativeBranding\SkateboardBuilder\Port\PartsKeptOut;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Offers the parts the form picked in the builder again (Zach, 26 November; D-633): each a whole number above zero,
 * each once, at most LIMIT a press, and only those this user may edit. The rest picked are counted for the next press
 * (M15's audit, D-803).
 *
 * @since 1.7.0 From 1.5.0 to 1.6.0, part of `CheckScreen::handle()`.
 */
final class Offer {

	/**
	 * The most parts one press offers again. Each is checked, saved through WooCommerce's CRUD and said changed, then
	 * the check runs again, all in the request (D-803).
	 */
	public const LIMIT = 100;

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param PartsKeptOut $kept Offers parts kept out in the builder again.
	 */
	public function __construct( private PartsKeptOut $kept ) {}

	/**
	 * Offer the parts picked again.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed $sent What the form posted as its parts, unslashed.
	 * @return array{offered: int, left: int} How many parts were offered again, and how many picked were left for the
	 *                                         next press.
	 */
	public function picked( mixed $sent ): array {
		$picked = self::ids( $sent );
		return array(
			'offered' => count( $this->kept->offer( ...self::mayEdit( array_slice( $picked, 0, self::LIMIT ) ) ) ),
			'left'    => max( 0, count( $picked ) - self::LIMIT ),
		);
	}

	/**
	 * The parts posted: whole numbers above zero, each once, and nothing after the last digit (the 1.6.0 audit's
	 * S2-14: `"12\n"` is no part).
	 *
	 * @param mixed $sent What the form posted.
	 * @return list<int>
	 */
	private static function ids( mixed $sent ): array {
		$ids = array();
		foreach ( is_array( $sent ) ? $sent : array() as $one ) {
			$id = is_string( $one ) && 1 === preg_match( '/\A[1-9][0-9]{0,18}\z/', $one ) ? (int) $one : 0;
			if ( $id > 0 ) {
				$ids[ $id ] = $id;
			}
		}
		return array_values( $ids );
	}

	/**
	 * The parts this user may edit: a variation by its product, as WooCommerce's own screen asks. `edit_post` maps to
	 * the product type's own capability. The parts and their products are read together first, so the check asks no
	 * query a part (the 1.6.0 audit's S14-5).
	 *
	 * @param list<int> $ids The parts.
	 * @return list<int>
	 */
	private static function mayEdit( array $ids ): array {
		if ( array() === $ids ) {
			return array();
		}
		Owners::prime( $ids );
		return array_values(
			array_filter(
				$ids,
				static function ( int $id ): bool {
					$product = wc_get_product( $id );
					return $product instanceof \WC_Product && current_user_can( 'edit_post', Owners::of( $product ) );
				}
			)
		);
	}
}
