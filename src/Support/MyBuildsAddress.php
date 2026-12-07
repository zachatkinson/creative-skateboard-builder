<?php
/**
 * My builds' address, as the shop sets it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The endpoint My builds is at under My account: the shop's field in WooCommerce > Settings > Advanced > Account
 * endpoints, `my-builds` where it was never saved, so an update keeps the address a shop has (#208, D-2192). In a
 * class of its own, not `Options`, which the previous release ships (docs/STANDARDS.md: Members across an update), and
 * untyped, as uninstall.php loads it below the floor (gate 39).
 *
 * @since 1.9.0
 */
final class MyBuildsAddress {

	/**
	 * The option the field is saved in, a slug.
	 *
	 * @since 1.9.0
	 */
	public const OPTION = 'cbuild_my_builds_endpoint';

	/**
	 * The address where none is saved, the one before 1.9.0.
	 *
	 * @since 1.9.0
	 */
	public const DEFAULT = 'my-builds';

	/**
	 * The endpoint the shop set.
	 *
	 * @since 1.9.0
	 */
	public static function slug(): string {
		return self::of( get_option( self::OPTION, self::DEFAULT ) );
	}

	/**
	 * What is saved, made a slug as WooCommerce makes its own endpoints (`wc_sanitize_endpoint_slug()`,
	 * includes/wc-formatting-functions.php:1651), or `my-builds` where nothing a slug is made of is.
	 *
	 * @since 1.9.0
	 *
	 * @param mixed $saved What the option holds, or the field sent.
	 */
	public static function of( $saved ): string {
		$slug = is_string( $saved ) ? sanitize_title( $saved ) : '';
		return '' === $slug ? self::DEFAULT : $slug;
	}
}
