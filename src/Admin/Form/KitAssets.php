<?php
/**
 * A screen's script, the script every screen on the admin kit shares and the kit's styles, loaded as the build wrote
 * them.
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
 * beside it (<screen>.asset.php). The code every screen holds, the admin kit with DataForm and DataViews, is one script
 * they share (build/admin/kit.js, D-681), registered once and given as each screen's dependency, so a browser keeps it
 * from one screen to the next. The kit's styles are one stylesheet every screen shares (build/admin/kit.css), after
 * `wp-components`' and with its right-to-left copy (docs/research/admin-handbooks-2026.md). A screen calls this from
 * its own `admin_enqueue_scripts`, so nothing loads on a page that is not one of its own.
 *
 * @since 1.7.0 From 1.5.0 to 1.6.0, `Form\Assets`, an alias of this class from 1.7.0 until 1.12.0, when the alias was removed (the cohesion review's C-61, D-3686).
 */
final class KitAssets {

	/**
	 * The handle of the kit's stylesheet.
	 *
	 * @since 1.7.0
	 */
	public const string STYLE = 'cbuild-admin-kit';

	/**
	 * The handle of the script every screen shares (D-681). A script's handle, beside the stylesheet's of the same name.
	 *
	 * @since 1.7.0
	 */
	public const string SCRIPT = 'cbuild-admin-kit';

	/**
	 * The kit's stylesheet, which every screen shares.
	 */
	private const string KIT_STYLE = 'build/admin/kit.css';

	/**
	 * The script every screen shares, named in full, so the zip's check finds it (tools/build-zip.sh, D-086).
	 */
	private const string KIT = 'build/admin/kit';

	/**
	 * The screens' builds, each named in full, so the zip's check finds every one (tools/build-zip.sh, D-086).
	 */
	private const array SCREENS = array(
		'settings'        => 'build/admin/settings',
		'import'          => 'build/admin/import',
		'check'           => 'build/admin/check',
		'spec-tables'     => 'build/admin/spec-tables',
		'build-tab'       => 'build/admin/build-tab',
		'part-specs-form' => 'build/admin/part-specs-form',
	);

	/**
	 * Loads a screen's script, the script the screens share, and the kit's styles.
	 *
	 * @since 1.7.0
	 *
	 * @param string                 $screen The screen's entry, as build/admin/<screen>.js: one of SCREENS' keys.
	 * @param string                 $dir    The plugin's folder, with a trailing slash.
	 * @param string                 $url    The plugin's URL, with a trailing slash.
	 * @param list<non-empty-string> $also   Scripts of the page's own the screen's script runs after, such as
	 *                                       WooCommerce's product screen's (D-609).
	 * @return bool Whether the screen's build, and the script the screens share, were found.
	 */
	public static function enqueue( string $screen, string $dir, string $url, array $also = array() ): bool {
		$both = self::both( $screen, $dir );
		if ( null === $both ) {
			return false;
		}
		[ $build, $kit ] = $both;
		self::style( $url, $kit );
		wp_register_script( self::SCRIPT, $url . self::KIT . '.js', $kit['dependencies'], $kit['version'], true );
		wp_enqueue_script( self::handle( $screen ), $url . $build['path'] . '.js', BuiltScript::needs( array( 'dependencies' => array( self::SCRIPT ) ), array( ...$build['dependencies'], ...$also ) ), $build['version'], true );
		self::coreWords( self::handle( $screen ) );
		return true;
	}

	/**
	 * Loads what a screen's script needs for another script of the page to load it later, from `addresses()`, as Part
	 * specs' script does once its panel is opened (D-621): the kit's styles, what the screen and the script the screens
	 * share need, and core's words for DataViews, given before that script. A product screen whose panel is never
	 * opened loads none of DataForm: the script the screens share is loaded then too (D-681).
	 *
	 * @since 1.7.0
	 *
	 * @param string $screen The screen's entry, as build/admin/<screen>.js: one of SCREENS' keys.
	 * @param string $dir    The plugin's folder, with a trailing slash.
	 * @param string $url    The plugin's URL, with a trailing slash.
	 * @param string $host   The handle of the script that loads it, registered already and enqueued after this.
	 * @return bool Whether the screen's build, the script the screens share and the script that loads them were found.
	 */
	public static function later( string $screen, string $dir, string $url, string $host ): bool {
		$both = self::both( $screen, $dir );
		if ( null === $both ) {
			return false;
		}
		[ $build, $kit ] = $both;
		if ( ! wp_script_is( $host, 'registered' ) ) {
			return false;
		}
		self::style( $url, $kit );
		// What the screen needs comes before the script that loads it, as core's words do, which need wp-i18n: a handle
		// of its own with no file, registered with them and enqueued before the loader is, which is left as its page
		// registered it (the 1.6.0 audit's S3-31).
		$needs = self::handle( $screen ) . '-needs';
		wp_register_script( $needs, false, BuiltScript::needs( $kit, array( ...$build['dependencies'], 'wp-i18n' ) ), CBUILD_VERSION, true );
		wp_enqueue_script( $needs );
		self::coreWords( $host );
		return true;
	}

	/**
	 * The addresses of a screen's scripts, in the order they run, each with the version the build wrote, for a page to
	 * load them later (`later()`): the script the screens share, then the screen's own (D-681).
	 *
	 * @since 1.7.0
	 *
	 * @param string $screen The screen's entry: one of SCREENS' keys.
	 * @param string $dir    The plugin's folder, with a trailing slash.
	 * @param string $url    The plugin's URL, with a trailing slash.
	 * @return list<string> None where the screen's build, or the script the screens share, was not found.
	 */
	public static function addresses( string $screen, string $dir, string $url ): array {
		$both = self::both( $screen, $dir );
		if ( null === $both ) {
			return array();
		}
		[ $build, $kit ] = $both;
		$address         = static fn( array $built ): string => add_query_arg( 'ver', false === $built['version'] ? CBUILD_VERSION : $built['version'], $url . $built['path'] . '.js' );
		return array( $address( $kit ), $address( $build ) );
	}

	/**
	 * The kit's stylesheet, with the version of the chunk it is built in, which the script the screens share is too.
	 *
	 * @param string                                                                           $url The plugin's URL, with a trailing slash.
	 * @param array{path: string, dependencies: list<non-empty-string>, version: string|false} $kit The script the screens share.
	 */
	private static function style( string $url, array $kit ): void {
		wp_enqueue_style( self::STYLE, $url . self::KIT_STYLE, array( 'wp-components' ), $kit['version'] );
		wp_style_add_data( self::STYLE, 'rtl', 'replace' );
	}

	/**
	 * A screen's build and the script the screens share, which each of `enqueue()`, `later()` and `addresses()` needs
	 * both of, or none (the 1.14.0 audit's ADM-311).
	 *
	 * @param string $screen The screen's entry: one of SCREENS' keys.
	 * @param string $dir    The plugin's folder, with a trailing slash.
	 * @return array{array{path: string, dependencies: list<non-empty-string>, version: string|false}, array{path: string, dependencies: list<non-empty-string>, version: string|false}}|null Null where either was not found.
	 */
	private static function both( string $screen, string $dir ): ?array {
		$build = self::build( $screen, $dir );
		$kit   = BuiltScript::read( self::KIT, $dir );
		return null === $build || null === $kit ? null : array( $build, $kit );
	}

	/**
	 * A screen's build, as the build wrote it beside its script, with core's preferences.
	 *
	 * @param string $screen The screen's entry: one of SCREENS' keys.
	 * @param string $dir    The plugin's folder, with a trailing slash.
	 * @return array{path: string, dependencies: list<non-empty-string>, version: string|false}|null Null for a screen not built.
	 */
	private static function build( string $screen, string $dir ): ?array {
		$built = self::SCREENS[ $screen ] ?? null;
		$build = null === $built ? null : BuiltScript::read( $built, $dir );
		if ( null === $build ) {
			return null;
		}
		// Core's preferences, with the persistence core gives them, which keep a table's view (views.ts, D-580).
		$build['dependencies'] = BuiltScript::needs( $build, array( 'wp-preferences' ) );
		return $build;
	}

	/**
	 * A screen's script's handle, which another plugin names it by (M15's plan, "The public API it adds"), made once
	 * for the script and its words (COH-B2-15, D-2348).
	 *
	 * @param string $screen The screen's entry.
	 * @return non-empty-string
	 */
	private static function handle( string $screen ): string {
		return 'cbuild-admin-' . $screen;
	}

	/**
	 * Gives a screen's script core's translations of the bundled DataViews' words (D-582). DataViews asks for them in
	 * WordPress's `default` domain, and no release registers it as a script, so core's copies are in the file of a
	 * script that bundles it, `wp-media-utils` (docs/research/admin-handbooks-2026.md, finding 1.12). They are merged
	 * into the domain before the screen's script runs, as core gives a script its own; a word core's file lacks stays
	 * in English. Nothing where the site has no translation. The script the screens share only holds the kit's code,
	 * which the screen's script runs, so the words come before that.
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
