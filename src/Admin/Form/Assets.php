<?php
/**
 * The admin kit's loader, under the name 1.6.0's screens call it by.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Form;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 1.6.0's screens load the admin kit through this class (`BuildTab`, `CheckScreen`, `ImportScreen`, `SettingsHooks`,
 * `SpecTablesScreen` and `PartSpecsPanel` at v1.6.0), and their code may run on this release's classes in the update's
 * request (D-208, D-1450). Each member passes to KitAssets, which holds the code since 1.7.0 (the cohesion review's
 * C-61); 1.7.0's container still lists it, so the class goes in 1.11.0 (D-2015).
 *
 * @since 1.5.0
 * @deprecated 1.7.0 KitAssets.
 */
final class Assets {

	/**
	 * The handle of the kit's stylesheet.
	 *
	 * @api 1.6.0's screens' callers may read it.
	 */
	public const STYLE = KitAssets::STYLE;

	/**
	 * The handle of the script every screen shares (D-681).
	 *
	 * @api 1.6.0's screens' callers may read it.
	 */
	public const SCRIPT = KitAssets::SCRIPT;

	/**
	 * Loads a screen's script, the script the screens share, and the kit's styles: `KitAssets::enqueue()`.
	 *
	 * @since 1.5.0
	 * @deprecated 1.7.0 KitAssets::enqueue().
	 *
	 * @api 1.6.0's screens call it.
	 *
	 * @param string                 $screen The screen's entry.
	 * @param string                 $dir    The plugin's folder, with a trailing slash.
	 * @param string                 $url    The plugin's URL, with a trailing slash.
	 * @param list<non-empty-string> $also   Scripts of the page's own the screen's script runs after.
	 */
	public static function enqueue( string $screen, string $dir, string $url, array $also = array() ): bool {
		return KitAssets::enqueue( $screen, $dir, $url, $also );
	}

	/**
	 * Loads what a screen's script needs for another script of the page to load it later: `KitAssets::later()`.
	 *
	 * @since 1.5.0
	 * @deprecated 1.7.0 KitAssets::later().
	 *
	 * @api 1.6.0's PartSpecsPanel calls it.
	 *
	 * @param string $screen The screen's entry.
	 * @param string $dir    The plugin's folder, with a trailing slash.
	 * @param string $url    The plugin's URL, with a trailing slash.
	 * @param string $host   The handle of the script that loads it.
	 */
	public static function later( string $screen, string $dir, string $url, string $host ): bool {
		return KitAssets::later( $screen, $dir, $url, $host );
	}

	/**
	 * The addresses of a screen's scripts, in the order they run: `KitAssets::addresses()`.
	 *
	 * @since 1.5.0
	 * @deprecated 1.7.0 KitAssets::addresses().
	 *
	 * @api 1.6.0's PartSpecsPanel calls it.
	 *
	 * @param string $screen The screen's entry.
	 * @param string $dir    The plugin's folder, with a trailing slash.
	 * @param string $url    The plugin's URL, with a trailing slash.
	 * @return list<string>
	 */
	public static function addresses( string $screen, string $dir, string $url ): array {
		return KitAssets::addresses( $screen, $dir, $url );
	}
}
