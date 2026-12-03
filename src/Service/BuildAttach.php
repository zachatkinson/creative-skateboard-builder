<?php
/**
 * A build's lines in the cart.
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
 * Puts the lines of a build BuildCheck took into the cart and ties them to the kit's line: Edit build's replace, and
 * the rollback where WooCommerce will not take a part, so the shopper never ends up with half a build or neither
 * (the cohesion review's C-63, D-1223).
 *
 * @since 1.7.0
 */
final class BuildAttach {

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param Cart        $cart  The cart.
	 * @param TakenBuilds $taken The builds taken in this request.
	 */
	public function __construct( private Cart $cart, private TakenBuilds $taken ) {}

	/**
	 * A kit's line was added: add a line for each of its build's parts and tie them to it. A kit's line whose
	 * build was not taken in this request is not one of ours, and is removed.
	 *
	 * @since 1.7.0 From BuildCart (0.5.0)
	 *
	 * @param string $key The new line's cart key.
	 * @return CartRefusal|null Why nothing of the build stays in the cart, or null when all of it does or the
	 *                          line is no kit's.
	 */
	public function attach( string $key ): ?CartRefusal {
		$line = $this->cart->lines()[ $key ] ?? null;
		if ( null === $line || null === $line->build || array() !== $line->children ) {
			return null;
		}
		$build     = Build::read( $line->build );
		$replacing = null === $build ? null : $this->taken->claim( $build );
		if ( null === $build || null === $replacing ) {
			$this->cart->remove( $key );
			return CartRefusal::NoBuild;
		}

		// Edit build's add takes the build it replaces out first, so that WooCommerce's own stock check does not
		// count it beside the new one, and puts it back as it was when the new one cannot all go in: the shopper
		// never ends up with neither. The new one keeps the quantity the cart held of it (D-157).
		[ $old, $held ] = HeldBuild::in( $this->cart, $replacing ) ?? array( array(), $line->quantity );
		foreach ( $old as $gone ) {
			$this->cart->remove( $gone );
		}
		$children = array();
		foreach ( $build->picks as $slot => $part ) {
			$child = $this->cart->add( $part, $build->quantities[ $slot ] * $line->quantity, $key, $slot );
			if ( null === $child ) {
				foreach ( $children as $added ) {
					$this->cart->remove( $added );
				}
				$this->cart->remove( $key );
				foreach ( $old as $back ) {
					$this->cart->restore( $back );
				}
				return CartRefusal::NotAdded;
			}
			$children[ $slot ] = $child;
		}
		$this->cart->setChildren( $key, array_values( $children ) );
		if ( $held > $line->quantity ) {
			$this->cart->setQuantity( $key, $held );
			foreach ( $children as $slot => $child ) {
				$this->cart->setQuantity( $child, $build->quantities[ $slot ] * $held );
			}
		}
		return null;
	}

	/**
	 * A build's add is about to be answered: the cart is kept first, so the page the shopper goes to next finds the
	 * build in it however soon they ask (issues #51 and #108).
	 *
	 * @since 1.7.0 From BuildCart (1.2.0)
	 */
	public function answering(): void {
		$this->cart->keep();
	}
}
