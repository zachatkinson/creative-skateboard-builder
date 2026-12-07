<?php
/**
 * A queue's actions, deleted a page at a time.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Install;

use Closure;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads a page of actions and deletes each, until a page comes back short. QueueGroups::clear() hands it Action
 * Scheduler's store.
 *
 * @since 1.9.0 Until 1.8.0, part of QueueGroups::clear() (TEST-1, D-2141).
 */
final class QueuePages {

	/**
	 * How many actions are read and deleted at a time.
	 *
	 * @since 1.9.0
	 */
	public const int PAGE = 500;

	/**
	 * Delete a page of actions at a time until a page comes back short.
	 *
	 * @since 1.9.0
	 *
	 * @param Closure(): mixed      $page   The next page's IDs, as the store answers; anything but a list is none.
	 * @param Closure(string): void $delete Delete one action, by its ID.
	 */
	public static function drain( Closure $page, Closure $delete ): void {
		do {
			$ids = $page();
			$ids = is_array( $ids ) ? $ids : array();
			foreach ( $ids as $id ) {
				$delete( is_scalar( $id ) ? (string) $id : '' );
			}
			$more = count( $ids ) === self::PAGE;
		} while ( $more );
	}
}
