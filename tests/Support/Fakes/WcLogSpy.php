<?php
/**
 * A WooCommerce logger that keeps what it is asked to write, for a test that puts it in WooCommerce's place.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support\Fakes;

use WC_Log_Levels;
use WC_Logger_Interface;

/**
 * Given to `woocommerce_logging_class`: each `log()` kept whole, its level, message and context; every other method
 * writes nothing, as `wc_get_logger()->log()` is what the plugin's Logger calls.
 */
final class WcLogSpy implements WC_Logger_Interface {

	/**
	 * The lines written.
	 *
	 * @var list<array{level: string, message: string, context: array<mixed>}>
	 */
	public array $entries = array();

	/**
	 * Gives this spy to WooCommerce as its logger, for the rest of the test.
	 */
	public static function given(): self {
		$spy = new self();
		add_filter( 'woocommerce_logging_class', static fn() => $spy );
		return $spy;
	}

	/**
	 * Writes nothing, and says so.
	 *
	 * @param string $handle  The log's handle.
	 * @param string $message The message.
	 * @param string $level   The level.
	 */
	public function add( $handle, $message, $level = WC_Log_Levels::NOTICE ): bool {
		return false;
	}

	public function log( $level, $message, $context = array() ) {
		$this->entries[] = array(
			'level'   => $level,
			'message' => $message,
			'context' => $context,
		);
	}

	public function emergency( $message, $context = array() ) {}

	public function alert( $message, $context = array() ) {}

	public function critical( $message, $context = array() ) {}

	public function error( $message, $context = array() ) {}

	public function warning( $message, $context = array() ) {}

	public function notice( $message, $context = array() ) {}

	public function info( $message, $context = array() ) {}

	public function debug( $message, $context = array() ) {}
}
