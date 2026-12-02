<?php
/**
 * Where the 3D view's images come from.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Check;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The host the 3D view's images come from, where it is not the shop's own and a kit offers the view. The view draws
 * another host's image only where that host allows the shop to (D-592; F54, #193; D-633), so the Catalogue check says
 * so.
 *
 * @since 1.7.0 From 1.5.0 to 1.6.0, `CheckScreen::elsewhere()`.
 */
final class ImageHost {

	/**
	 * The uploads' host, where it is not the shop's own and a kit offers the 3D view; '' otherwise.
	 *
	 * @since 1.7.0
	 *
	 * @param array<int, array{name: string, kit: Kit}> $kits The kits that read, by ID.
	 */
	public static function elsewhere( array $kits ): string {
		if ( array() === array_filter( $kits, static fn( array $kit ): bool => $kit['kit']->settings->view3d ) ) {
			return '';
		}
		$uploads = wp_get_upload_dir();
		$base    = is_string( $uploads['baseurl'] ?? null ) ? $uploads['baseurl'] : '';
		$theirs  = self::origin( $base );
		if ( '' === $theirs || self::origin( home_url( '/' ) ) === $theirs ) {
			return '';
		}
		return (string) wp_parse_url( $base, PHP_URL_HOST );
	}

	/**
	 * An address's origin: its scheme, host and port, in lower case; '' where it has no host.
	 *
	 * @param string $url The address.
	 */
	private static function origin( string $url ): string {
		$parts = wp_parse_url( $url );
		if ( ! is_array( $parts ) || ! isset( $parts['host'] ) ) {
			return '';
		}
		return strtolower( ( $parts['scheme'] ?? 'https' ) . '://' . $parts['host'] . ( isset( $parts['port'] ) ? ':' . $parts['port'] : '' ) );
	}
}
