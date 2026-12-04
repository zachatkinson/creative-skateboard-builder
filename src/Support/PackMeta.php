<?php
/**
 * A mixed wheel pack, as a wheel product stores it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The `_cbuild_pack` meta of a wheel product (M18, L2-3): `array{ wheels: list<int>, mixed: bool }`. `wheels` lists up
 * to four wheel products' IDs in the order their faces read, empty when none; `mixed` is the "Mixed pack" tick. The
 * Part specs panel and the specs import write it; the 3D view's faces read it. What was stored is read into that
 * shape whatever it holds, so a value another plugin wrote can't reach a reader any other way (D-1901).
 *
 * @since 1.8.0
 */
final class PackMeta {

	/**
	 * The meta key.
	 *
	 * @since 1.8.0
	 */
	public const string KEY = '_cbuild_pack';

	/**
	 * The most wheels a pack lists: a set of four.
	 *
	 * @since 1.8.0
	 */
	public const int MOST = 4;

	/**
	 * A stored pack, in its shape: positive IDs in order, each once, four at most; ticked only by `true`.
	 *
	 * @since 1.8.0
	 *
	 * @param mixed $stored What the meta holds.
	 * @return array{wheels: list<int>, mixed: bool}
	 */
	public static function read( mixed $stored ): array {
		$stored = is_array( $stored ) ? $stored : array();
		$wheels = array();
		foreach ( is_array( $stored['wheels'] ?? null ) ? $stored['wheels'] : array() as $wheel ) {
			if ( ! is_int( $wheel ) && ! ( is_string( $wheel ) && ctype_digit( $wheel ) ) ) {
				continue;
			}
			$id = (int) $wheel;
			if ( $id > 0 && ! in_array( $id, $wheels, true ) ) {
				$wheels[] = $id;
			}
		}
		return array(
			'wheels' => array_slice( $wheels, 0, self::MOST ),
			'mixed'  => true === ( $stored['mixed'] ?? null ),
		);
	}

	/**
	 * Whether a pack says anything: its tick, or a wheel listed.
	 *
	 * @since 1.8.0
	 *
	 * @param array{wheels: list<int>, mixed: bool} $pack The pack.
	 */
	public static function holds( array $pack ): bool {
		return $pack['mixed'] || array() !== $pack['wheels'];
	}

	/**
	 * Put a pack on a product about to be saved, in its shape, or take it off where it says nothing: no wheel and no
	 * tick. The one writer of the meta, for the Part specs panel and the specs import.
	 *
	 * @since 1.8.0
	 *
	 * @param WC_Product $product The product.
	 * @param list<int>  $wheels  The wheels, in order.
	 * @param bool       $ticked  The tick.
	 */
	public static function put( WC_Product $product, array $wheels, bool $ticked ): void {
		$pack = self::read(
			array(
				'wheels' => $wheels,
				'mixed'  => $ticked,
			)
		);
		if ( self::holds( $pack ) ) {
			$product->update_meta_data( self::KEY, $pack );
			return;
		}
		$product->delete_meta_data( self::KEY );
	}
}
