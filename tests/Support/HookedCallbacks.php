<?php
/**
 * The callbacks hooked in WordPress, walked once for every test that reads them.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use Closure;
use CreativeBranding\SkateboardBuilder\Adapter\KeptPartFacts;
use ReflectionFunction;
use WP_Hook;

/**
 * One walk of `$wp_filter`, where three tests and `IntegrationTestCase::freshMailer()` each wrote their own (the
 * whole-tests read's T3-9).
 */
final class HookedCallbacks {

	/**
	 * Each callback on a hook, or on every hook, with the hook's name and the callback's priority.
	 *
	 * @param string|null $name The hook, or null for every hook.
	 * @return \Generator<int, array{name: string, priority: int, function: mixed}>
	 */
	public static function each( ?string $name = null ): \Generator {
		$hooks = null === $name ? $GLOBALS['wp_filter'] : array( $name => $GLOBALS['wp_filter'][ $name ] ?? null );
		foreach ( $hooks as $hook => $filter ) {
			if ( ! $filter instanceof WP_Hook ) {
				continue;
			}
			foreach ( $filter->callbacks as $priority => $callbacks ) {
				foreach ( $callbacks as $callback ) {
					yield array(
						'name'     => (string) $hook,
						'priority' => (int) $priority,
						'function' => $callback['function'],
					);
				}
			}
		}
	}

	/**
	 * Whose a callback is: its object's class or its class's name, a closure's file, or a function's name.
	 *
	 * @param mixed $function The callback.
	 */
	public static function owner( mixed $function ): string {
		if ( is_array( $function ) ) {
			return is_object( $function[0] ) ? get_class( $function[0] ) : (string) $function[0];
		}
		if ( $function instanceof Closure ) {
			return wp_normalize_path( (string) ( new ReflectionFunction( $function ) )->getFileName() );
		}
		return is_string( $function ) ? $function : '';
	}

	/**
	 * Whether a callback is the plugin's: a class of its namespace, or a closure in its folder.
	 *
	 * @param mixed $function The callback.
	 */
	public static function ours( mixed $function ): bool {
		$owner = self::owner( $function );
		return str_starts_with( $owner, 'CreativeBranding\\SkateboardBuilder\\' ) || str_starts_with( $owner, wp_normalize_path( CBUILD_PATH ) );
	}

	/**
	 * Settles the kept part rows as the request ends: each settle they hooked on `shutdown` themselves (C-68), run, and
	 * how many ran. `WooKits::settle()`, which asked it sooner, went in 1.16.0 (D-4282).
	 */
	public static function settleKeptRows(): int {
		$ran = 0;
		foreach ( self::each( 'shutdown' ) as $callback ) {
			$function = $callback['function'];
			if ( is_array( $function ) && $function[0] instanceof KeptPartFacts && 'settle' === $function[1] ) {
				$function[0]->settle();
				++$ran;
			}
		}
		return $ran;
	}
}
