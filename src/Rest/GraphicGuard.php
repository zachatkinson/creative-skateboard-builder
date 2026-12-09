<?php
/**
 * The graphics routes' answer to a failure they did not expect.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Rest;

use Closure;
use CreativeBranding\SkateboardBuilder\Port\Logger;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `RouteGuard`, with the graphics routes' own mark and line, written once for the upload, read, delete, place and
 * take-off callbacks (A4's audit, Routes F8, D-2698).
 *
 * @since 1.10.0
 */
final class GraphicGuard {

	/**
	 * A graphics route's callback, held inside the boundary.
	 *
	 * @since 1.10.0
	 *
	 * @param callable          $callback The route's callback, given the request.
	 * @param Closure(): Logger $logger   The plugin's log, built only where something failed.
	 */
	public static function around( callable $callback, Closure $logger ): Closure {
		return RouteGuard::around( $callback, $logger, 'graphic_route_', 'The graphics route could not answer.' );
	}
}
