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
 * deck lines' reviews is `Pending`. The one rule for the list (D-4070): every status of the shop's but waiting for
 * payment and those that have ended (`OrderEnd`), whose review staff can't decide, so a status the shop added is
 * listed. It is not the "Graphic waiting for approval" email's placed, which is WooCommerce's own moves into
 * processing, on hold or completed: the two agree on WooCommerce's statuses and part on a shop's own.
 *
 * @since 1.14.0
 */
final class ToApprove {

	/**
	 * The statuses, without `wc-`, whose orders the list leaves out: waiting for payment, and those `OrderEnd` names.
	 *
	 * @since 1.14.0
	 */
	private const array LEFT_OUT = array( 'pending', ...OrderEnd::STATUSES );

	/**
	 * Whether an order waits for staff: one of its lines' reviews, as stored, reads as waiting.
	 *
	 * @since 1.14.0
	 *
	 * @param mixed ...$stored Each deck line's review, as stored.
	 */
	public static function waits( mixed ...$stored ): bool {
		foreach ( $stored as $review ) {
			if ( false === Review::read( $review )?->decided() ) {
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
