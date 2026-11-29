<?php
/**
 * A screen's script and the admin kit's styles, loaded as the build wrote them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Form;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each screen's script is its own entry (build/admin/<screen>.js), with the dependencies and version the build wrote
 * beside it (<screen>.asset.php). The kit's styles are one stylesheet every screen shares (build/admin/kit.css), after
 * `wp-components`' and with its right-to-left copy (docs/research/admin-handbooks-2026.md). A screen calls this from
 * its own `admin_enqueue_scripts`, so nothing loads on a page that is not one of its own.
 *
 * @since 1.5.0
 */
final class Assets {

	/**
	 * The handle of the kit's stylesheet.
	 */
	public const STYLE = 'cbuild-admin-kit';

	/**
	 * The kit's stylesheet, which every screen shares.
	 */
	private const KIT_STYLE = 'build/admin/kit.css';

	/**
	 * The screens' builds, each named in full, so the zip's check finds every one (tools/build-zip.sh, D-086).
	 */
	private const SCREENS = array(
		'settings'        => 'build/admin/settings',
		'import'          => 'build/admin/import',
		'check'           => 'build/admin/check',
		'spec-tables'     => 'build/admin/spec-tables',
		'build-tab'       => 'build/admin/build-tab',
		'part-specs-form' => 'build/admin/part-specs-form',
	);

	/**
	 * Loads a screen's script and the kit's styles.
	 *
	 * @since 1.5.0
	 *
	 * @param string                 $screen The screen's entry, as build/admin/<screen>.js: one of SCREENS' keys.
	 * @param string                 $dir    The plugin's folder, with a trailing slash.
	 * @param string                 $url    The plugin's URL, with a trailing slash.
	 * @param list<non-empty-string> $also   Scripts of the page's own the screen's script runs after, such as
	 *                                       WooCommerce's product screen's (D-609).
	 * @return bool Whether the screen's build was found.
	 */
	public static function enqueue( string $screen, string $dir, string $url, array $also = array() ): bool {
		$build = self::build( $screen, $dir );
		if ( null === $build ) {
			return false;
		}
		wp_enqueue_style( self::STYLE, $url . self::KIT_STYLE, array( 'wp-components' ), $build['version'] );
		wp_style_add_data( self::STYLE, 'rtl', 'replace' );
		wp_enqueue_script( 'cbuild-admin-' . $screen, $url . $build['path'] . '.js', array_values( array_unique( array_merge( $build['dependencies'], $also ) ) ), $build['version'], true );
		self::coreWords( 'cbuild-admin-' . $screen );
		return true;
	}

	/**
	 * Loads what a screen's script needs for another script of the page to load it later, from `address()`, as Part
	 * specs' script does once its panel is opened (D-621): the kit's styles, the screen's dependencies, and core's
	 * words for DataViews, given before that script. A product screen whose panel is never opened loads none of
	 * DataForm.
	 *
	 * @since 1.5.0
	 *
	 * @param string $screen The screen's entry, as build/admin/<screen>.js: one of SCREENS' keys.
	 * @param string $dir    The plugin's folder, with a trailing slash.
	 * @param string $url    The plugin's URL, with a trailing slash.
	 * @param string $host   The handle of the script that loads it, registered already and enqueued after.
	 * @return bool Whether the screen's build, and the script that loads it, were found.
	 */
	public static function later( string $screen, string $dir, string $url, string $host ): bool {
		$build = self::build( $screen, $dir );
		if ( null === $build ) {
			return false;
		}
		$loader = wp_scripts()->registered[ $host ] ?? null;
		if ( null === $loader ) {
			return false;
		}
		wp_enqueue_style( self::STYLE, $url . self::KIT_STYLE, array( 'wp-components' ), $build['version'] );
		wp_style_add_data( self::STYLE, 'rtl', 'replace' );
		// What the screen needs comes before the script that loads it, as core's words do, which need wp-i18n.
		$loader->deps = array_values( array_unique( array_merge( $loader->deps, $build['dependencies'], array( 'wp-i18n' ) ) ) );
		self::coreWords( $host );
		return true;
	}

	/**
	 * The address of a screen's script, with the version the build wrote, for a page to load it later (`later()`).
	 *
	 * @since 1.5.0
	 *
	 * @param string $screen The screen's entry: one of SCREENS' keys.
	 * @param string $dir    The plugin's folder, with a trailing slash.
	 * @param string $url    The plugin's URL, with a trailing slash.
	 * @return string|null Null where the screen's build was not found.
	 */
	public static function address( string $screen, string $dir, string $url ): ?string {
		$build = self::build( $screen, $dir );
		return null === $build ? null : add_query_arg( 'ver', false === $build['version'] ? CBUILD_VERSION : $build['version'], $url . $build['path'] . '.js' );
	}

	/**
	 * A screen's build, as the build wrote it beside its script.
	 *
	 * @param string $screen The screen's entry: one of SCREENS' keys.
	 * @param string $dir    The plugin's folder, with a trailing slash.
	 * @return array{path: string, dependencies: list<non-empty-string>, version: string|false}|null Null for a screen not built.
	 */
	private static function build( string $screen, string $dir ): ?array {
		$built = self::SCREENS[ $screen ] ?? null;
		if ( null === $built ) {
			return null;
		}
		$asset = $dir . $built . '.asset.php';
		if ( ! is_readable( $asset ) ) {
			return null;
		}
		$asset_file   = require $asset; // phpcs:ignore WordPressVIPMinimum.Files.IncludingFile.UsingVariable -- the build's own file: the plugin's folder and a screen named in SCREENS.
		$dependencies = is_array( $asset_file ) && isset( $asset_file['dependencies'] ) && is_array( $asset_file['dependencies'] ) ? array_values( array_filter( $asset_file['dependencies'], static fn( mixed $handle ): bool => is_string( $handle ) && '' !== $handle ) ) : array();
		// Core's preferences, with the persistence core gives them, which keep a table's view (views.ts, D-580).
		$dependencies = array_values( array_unique( array_merge( $dependencies, array( 'wp-preferences' ) ) ) );
		$version      = is_array( $asset_file ) && isset( $asset_file['version'] ) && is_string( $asset_file['version'] ) ? $asset_file['version'] : false;
		return array(
			'path'         => $built,
			'dependencies' => $dependencies,
			'version'      => $version,
		);
	}

	/**
	 * Gives a screen's script core's translations of the bundled DataViews' words (D-582). DataViews asks for them in
	 * WordPress's `default` domain, and no release registers it as a script, so core's copies are in the file of a
	 * script that bundles it, `wp-media-utils` (docs/research/admin-handbooks-2026.md, finding 1.12). They are merged
	 * into the domain before the screen's script runs, as core gives a script its own; a word core's file lacks stays
	 * in English. Nothing where the site has no translation.
	 *
	 * @param string $handle The screen's script.
	 */
	private static function coreWords( string $handle ): void {
		$translations = load_script_textdomain( 'wp-media-utils', 'default' );
		if ( ! is_string( $translations ) || '' === $translations ) {
			return;
		}
		wp_add_inline_script(
			$handle,
			sprintf(
				'( function( domain, translations ) { var data = translations.locale_data[ domain ] || translations.locale_data.messages; data[""].domain = domain; wp.i18n.setLocaleData( data, domain ); } )( "default", %s );',
				$translations
			),
			'before'
		);
	}
}
