<?php
/**
 * The routes' answer to a failure they did not expect.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Rest;

use Closure;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Service\ThrownContext;
use Throwable;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * D-1120's boundary, once, for every route of the plugin's (the DRY/SOLID audit's COH-B4-17, D-2284): a failure a
 * callback did not expect is logged once an hour for its class, by its class and code, never its message, which may
 * quote what a plugin put in it, a shopper's address among it (SEC-4, D-2030), and answered `cbuild_unavailable` in
 * plain words that name nothing of it. The state route and the graphics routes answer through it.
 *
 * @since 1.9.0
 */
final class RouteGuard {

	/**
	 * A route's callback, held inside the boundary: its answer, or the answer to its failure.
	 *
	 * @since 1.9.0
	 *
	 * @param callable          $callback The route's callback, given the request.
	 * @param Closure(): Logger $logger   The plugin's log, built only where something failed.
	 * @param string            $mark     The once-an-hour mark's prefix, the route's own.
	 * @param string            $said     The log's line.
	 */
	public static function around( callable $callback, Closure $logger, string $mark, string $said ): Closure {
		return static function ( mixed $request ) use ( $callback, $logger, $mark, $said ): mixed {
			try {
				return $callback( $request );
			} catch ( Throwable $failure ) {
				return self::failed( $logger(), $mark, $said, $failure );
			}
		};
	}

	/**
	 * The answer to a failure, said in the log once an hour for its class. The mark is the failure's class, never
	 * anything the request named, so a failing route writes one row however many ask (SEC-7, D-1766).
	 *
	 * @since 1.9.0
	 *
	 * @param Logger|null          $logger  Where it is said, where there is one.
	 * @param string               $mark    The mark's prefix.
	 * @param string               $said    The log's line.
	 * @param Throwable            $failure What failed.
	 * @param array<string, mixed> $context What else the line names, checked or not.
	 */
	public static function failed( ?Logger $logger, string $mark, string $said, Throwable $failure, array $context = array() ): WP_Error {
		$logger?->hourly(
			$mark . md5( $failure::class ),
			Logger::ERROR,
			$said,
			$context + ThrownContext::of( $failure )
		);
		return BuildArguments::unavailable();
	}
}
