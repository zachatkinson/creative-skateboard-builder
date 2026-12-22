<?php
/**
 * A refusal of a build's graphic, said to the Store API or to the plain form.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

use Automattic\WooCommerce\StoreApi\Exceptions\RouteException;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\OrderRefusal;
use CreativeBranding\SkateboardBuilder\Words\ProofWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The kit's add, the deck's add alone and the cart's check each refuse a graphic the same two ways: the Store API with
 * the route's own kind of error, its code, its sentence and its one status (`GraphicRefusalStatus`, D-3024), and the
 * plain form with the sentence as an error notice. Built here once for all three (the 1.13.0 audit's W4-10, D-3956).
 *
 * @since 1.13.0
 */
final class GraphicRefused {

	/**
	 * The Store API's error for the refusal, for its hook to throw.
	 *
	 * @since 1.13.0
	 *
	 * @param OrderRefusal $refusal Why the graphic can't be ordered.
	 */
	public static function error( OrderRefusal $refusal ): RouteException {
		return new RouteException( esc_html( $refusal->value ), esc_html( ProofWords::refused( $refusal ) ), GraphicRefusalStatus::of( $refusal ) );
	}

	/**
	 * The refusal said as the plain form's error notice.
	 *
	 * @since 1.13.0
	 *
	 * @param OrderRefusal $refusal Why the graphic can't be ordered.
	 */
	public static function notice( OrderRefusal $refusal ): void {
		wc_add_notice( esc_html( ProofWords::refused( $refusal ) ), 'error' );
	}
}
