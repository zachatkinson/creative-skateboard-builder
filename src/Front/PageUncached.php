<?php
/**
 * The page caches told to keep this page out.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `DONOTCACHEPAGE`, the constant the page caches read, defined where it is not yet (D-2962): for a build link's page
 * whose share card waits for its picture (`ShareHooks`, D-212), and a page that holds a customer's nonce
 * (`SaveBuildState`, spec: Security). Each wrote the define with its note (the 1.14.0 whole read's FRT-206).
 *
 * @since 1.14.0
 */
final class PageUncached {

	/**
	 * Tell the page caches to keep this page out.
	 *
	 * @since 1.14.0
	 */
	public static function now(): void {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- The page caches' own constant, which they read by this name.
		}
	}
}
