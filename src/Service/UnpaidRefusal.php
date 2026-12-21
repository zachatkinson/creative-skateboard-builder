<?php
/**
 * A refusal's effects, with a deck on an order not paid taken off its total.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Review;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\ReviewRefusal;
use CreativeBranding\SkateboardBuilder\Port\LineTakeOff;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `LineRefusal`'s effects, then the last: nothing was taken for a deck refused on an order not paid, so it and its tax
 * come off the order's total (Cowork's 1.12.0 review, #386, D-3844). The take-off was `GraphicApproval`'s, after
 * `carry()`, the growth D-3333 moved out of it (the 1.13.0 release audit's SRV-2, D-3871). A class of its own, not a
 * constructor argument or method of `LineRefusal`: 1.12.0's container builds that class with no binding for
 * `LineTakeOff`, and the previous release's classes take no new method (D-208, D-1351).
 *
 * @since 1.13.0
 */
final readonly class UnpaidRefusal {

	/**
	 * Constructor.
	 *
	 * @since 1.13.0
	 *
	 * @param LineRefusal $refusal The refusal's effects before the take-off.
	 * @param LineTakeOff $off     Takes a line off an order's total.
	 */
	public function __construct( private LineRefusal $refusal, private LineTakeOff $off ) {}

	/**
	 * Carry out a refusal staff decided, as `LineRefusal::carry()` does, then take a line not refunded off its order's
	 * total. A refund that failed returns before, and a line not refunded never has one, so the order is the same.
	 *
	 * @since 1.13.0
	 *
	 * @param int                            $order   The order's ID.
	 * @param int                            $item    The line's ID.
	 * @param Review                         $refused The refusal.
	 * @param string                         $byHand  The note for staff where the payment method can't send the refund.
	 * @param string                         $failed  The note for staff where WooCommerce didn't refund it.
	 * @param (Closure(string): string)|null $said    The note from what WooCommerce said (W5-1).
	 */
	public function carry( int $order, int $item, Review $refused, string $byHand, string $failed, ?Closure $said = null ): ?ReviewRefusal {
		$carried = $this->refusal->carry( $order, $item, $refused, $byHand, $failed, $said );
		if ( ! $refused->refunded ) {
			$this->off->takeOff( $order, $item );
		}
		return $carried;
	}
}
