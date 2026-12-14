<?php
/**
 * The admin's styles, printed inline from their stylesheets.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin;

use CreativeBranding\SkateboardBuilder\Support\Inline;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Prints an admin screen's styles inline, on a handle of the plugin's own with no file: WordPress prints what is added
 * to it and asks for nothing (D-450). Each screen's rules are a stylesheet in assets/src/inline/, under Stylelint, which
 * the build writes as one line (`Support\Inline`, L2-29); the constants name them.
 *
 * @since 1.7.0
 */
final class InlineStyles {

	/**
	 * The header and its tabs, on every one of the plugin's screens (D-1020).
	 *
	 * @since 1.7.0
	 */
	public const string HEADER = 'admin-header.css';

	/**
	 * A wide table that scrolls inside its own box: the Catalogue check's and the import's.
	 *
	 * @since 1.7.0
	 */
	public const string SCROLL = 'admin-scroll.css';

	/**
	 * The Catalogue check's run, whose markup 1.7.0's one table of findings left: no rule of it styles anything the
	 * screen prints, so the screen adds it no longer (COH-D-17, D-2361).
	 *
	 * @since 1.7.0
	 * @api For a request that began on 1.8.0, whose `CheckScreen` adds it (D-1351). It stays while a release a shop
	 *      updates from reads it.
	 */
	public const string CHECK = 'admin-check.css';

	/**
	 * The import's steps, its file control and its export.
	 *
	 * @since 1.7.0
	 */
	public const string IMPORT = 'admin-import.css';

	/**
	 * A maker's chart's form with no script.
	 *
	 * @since 1.7.0
	 */
	public const string SPEC_TABLES = 'admin-spec-tables.css';

	/**
	 * A kit's Build tab.
	 *
	 * @since 1.7.0
	 */
	public const string BUILD_TAB = 'admin-build-tab.css';

	/**
	 * A part's Part specs panel.
	 *
	 * @since 1.7.0
	 */
	public const string PART_SPECS = 'admin-part-specs.css';

	/**
	 * Register a handle with no file, add the stylesheets to it in order, and enqueue it.
	 *
	 * @since 1.7.0
	 *
	 * @param string       $handle The handle, the plugin's own.
	 * @param list<string> $needs  The handles it is printed after.
	 * @param string       ...$sheets The stylesheets, as the constants name them.
	 */
	public static function add( string $handle, array $needs, string ...$sheets ): void {
		wp_register_style( $handle, false, $needs, CBUILD_VERSION );
		wp_add_inline_style( $handle, implode( '', array_map( Inline::text( ... ), $sheets ) ) );
		wp_enqueue_style( $handle );
	}
}
