<?php
/**
 * D-1120's boundary around an ability's callback.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Abilities;

use Closure;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Rest\RouteGuard;
use Throwable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Holds an ability's callback inside the state route's boundary (D-1120, D-2284): a throw it did not expect reached
 * WordPress's own catch, which answers `ability_callback_exception` with the failure's message to anyone signed in,
 * and the plugin logged nothing (the 1.14.0 rotation read's ROT-A-301). It is answered `cbuild_unavailable` in plain
 * words and logged once an hour for its class, by its class and code, never its message (SEC-4, D-2030).
 *
 * @since 1.14.0
 */
final class AbilityGuard {

	/**
	 * The callback, held inside the boundary. WordPress passes the input only to an ability with an input schema
	 * (class-wp-ability.php, `invoke_callback()`), and a method that takes none ignores it.
	 *
	 * @since 1.14.0
	 *
	 * @param callable                 $run    The ability's callback.
	 * @param (Closure(): Logger)|null $logger The plugin's log, built only where something failed; none in a copy an
	 *                                         earlier release's container built, which answers but logs nothing.
	 */
	public static function around( callable $run, ?Closure $logger ): Closure {
		return static function ( mixed $input = null ) use ( $run, $logger ): mixed {
			try {
				return $run( $input );
			} catch ( Throwable $failure ) {
				return RouteGuard::failed( null === $logger ? null : $logger(), 'ability_', 'An ability could not answer.', $failure );
			}
		};
	}
}
