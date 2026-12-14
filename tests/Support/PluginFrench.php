<?php
/**
 * The plugin's French, for the length of one piece of work.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use PHPUnit\Framework\Assert;
use WP_Locale_Switcher;

/**
 * The integration site has no fr_CA of its own, so a test that reads the plugin's French names the language as one
 * the site has, switches to it and loads the plugin's `.mo` by hand. All of it is put back after, whatever the work
 * threw: the language list's filter, the switcher that was there, the locale, and the text domain, unloaded as one
 * WordPress may load again (ALL-T-1, ALL-P-6, D-2955). `unload_textdomain()` without its third argument marks the
 * domain as never to be loaded just in time for the rest of the process (wp-includes/l10n.php in WordPress 7.2,
 * `$l10n_unloaded` at :1036 and `_load_textdomain_just_in_time()` at :1531), and a later `load_textdomain()` does not
 * take the mark off. And `load_textdomain()` tells WordPress's registry where the domain's files are (l10n.php:964),
 * which the suite's site never knows, since the plugin is loaded there and not activated: left behind, every later
 * switch to fr_CA loaded the plugin's French just in time, and `OrderEmailTest` and `ShareCardTest`, which give their
 * own French through a filter, read the catalogue's instead. The registry is put back as it was.
 */
final class PluginFrench {

	private const string DOMAIN = 'creative-skateboard-builder';

	/**
	 * What the work answers, run in the plugin's French.
	 *
	 * @template T
	 * @param callable(): T $work The work.
	 * @return T
	 */
	public static function during( callable $work ): mixed {
		$listed = static fn( array $languages ): array => array_merge( $languages, array( 'fr_CA' ) );
		$before = $GLOBALS['wp_locale_switcher'] ?? null;
		$known  = clone $GLOBALS['wp_textdomain_registry'];
		add_filter( 'get_available_languages', $listed );
		$GLOBALS['wp_locale_switcher'] = new WP_Locale_Switcher();
		$GLOBALS['wp_locale_switcher']->init();
		Assert::assertTrue( switch_to_locale( 'fr_CA' ) );
		try {
			Assert::assertTrue( load_textdomain( self::DOMAIN, CBUILD_PATH . 'languages/' . self::DOMAIN . '-fr_CA.mo', 'fr_CA' ) );
			return $work();
		} finally {
			unload_textdomain( self::DOMAIN, true );
			$GLOBALS['wp_textdomain_registry'] = $known;
			restore_previous_locale();
			remove_filter( 'get_available_languages', $listed );
			$GLOBALS['wp_locale_switcher'] = $before;
		}
	}
}
