<?php
/**
 * Why a pick the server did not find is refused.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Fit\BuildProblem;
use CreativeBranding\SkateboardBuilder\Domain\Fit\Problem;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A pick the server did not find among its slot's parts is refused: for a slot the kit lacks, as no slot of the kit's;
 * otherwise as no part of its slot. One home, which the build's state and the cart's check ask (the whole service
 * read's W1-9, D-3928), so the two cannot classify one pick two ways. A class of its own, as `BuildProblem` is the
 * domain's and both callers are earlier releases' (D-1351).
 *
 * @since 1.13.0
 */
final class UnfoundPick {

	/**
	 * The pick's problem.
	 *
	 * @since 1.13.0
	 *
	 * @param bool     $slotKnown Whether the kit has the slot.
	 * @param string   $slot      The slot's key, as sent.
	 * @param int|null $part      The part's ID, or null where what was sent is no ID.
	 */
	public static function problem( bool $slotKnown, string $slot, ?int $part ): BuildProblem {
		return new BuildProblem( $slotKnown ? Problem::PartNotInSlot : Problem::SlotUnknown, $slot, $part );
	}
}
