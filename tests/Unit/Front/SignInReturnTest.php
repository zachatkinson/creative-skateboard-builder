<?php
/**
 * Sign in comes back to the build, through the shop's account page where it has one.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Front\SignInReturn;
use PHPUnit\Framework\TestCase;

/**
 * D-1825 and D-1664: the review's Sign in goes to the account page by its ID, `redirect_to` kept, and to WordPress's
 * sign-in where the shop has no account page. The integration suite follows both in WordPress.
 */
final class SignInReturnTest extends TestCase {

	private const string BUILD = 'https://shop.test/kit/?cbuild[step]=review';

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_page_ids'], $_GET['redirect_to'] );
		parent::tearDown();
	}

	public function test_any_account_page_the_shop_has_is_where_sign_in_goes_the_first_page_too(): void {
		$GLOBALS['cbuild_test_page_ids']['myaccount'] = 1;
		self::assertSame( 'https://shop.test/?page_id=1&redirect_to=' . rawurlencode( self::BUILD ), SignInReturn::address( self::BUILD ) );
	}

	public function test_a_shop_with_no_account_page_signs_in_through_wordpress(): void {
		self::assertSame( 'https://shop.test/wp-login.php?redirect_to=' . rawurlencode( self::BUILD ), SignInReturn::address( self::BUILD ) );
		$GLOBALS['cbuild_test_page_ids']['myaccount'] = 0;
		self::assertSame( 'https://shop.test/wp-login.php?redirect_to=' . rawurlencode( self::BUILD ), SignInReturn::address( self::BUILD ), 'nor an unset one' );
	}
}
