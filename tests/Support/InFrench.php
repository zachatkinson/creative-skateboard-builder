<?php
/**
 * A piece of work in fr_CA, the test's own French given by a filter.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use PHPUnit\Framework\Assert;
use WP_Locale_Switcher;

/**
 * The integration site has no fr_CA, and the switcher the suite started with has lost its hooks to an earlier
 * tear-down, so a test that works in French lists the language, puts a switcher of its own in place and, where it does
 * not leave the switch to a request, switches. Seven tests wrote those lines and never put the switcher back (the
 * 1.10.0 audit's ALL-P-6, D-3278). Here the language list's filter, the locale and the switcher that was there are put
 * back whatever the work threw. `PluginFrench` is the same for the plugin's own catalogue.
 */
final class InFrench {

	/**
	 * What the work answers, run with fr_CA switched to.
	 *
	 * @template T
	 * @param callable(): T $work The work.
	 * @return T
	 */
	public static function during( callable $work ): mixed {
		return self::listed(
			static function () use ( $work ): mixed {
				Assert::assertTrue( switch_to_locale( 'fr_CA' ) );
				try {
					return $work();
				} finally {
					restore_previous_locale();
				}
			}
		);
	}

	/**
	 * What the work answers, run with fr_CA a language the site has and a switcher to reach it, as a request that asks
	 * for it does.
	 *
	 * @template T
	 * @param callable(): T $work The work.
	 * @return T
	 */
	public static function listed( callable $work ): mixed {
		$listed = static fn( array $languages ): array => array_merge( $languages, array( 'fr_CA' ) );
		$before = $GLOBALS['wp_locale_switcher'] ?? null;
		add_filter( 'get_available_languages', $listed );
		$GLOBALS['wp_locale_switcher'] = new WP_Locale_Switcher();
		$GLOBALS['wp_locale_switcher']->init();
		try {
			return $work();
		} finally {
			remove_filter( 'get_available_languages', $listed );
			$GLOBALS['wp_locale_switcher'] = $before;
		}
	}
}
