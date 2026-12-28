<?php
/**
 * The state route's Server-Timing header.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Rest;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The header's words, which the route's callback wrote inline (the 1.14.0 audit's ADM-407): `cbuild-route` in
 * milliseconds and `cbuild-queries` (#90), then each phase of the answer that ran, in the order it first ran (#125,
 * D-365).
 *
 * @since 1.14.0
 */
final class ServerTiming {

	/**
	 * The header's value.
	 *
	 * @since 1.14.0
	 *
	 * @param float                $route   The route's time, in milliseconds.
	 * @param int                  $queries The queries it ran.
	 * @param array<string, float> $phases  Each phase's time, in milliseconds, in the order each first ran.
	 */
	public static function of( float $route, int $queries, array $phases ): string {
		$timing = sprintf( 'cbuild-route;dur=%.1F, cbuild-queries;desc="%d"', $route, $queries );
		foreach ( $phases as $phase => $took ) {
			$timing .= sprintf( ', cbuild-%s;dur=%.1F', $phase, $took );
		}
		return $timing;
	}
}
