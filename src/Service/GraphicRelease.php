<?php
/**
 * An order's graphics let go when it ends or staff refuse them, and held again when it comes back.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicLine;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Review;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\ReviewState;
use CreativeBranding\SkateboardBuilder\Port\Clock;
use CreativeBranding\SkateboardBuilder\Port\GraphicHolds;
use CreativeBranding\SkateboardBuilder\Port\GraphicReviews;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The unordered clock from an order's end and from a refusal (D-2448, D-2496, D-2507). A cancelled, failed or refunded
 * order lets each graphic its lines carry go at the change, so it is deleted the shop's unordered days later unless
 * another order still holds it. An order that comes back from one of those, a failed one paid after all, holds again
 * each graphic staff have not refused. A refused line lets its graphic go at the refusal, unless another line of the
 * order, not refused, still carries it.
 *
 * @since 1.10.0
 */
final class GraphicRelease {

	/**
	 * The statuses in which an order holds nothing, without `wc-`.
	 */
	private const array ENDS = array( 'cancelled', 'failed', 'refunded' );

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param GraphicReviews $reviews The orders' graphic lines.
	 * @param GraphicHolds   $holds   The orders that hold graphics.
	 * @param Clock          $clock   The time.
	 */
	public function __construct( private GraphicReviews $reviews, private GraphicHolds $holds, private Clock $clock ) {}

	/**
	 * An order's status changed: one that ends lets its graphics go, one that comes back holds them again.
	 *
	 * @since 1.10.0
	 *
	 * @param int    $order The order's ID.
	 * @param string $from  The status it was in, without `wc-`.
	 * @param string $to    The status it is in now.
	 */
	public function changed( int $order, string $from, string $to ): void {
		$ended = in_array( $to, self::ENDS, true );
		$was   = in_array( $from, self::ENDS, true );
		if ( $ended === $was ) {
			return;
		}
		$lines = $this->reviews->lines( $order );
		if ( $ended ) {
			$now = $this->clock->now();
			foreach ( self::tokens( $lines, false ) as $token ) {
				$this->holds->release( $token, $order, $now );
			}
			return;
		}
		foreach ( self::tokens( $lines, true ) as $token ) {
			$this->holds->hold( $token, $order );
		}
	}

	/**
	 * A line's graphic was refused: it is let go, unless another line of the order, not refused, carries it.
	 *
	 * @since 1.10.0
	 *
	 * @param int $order The order's ID.
	 * @param int $item  The line's ID.
	 */
	public function refused( int $order, int $item ): void {
		$lines = $this->reviews->lines( $order );
		$token = isset( $lines[ $item ] ) ? $lines[ $item ]['line']->token : null;
		if ( null !== $token && ! in_array( $token, self::tokens( $lines, true ), true ) ) {
			$this->holds->release( $token, $order, $this->clock->now() );
		}
	}

	/**
	 * The graphics the lines carry, each once; only those not refused, where asked.
	 *
	 * @param array<int, array{line: GraphicLine, review: Review, print: string}> $lines The lines.
	 * @param bool                                                                $kept  Whether to leave out the refused.
	 * @return list<string>
	 */
	private static function tokens( array $lines, bool $kept ): array {
		$tokens = array();
		foreach ( $lines as $line ) {
			if ( ! $kept || ReviewState::Refused !== $line['review']->state ) {
				$tokens[] = $line['line']->token;
			}
		}
		return array_values( array_unique( $tokens ) );
	}
}
