<?php
/**
 * A customer's saved builds erased at their request.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Port\Clock;
use CreativeBranding\SkateboardBuilder\Port\ErasureMarks;
use CreativeBranding\SkateboardBuilder\Port\SavedBuildStore;
use CreativeBranding\SkateboardBuilder\Port\StoredSessions;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A customer's saved builds erased at their request through WordPress's eraser, and the time noted, so a copy kept
 * for Undo from before it is not brought back (S9-1, D-1105). A class of its own, as 1.6.0's `SavedBuilds` has no such
 * methods, and a request that began on 1.6.0 can hold that class (D-1352).
 *
 * @since 1.7.0
 */
final class ErasedBuilds {

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param SavedBuildStore $store    The saved builds.
	 * @param ErasureMarks    $marks    When each customer's builds were erased.
	 * @param Clock           $clock    The time.
	 * @param StoredSessions  $sessions Each customer's stored shop session, for the copy a Delete keeps for Undo.
	 */
	public function __construct( private SavedBuildStore $store, private ErasureMarks $marks, private Clock $clock, private StoredSessions $sessions ) {}

	/**
	 * Erase every build of a customer's, at their request through WordPress's eraser, and note the time, so a copy
	 * kept for Undo from before it can no longer be brought back (S9-1). How many builds there were.
	 *
	 * @since 1.7.0
	 *
	 * @param int $user The customer's user ID.
	 */
	public function erase( int $user ): int {
		if ( $user < 1 ) {
			return 0;
		}
		$this->marks->markErased( $user, $this->clock->now()->getTimestamp() );
		return $this->store->forget( $user );
	}

	/**
	 * Whether a build the customer deleted is still kept whole for Undo in their stored session, where it stays until
	 * it is next read or the session ends. Past an erasure it can no longer be brought back, but it is kept, so the
	 * eraser reports it (SEC-11, D-1769).
	 *
	 * @since 1.7.0
	 *
	 * @param int $user The customer's user ID.
	 */
	public function copyKept( int $user ): bool {
		return $this->sessions->holds( $user, UndoStore::KEY );
	}

	/**
	 * Whether a customer's builds were erased at or after a time, such as a build's Delete. An erasure before it can
	 * matter to no copy kept then or later, so its time is forgotten as it is read.
	 *
	 * @since 1.7.0
	 *
	 * @param int $user The customer's user ID.
	 * @param int $time The time, in UTC seconds.
	 */
	public function since( int $user, int $time ): bool {
		$at = $user > 0 ? $this->marks->erased( $user ) : null;
		if ( null === $at ) {
			return false;
		}
		if ( $at < $time ) {
			$this->marks->markErased( $user, null );
			return false;
		}
		return true;
	}
}
