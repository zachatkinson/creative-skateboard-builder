<?php
/**
 * Work on a line's graphic done under the line's hold.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use Closure;
use CreativeBranding\SkateboardBuilder\Port\Clock;
use CreativeBranding\SkateboardBuilder\Port\ReviewLocks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One request at a time on a line's graphic: staff's approval or refusal (D-2691, D-2830) and the mark paid back
 * (D-3176) each take the line's hold, answer Busy where another request has it, and let go of it after, whatever the
 * work did. `GraphicApproval` and `GraphicPayBack` each wrote it (the 1.11.0 audit's ALL-C-6, D-3334). A class of its
 * own, as `GraphicApproval` is 1.10.0's (D-1351).
 *
 * @since 1.11.0
 */
final class ReviewHold {

	/**
	 * The work's answer, done with the line held; or Busy, the work not done, where another request holds it.
	 *
	 * @since 1.11.0
	 *
	 * @template T
	 * @param ReviewLocks  $locks The lines' holds.
	 * @param Clock        $clock The time, which a hold is taken at.
	 * @param int          $order The order's ID.
	 * @param int          $item  The line's ID.
	 * @param Closure(): T $work  The work.
	 * @param T            $busy  The answer where the line is held already.
	 * @return T
	 */
	public static function during( ReviewLocks $locks, Clock $clock, int $order, int $item, Closure $work, mixed $busy ): mixed {
		if ( ! $locks->lock( $order, $item, $clock->now()->getTimestamp() ) ) {
			return $busy;
		}
		try {
			return $work();
		} finally {
			$locks->unlock( $order, $item );
		}
	}
}
