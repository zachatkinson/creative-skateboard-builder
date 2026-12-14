<?php
/**
 * An order takes the graphics its lines carry.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Port\GraphicHolds;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Once an order is saved it holds each graphic its lines carry, so the graphic is kept for the order (D-2103), and one
 * uploaded before 1.10.0 is named by its stem as it is taken (D-2707). `Order\GraphicOrderHooks` did both itself, line
 * by line; a hook calls a service and holds no logic (the cohesion review's P-8, D-3025).
 *
 * @since 1.10.0
 */
final class GraphicTaken {

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param GraphicHolds $holds Ties a graphic to its order.
	 * @param OrderedNames $names Names a graphic by its stem as an order takes it.
	 */
	public function __construct( private GraphicHolds $holds, private OrderedNames $names ) {}

	/**
	 * The order holds each graphic, and each is named by its stem.
	 *
	 * @since 1.10.0
	 *
	 * @param int          $order  The order's ID.
	 * @param list<string> $tokens The graphics its lines carry, in the lines' order.
	 */
	public function by( int $order, array $tokens ): void {
		foreach ( $tokens as $token ) {
			$this->holds->hold( $token, $order );
			$this->names->taken( $token );
		}
	}
}
