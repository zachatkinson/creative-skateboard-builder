<?php
/**
 * What `wp_die()` was given, past its message.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use WPDieException;

/**
 * The test suite's handler throws the message and the status alone, so a stop's link back (`back_link`) was never
 * read (the 1.14.0 rotation read's ROT-A-503). This handler, ahead of the suite's, keeps the arguments too.
 */
final class DiedWith {

	/**
	 * The arguments `wp_die()` was given while `$run` ran; empty where it was not called.
	 *
	 * @param callable(): mixed $run What stops.
	 * @return array<mixed>
	 */
	public static function args( callable $run ): array {
		$given   = array();
		$stop    = static function ( mixed $message, mixed $title = '', mixed $args = array() ) use ( &$given ): never {
			$given = is_array( $args ) ? $args : array();
			$code  = is_array( $args ) && is_int( $args['response'] ?? null ) ? $args['response'] : 0;
			throw new WPDieException( is_string( $message ) ? $message : '', $code ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- caught below.
		};
		$handler = static fn(): \Closure => $stop;
		add_filter( 'wp_die_handler', $handler, 100 );
		try {
			$run();
		} catch ( WPDieException $stopped ) {
			// Stopped, as it should be: what it was given is kept, its status with it.
			$given += array( 'response' => $stopped->getCode() );
		} finally {
			remove_filter( 'wp_die_handler', $handler, 100 );
		}
		return $given;
	}
}
