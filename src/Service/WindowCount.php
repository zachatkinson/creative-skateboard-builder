<?php
/**
 * A sender's requests counted in a fixed window of time.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Port\Tally;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The one count behind the plugin's limits (the release audit's COH-3, D-2286): the builder's by the minute
 * (`MinuteCount`), the placements' by the minute (`PlacementRate`) and the uploads' by the hour (`UploadRate`). What is
 * kept is a hash of the count's name, the window and the sender under the site's secret, cut to 40 characters, never
 * the sender. Static, so `MinuteCount`, which 1.8.0 ships, uses it with no new collaborator (D-1351).
 *
 * @since 1.9.0
 */
final class WindowCount {

	/**
	 * Count one more request, and the seconds to wait where the count is past the most: the rest of the window.
	 *
	 * @since 1.9.0
	 *
	 * @param Tally  $tally  Where counts are kept.
	 * @param int    $now    The time, in seconds.
	 * @param string $name   The count's own name, before the window in what is hashed, '' for the builder's.
	 * @param string $who    The sender.
	 * @param int    $window The window, in seconds.
	 * @param int    $most   The most requests a window takes.
	 * @param int    $keep   How long a count is kept, in seconds.
	 */
	public static function wait( Tally $tally, int $now, string $name, string $who, int $window, int $most, int $keep ): int {
		$key   = substr( hash_hmac( 'sha256', $name . intdiv( $now, $window ) . '|' . $who, $tally->salt() ), 0, 40 );
		$count = $tally->add( $key, $keep );
		return $count > $most ? $window - $now % $window : 0;
	}
}
