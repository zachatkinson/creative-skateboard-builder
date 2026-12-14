<?php
/**
 * Whether text names a person, for the checks on the log lines both suites write.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

/**
 * One rule for docs/AUDIT.md's "a test that log lines written during the suites contain no email address or IP
 * address": the integration suite's LogCollector and the unit suite's FakeLogger both ask it (the 1.11.0 release
 * audit's ALL-K-8).
 */
final class PersonalText {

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
