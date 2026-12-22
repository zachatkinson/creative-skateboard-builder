<?php
/**
 * Whether an order has a shopper's graphic waiting for staff, and which orders the list of them reads.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

use function in_array;
use function str_starts_with;
use function substr;

/**
 * #391 (D-4065): the Overview's graphics to approve, and the Orders list's filter, read an order meta flag the review
 * sets and clears, as no query lists every line's review. The one rule for the flag: an order waits while any of its
 * deck lines' reviews is `Pending`. The one rule for the list: a placed order, as "Graphic waiting for approval" has
 * placed, so neither one waiting for payment nor one that has ended (`OrderEnd`), whose review staff can't decide.
 *
 * @since 1.14.0
 */
final class ToApprove {

	/**
	 * The statuses, without `wc-`, whose orders the list leaves out: waiting for payment, and those `OrderEnd` names.
	 *
	 * @since 1.14.0
	 */
	public const array LEFT_OUT = array( 'pending', ...OrderEnd::STATUSES );

	/**
	 * Whether an order waits for staff: one of its lines' reviews, as stored, reads as waiting.
	 *
	 * @since 1.14.0
	 *
	 * @param mixed ...$stored Each deck line's review, as stored.
	 */
	public static function waits( mixed ...$stored ): bool {
		foreach ( $stored as $review ) {
			if ( ReviewState::Pending === Review::read( $review )?->state ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * The statuses the list reads, of the shop's: each but those left out, a status the shop added kept.
	 *
	 * @since 1.14.0
	 *
	 * @param list<string> $statuses The shop's order statuses, with `wc-` or without.
	 * @return list<string>
	 */
	public static function listed( array $statuses ): array {
		$kept = array();
		foreach ( $statuses as $status ) {
			if ( ! in_array( str_starts_with( $status, 'wc-' ) ? substr( $status, 3 ) : $status, self::LEFT_OUT, true ) ) {
				$kept[] = $status;
			}
		}
		return $kept;
	}
}
