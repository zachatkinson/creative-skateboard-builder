<?php
/**
 * Every log line the integration suite writes, kept for the check that none names a person (S9-3, S13-2).
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use CreativeBranding\SkateboardBuilder\Support\Options;
use WC_Log_Handler_Interface;

/**
 * A WooCommerce log handler the bootstrap adds beside the site's own. It keeps the plugin's lines, and
 * IntegrationTestCase::tear_down() asks it, after each test, whether any holds an email or IP address (docs/AUDIT.md:
 * "a test that log lines written during the suites contain no email address or IP address").
 */
final class LogCollector implements WC_Log_Handler_Interface {

	/**
	 * The plugin's lines since the last check: the message and the context, as JSON.
	 *
	 * @var list<string>
	 */
	public static array $lines = array();

	/**
	 * The plugin's entries since a test last emptied them, each whole: its level, its message and its context
	 * (the 1.7.0 release audit's COH-11). The check for a person's address reads `$lines`.
	 *
	 * @var list<array{level: string, message: string, context: array<string, mixed>}>
	 */
	public static array $entries = array();

	/**
	 * Keeps a line of the plugin's source.
	 *
	 * @param int    $timestamp When.
	 * @param string $level     Its level.
	 * @param string $message   The line.
	 * @param array  $context   Its context.
	 */
	public function handle( $timestamp, $level, $message, $context ): bool {
		if ( Options::LOG_SOURCE === ( $context['source'] ?? '' ) ) {
			self::$lines[]   = $message . ' ' . (string) wp_json_encode( $context );
			self::$entries[] = array(
				'level'   => (string) $level,
				'message' => (string) $message,
				'context' => is_array( $context ) ? $context : array(),
			);
		}
		return true;
	}

	/**
	 * The lines kept since the last call that hold an email address or an IP address, and forgets every line and entry.
	 *
	 * @return list<string>
	 */
	public static function personal(): array {
		$found         = array_values( array_filter( self::$lines, PersonalText::names( ... ) ) );
		self::$lines   = array();
		self::$entries = array();
		return $found;
	}
}
