<?php
/**
 * An address's origin, as a browser compares two.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The 1.14.0 audit's ADM-203 (D-4148): the scheme and host in lower case and the port, the scheme's own where it is
 * left out, so `https://shop:443` and `https://shop` are one origin, as D-3411 has the builder's same-origin check read
 * them. A home outside Front, which the Catalogue check may not reach.
 *
 * @since 1.14.0
 */
final class Origin {

	/**
	 * The address's origin, or null where it names no host.
	 *
	 * @since 1.14.0
	 *
	 * @param string $address The address.
	 * @param string $scheme  The scheme an address that leaves it out is read with: '' for none.
	 * @return array{string, string, int|null}|null
	 */
	public static function of( string $address, string $scheme = '' ): ?array {
		$parts = wp_parse_url( $address );
		if ( ! is_array( $parts ) || ! isset( $parts['host'] ) ) {
			return null;
		}
		$scheme = strtolower( $parts['scheme'] ?? $scheme );
		$port   = Cast::int( $parts['port'] ?? null );
		return array( $scheme, strtolower( $parts['host'] ), 0 === $port ? self::port( $scheme ) : $port );
	}

	/**
	 * A web scheme's own port, which an address may leave out, or null for another scheme, which has none.
	 *
	 * @param string $scheme The scheme, lower case.
	 */
	private static function port( string $scheme ): ?int {
		return match ( $scheme ) {
			'http'  => 80,
			'https' => 443,
			default => null,
		};
	}
}
