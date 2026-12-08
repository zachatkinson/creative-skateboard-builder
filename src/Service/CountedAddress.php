<?php
/**
 * What a request's sender is counted as.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The address a request is counted by, for the builder's rate limit and the graphics' hourly count (spec: Security;
 * D-2220): `RateLimit`'s own reading until 1.9.0, in a class of its own so both read it alike (docs/STANDARDS.md:
 * Members across an update).
 *
 * - A proxy's header may list several addresses. The last is the one the shop's own proxy wrote; the ones before it
 *   are whatever the visitor sent, so they are not read.
 * - An IPv6 address counts as its /64, which is what one visitor is given: a limit per single address would be no
 *   limit to anyone holding a /64.
 * - A header that holds no address falls back to the connection's own, and a request with no address at all shares
 *   one count with every other such request.
 *
 * @since 1.9.0
 */
final class CountedAddress {

	/**
	 * What an IPv4 address written as IPv6 starts with: ten empty bytes and two full ones.
	 */
	private const string MAPPED = "\0\0\0\0\0\0\0\0\0\0\xff\xff";

	/**
	 * What a sender is counted as, in hex: the trusted proxy's address where it names one, the connection's otherwise,
	 * or an empty string.
	 *
	 * @since 1.9.0
	 *
	 * @param string $remote    The connection's own address.
	 * @param string $forwarded What the trusted proxy header holds, or an empty string when the shop names none.
	 */
	public static function of( string $remote, string $forwarded = '' ): string {
		return self::address( $forwarded ) ?? self::address( $remote ) ?? '';
	}

	/**
	 * What an address is counted as: an IPv4 address whole, an IPv6 address by its /64, or null when the text holds
	 * no address. Of a list, the last entry is read.
	 *
	 * @param string $text An address, or a proxy's list of them.
	 */
	private static function address( string $text ): ?string {
		$parts  = explode( ',', $text );
		$last   = trim( $parts[ count( $parts ) - 1 ] );
		$packed = false === filter_var( $last, FILTER_VALIDATE_IP ) ? false : inet_pton( $last );
		if ( false === $packed ) {
			return null;
		}
		// An IPv4 address written as IPv6 (::ffff:192.0.2.1) is that IPv4 address. Otherwise the first eight bytes: an
		// IPv4 address has four, so it is whole.
		return str_starts_with( $packed, self::MAPPED ) ? bin2hex( substr( $packed, 12 ) ) : bin2hex( substr( $packed, 0, 8 ) );
	}
}
