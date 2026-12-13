<?php
/**
 * My builds' hooks, as the container builds them.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Front\SavedBuildHooks;
use CreativeBranding\SkateboardBuilder\Support\MyBuildsAddress;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use LogicException;
use PHPUnit\Framework\TestCase;

/**
 * S3-9 (D-1128): this release's container gives the hooks the customer's session, for Undo. An earlier release's
 * container may hold the object it was given, which must keep none (D-208).
 */
final class SavedBuildHooksTest extends TestCase {

	public function test_hooks_given_the_session_are_a_copy_and_the_ones_before_are_left_as_they_were(): void {
		$never = static fn(): never => throw new LogicException( 'nothing is read' );
		$plain = new SavedBuildHooks( $never, $never, new FakeClock(), $never, $never );
		self::assertNotSame( $plain, $plain->withSession( $never ) );
		self::assertNotSame( $plain, $plain->withKept( $never ), 'and given the graphic\'s line (D-2738)' );
	}

	public function test_my_builds_query_variable_is_the_address_the_shop_set(): void {
		// #208 (D-2192): the key stays `my-builds`, so the hooks named by it stay; its address is the shop's.
		$GLOBALS['cbuild_test_options'][ MyBuildsAddress::OPTION ] = 'mes-montages';
		try {
			self::assertSame( array( SavedBuildHooks::ENDPOINT => 'mes-montages' ), self::hooks()->vars( array() ) );
		} finally {
			// ALL-R-4: its own key, where the whole store was unset.
			unset( $GLOBALS['cbuild_test_options'][ MyBuildsAddress::OPTION ] );
		}
	}

	/**
	 * Hooks that read nothing.
	 */
	private static function hooks(): SavedBuildHooks {
		$never = static fn(): never => throw new LogicException( 'nothing is read' );
		return new SavedBuildHooks( $never, $never, new FakeClock(), $never, $never );
	}

	// TEST-1 (D-2140): My builds' endpoint is a query variable, its page's title, and an item of the account's menu
	// before Log out, or last where the menu has none.
	public function test_my_builds_is_a_query_variable_a_title_and_a_menu_item_before_log_out(): void {
		self::assertSame( array( 'a' => 'a', SavedBuildHooks::ENDPOINT => SavedBuildHooks::ENDPOINT ), self::hooks()->vars( array( 'a' => 'a' ) ) );
		self::assertSame( 'not a list', self::hooks()->vars( 'not a list' ) );
		self::assertSame( 'My builds', self::hooks()->title( 'Account' ) );
		self::assertSame(
			array(
				'dashboard'               => 'Dashboard',
				SavedBuildHooks::ENDPOINT => 'My builds',
				'customer-logout'         => 'Log out',
			),
			self::hooks()->menu(
				array(
					'dashboard'       => 'Dashboard',
					'customer-logout' => 'Log out',
				)
			)
		);
		self::assertSame(
			array(
				'dashboard'               => 'Dashboard',
				SavedBuildHooks::ENDPOINT => 'My builds',
			),
			self::hooks()->menu( array( 'dashboard' => 'Dashboard' ) ),
			'last, with no Log out'
		);
		self::assertSame(
			array( SavedBuildHooks::ENDPOINT => 'Builds of mine' ),
			self::hooks()->menu( array( SavedBuildHooks::ENDPOINT => 'Builds of mine' ) ),
			'with no Log out, a label another plugin gave it is kept'
		);
		self::assertNull( self::hooks()->menu( null ) );
	}
}
