<?php
/**
 * A queue's actions, deleted a page at a time.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Install;

use Closure;
use InvalidArgumentException;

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
	public const PAGE = 500;

	/**
	 * Delete a page of actions at a time until a page comes back short.
	 *
	 * @since 1.9.0
	 *
	 * @param Closure(): mixed      $page   The next page's IDs, as the store answers; anything but a list is none.
	 * @param Closure(string): void $delete Delete one action, by its ID; an `InvalidArgumentException` it throws says
	 *                                      the action was gone already.
	 */
	public static function drain( Closure $page, Closure $delete ): void {
		$missing = array();
		do {
			$ids = $page();
			$ids = is_array( $ids ) ? $ids : array();
			$new = 0;
			foreach ( $ids as $id ) {
				$id   = is_scalar( $id ) ? (string) $id : '';
				$new += isset( $missing[ $id ] ) ? 0 : 1;
				try {
					$delete( $id );
				} catch ( InvalidArgumentException $gone ) {
					// Action Scheduler's store throws this where the row is already gone, as when a queue runner's cleaner
					// deleted it since the page was read: gone is what was asked for, and the rest are still deleted (the
					// whole pass's ALL-G-1, D-2838).
					$missing[ $id ] = true;
				}
			}
			// A full page of nothing but IDs already found missing would be read again without end.
			$more = count( $ids ) === self::PAGE && $new > 0;
		} while ( $more );
	}
}
