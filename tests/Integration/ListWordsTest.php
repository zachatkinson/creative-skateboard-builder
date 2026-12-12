<?php
/**
 * A list as the page's language joins one, in the plugin's own words.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Words\ListWords;
use CreativeBranding\SkateboardBuilder\Words\SwapWords;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\PluginFrench;

/**
 * Milestone 13's walkthrough (D-460): the swap notice said "Échangé : wheels et .hardware." in French. The builder
 * joined its lists with `wp_sprintf( '%l' )`, whose separators are WordPress's own strings, and core's French for
 * Canada translates "%1$s and %2$s" as "%1$s et %2$s.", with a full stop, and "%1$s, and %2$s" with a comma before
 * "et". The plugin joins a list with its own patterns, which its French translates, whatever core's translation says.
 */
final class ListWordsTest extends IntegrationTestCase {

	/**
	 * Core's French for Canada's list separators, as the translation wp-env installs has them (fr_CA.po, lines 10753,
	 * 10844 and 20322, for wp-includes/formatting.php:5433 to 5437). The integration site installs no core language,
	 * so the test gives these.
	 */
	private const CORE_FRENCH = array(
		'%1$s, %2$s'      => '%1$s, %2$s',
		'%1$s, and %2$s'  => '%1$s, et %2$s',
		'%1$s and %2$s'   => '%1$s et %2$s.',
	);

	public function test_two_and_three_items_are_joined_in_english_with_no_comma_before_and(): void {
		self::assertSame( 'Swapped: wheels and hardware.', SwapWords::swapped( array( 'Wheels', 'Hardware' ) ) );
		self::assertSame( 'Swapped: wheels, bearings and hardware.', SwapWords::swapped( array( 'Wheels', 'Bearings', 'Hardware' ) ), 'no comma before "and"' );
		self::assertSame( 'wheels', ListWords::joined( array( 'wheels' ) ) );
		self::assertSame( '', ListWords::joined( array() ) );
	}

	public function test_two_and_three_items_are_joined_in_the_plugins_french_not_cores(): void {
		$switcher = $GLOBALS['wp_locale_switcher'] ?? null;
		$core = static fn( string $translation, string $text, string $domain ): string => 'default' === $domain && 'fr_CA' === determine_locale() ? ( self::CORE_FRENCH[ $text ] ?? $translation ) : $translation;
		add_filter( 'gettext', $core, 10, 3 );
		try {
			[ $two, $three ] = PluginFrench::during(
				static fn(): array => array( SwapWords::swapped( array( 'Roues', 'Quincaillerie' ) ), SwapWords::swapped( array( 'Roues', 'Roulements', 'Quincaillerie' ) ) )
			);
		} finally {
			remove_filter( 'gettext', $core );
		}
		// ALL-T-1: WordPress may still load the plugin's words when they are next asked for, and the switcher is the one
		// that was there.
		self::assertArrayNotHasKey( 'creative-skateboard-builder', $GLOBALS['l10n_unloaded'] ?? array(), 'unloaded as a domain that may be loaded again' );
		// Nor does WordPress's registry keep where the files are, which the suite's site never knows: left there, every
		// later switch to fr_CA loaded the catalogue over a test's own French (the whole suite's run, D-2955).
		self::assertFalse( $GLOBALS['wp_textdomain_registry']->get( 'creative-skateboard-builder', 'fr_CA' ), 'the registry as it was' );
		self::assertSame( $switcher, $GLOBALS['wp_locale_switcher'] ?? null );
		self::assertFalse( has_filter( 'get_available_languages' ) );
		// French puts a no-break space before its colon.
		self::assertSame( "Remplacement\u{00A0}: roues et quincaillerie.", $two, 'no full stop inside the list' );
		self::assertSame( "Remplacement\u{00A0}: roues, roulements et quincaillerie.", $three, 'no comma before "et"' );
	}
}
