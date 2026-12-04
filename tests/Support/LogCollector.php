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
		$found         = array_values( array_filter( self::$lines, self::names( ... ) ) );
		self::$lines   = array();
		self::$entries = array();
		return $found;
	}

	/**
	 * Whether a line holds an email address, an IPv4 address, or an IPv6 address of three groups or more.
	 *
	 * @param string $line The line.
	 */
	public static function names( string $line ): bool {
		if ( 1 === preg_match( '/[a-z0-9._%+-]+@[a-z0-9-]+(\.[a-z0-9-]+)*\.[a-z]{2,}/i', $line ) ) {
			return true;
		}
		foreach ( preg_split( '/[^0-9a-f:.]+/i', $line ) ?: array() as $word ) {
			$word = rtrim( $word, '.' );
			$ipv4 = 1 === preg_match( '/\A\d{1,3}(\.\d{1,3}){3}\z/', $word );
			$ipv6 = substr_count( $word, ':' ) >= 2 && preg_match_all( '/[0-9a-f]{1,4}/i', $word ) >= 3;
			if ( ( $ipv4 || $ipv6 ) && false !== filter_var( $word, FILTER_VALIDATE_IP ) ) {
				return true;
			}
		}
		return false;
	}
}
