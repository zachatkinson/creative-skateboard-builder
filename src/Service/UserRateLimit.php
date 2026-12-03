<?php
/**
 * How many calls one user may make in a minute.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * How many calls one signed-in user may make of the build abilities in a minute, under the shop's Rate limit, apart
 * from any address's count (D-1101). A class of its own, as 1.6.0's `RateLimit` has no such method, and a request
 * that began on 1.6.0 can hold that class (D-1352).
 *
 * @since 1.7.0
 */
final class UserRateLimit {

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param MinuteCount $count Counts each call by the minute.
	 */
	public function __construct( private MinuteCount $count ) {}

	/**
	 * Counts a call of a signed-in user's and says how long they must wait: the seconds left of the minute when they
	 * are over the limit, else 0.
	 *
	 * @since 1.7.0
	 *
	 * @param int $user The user's ID.
	 */
	public function wait( int $user ): int {
		return $this->count->of( 'user|' . $user );
	}
}
