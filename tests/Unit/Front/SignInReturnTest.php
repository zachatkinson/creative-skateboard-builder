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

	// TEST-1 (D-2140): the form carries back only an address on the site that holds a build; the integration suite reads
	// it in WooCommerce's own form, with WordPress's own check of the address.
	public function test_only_an_address_on_the_site_with_a_build_in_it_is_carried_back(): void {
		self::assertSame( self::BUILD, SignInReturn::back( self::BUILD ) );
		self::assertSame( '/kit/?cbuild[deck]=101', SignInReturn::back( '/kit/?cbuild[deck]=101' ), 'a path on the site' );
		self::assertNull( SignInReturn::back( 'https://shop.test/kit/?step=review' ), 'no build' );
		self::assertNull( SignInReturn::back( 'https://elsewhere.test/kit/?cbuild[step]=review' ), 'another site' );
		self::assertNull( SignInReturn::back( '' ) );
		self::assertNull( SignInReturn::back( array( self::BUILD ) ), 'no text' );
	}

	public function test_the_form_field_is_printed_only_for_an_address_carried_back(): void {
		$_GET['redirect_to'] = addslashes( self::BUILD . '&cbuild[_q]=Tom\'s' );
		ob_start();
		SignInReturn::field();
		self::assertSame( '<input type="hidden" name="redirect" value="https://shop.test/kit/?cbuild%5Bstep%5D=review&#038;cbuild%5B_q%5D=Toms" />', ob_get_clean(), 'WordPress\'s own answer: wp_validate_redirect() drops the quote and esc_url() encodes the brackets (ALL-H4-8, D-2440)' );
		$_GET['redirect_to'] = 'https://shop.test/kit/';
		ob_start();
		SignInReturn::field();
		self::assertSame( '', ob_get_clean() );
	}
}
