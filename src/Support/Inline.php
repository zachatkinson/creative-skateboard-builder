<?php
/**
 * What the plugin prints inline, as the build wrote it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A script or stylesheet the plugin prints inline, from its source in assets/src/inline/: TypeScript and CSS under the
 * same checks as the rest, built to one line by tools/inline-assets.cjs (L1-15, S3-10), which writes each as a PHP
 * file that returns it. Read with `require`, so PHP's opcode cache keeps it, and no file is read at run time.
 *
 * @since 1.7.0
 */
final class Inline {

	/**
	 * The script that matches "Build a complete with this deck" to Add to cart (#133, D-377).
	 *
	 * @since 1.7.0
	 */
	public const string START_MATCH = 'start-match.ts';

	/**
	 * The script that follows the variation chosen in WooCommerce's form (S7-5).
	 *
	 * @since 1.7.0
	 */
	public const string START_FOLLOW = 'start-follow.ts';

	/**
	 * The start button's rules (#149, D-416).
	 *
	 * @since 1.7.0
	 */
	public const string START_STYLES = 'start.css';

	/**
	 * My builds' list and compare (D-412, D-411, D-528), printed on My builds alone (C-87).
	 *
	 * @since 1.7.0
	 */
	public const string MY_BUILDS_STYLES = 'my-builds.css';

	/**
	 * A source's text as the build wrote it, or an empty string where the build has not: a page then prints nothing
	 * for it, as it would with no script.
	 *
	 * @since 1.7.0
	 *
	 * @param string $file The source's name in assets/src/inline/, as one of the constants names it.
	 */
	public static function text( string $file ): string {
		$built = CBUILD_PATH . 'build/inline/' . $file . '.php';
		if ( 1 !== preg_match( '/\A[a-z0-9-]+\.(?:ts|css)\z/', $file ) || ! is_readable( $built ) ) {
			return '';
		}
		// phpcs:ignore WordPressVIPMinimum.Files.IncludingFile.UsingVariable -- A file the build wrote, its name held to a pattern above.
		return Cast::str( require $built );
	}
}
