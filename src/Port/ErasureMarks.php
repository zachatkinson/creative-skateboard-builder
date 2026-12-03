<?php
/**
 * When a customer's saved builds were erased.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * When a customer's saved builds were last erased, kept so Undo brings back no build deleted before (S9-1, D-1105).
 * An interface of its own, beside `SavedBuildStore`, as 1.6.0's `SavedBuildStore` has no such methods, and a request
 * that began on 1.6.0 can hold that interface or its repository (D-1352). `SavedBuildRepository` implements both.
 *
 * @since 1.7.0
 */
interface ErasureMarks {

	/**
	 * When a customer's saved builds were last erased, in UTC seconds, or null when they never were or the time was
	 * forgotten (S9-1).
	 *
	 * @since 1.7.0
	 *
	 * @param int $user The customer's user ID.
	 */
	public function erased( int $user ): ?int;

	/**
	 * Note when a customer's saved builds were erased, or forget the time with null.
	 *
	 * @since 1.7.0
	 *
	 * @param int      $user The customer's user ID.
	 * @param int|null $at   The time, in UTC seconds, or null.
	 */
	public function markErased( int $user, ?int $at ): void;
}
