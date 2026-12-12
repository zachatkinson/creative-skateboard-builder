<?php
/**
 * A graphic's address read as the user its sign-in cookie names.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Rest;

use CreativeBranding\SkateboardBuilder\Rest\GraphicReadNonce;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * The release audit's SEC-10 (D-2876): an image's address carries a nonce good for reading that graphic alone. The
 * route reads as the user the cookie names only for the length of the read, and only where the nonce is theirs for
 * this graphic; GraphicSignedInTest holds the same against WordPress's own cookie and nonce.
 */
final class GraphicReadNonceTest extends TestCase {

	private const string TOKEN = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

	protected function setUp(): void {
		self::forget();
	}

	protected function tearDown(): void {
		self::forget();
	}

	private static function forget(): void {
		unset( $GLOBALS['cbuild_test_user'], $GLOBALS['cbuild_test_users_set'], $GLOBALS['cbuild_test_cookie_user'], $GLOBALS['cbuild_test_cookie_asked'], $GLOBALS['cbuild_test_nonce_checked_as'] );
	}

	/**
	 * Who the read ran as.
	 *
	 * @param string $sent The nonce sent.
	 */
	private static function readAs( string $sent ): int {
		return GraphicReadNonce::reading( $sent, self::TOKEN, static fn (): int => get_current_user_id() );
	}

	public function test_the_nonce_names_the_graphic(): void {
		self::assertSame( 'cbuild_graphic_read_' . self::TOKEN, GraphicReadNonce::action( self::TOKEN ) );
		self::assertSame( 'nonce-cbuild_graphic_read_' . self::TOKEN, GraphicReadNonce::of( self::TOKEN ) );
		self::assertSame( 'nonce', GraphicReadNonce::PARAM );
	}

	public function test_the_cookies_user_reads_with_their_nonce_and_is_no_one_after(): void {
		$GLOBALS['cbuild_test_cookie_user'] = 7;
		self::assertSame( 7, self::readAs( GraphicReadNonce::of( self::TOKEN ) ), 'the read runs as the cookie\'s user' );
		self::assertSame( 0, get_current_user_id(), 'and the request is no one\'s again' );
		self::assertSame( array( 7, 0 ), $GLOBALS['cbuild_test_users_set'] );
		self::assertSame( array( 7 ), $GLOBALS['cbuild_test_nonce_checked_as'], 'the nonce is checked as that user' );
		self::assertSame( array( array( '', 'logged_in' ) ), $GLOBALS['cbuild_test_cookie_asked'], 'the sign-in cookie, not the admin\'s' );
	}

	public function test_a_nonce_that_is_not_this_graphics_reads_as_no_one(): void {
		$GLOBALS['cbuild_test_cookie_user'] = 7;
		self::assertSame( 0, self::readAs( GraphicReadNonce::of( str_repeat( 'b', 32 ) ) ) );
		self::assertSame( array( 7, 0, 0 ), $GLOBALS['cbuild_test_users_set'], 'no one for the read, and after it' );
	}

	public function test_no_nonce_or_no_cookie_reads_as_the_request_stands(): void {
		$GLOBALS['cbuild_test_cookie_user'] = 7;
		self::assertSame( 0, self::readAs( '' ), 'no nonce' );
		self::assertArrayNotHasKey( 'cbuild_test_cookie_asked', $GLOBALS, 'the cookie is not read' );
		unset( $GLOBALS['cbuild_test_cookie_user'] );
		self::assertSame( 0, self::readAs( GraphicReadNonce::of( self::TOKEN ) ), 'no cookie' );
		self::assertArrayNotHasKey( 'cbuild_test_users_set', $GLOBALS, 'no user is set' );
		self::assertArrayNotHasKey( 'cbuild_test_nonce_checked_as', $GLOBALS );
	}

	public function test_a_user_wordpress_kept_is_left_as_they_are(): void {
		$GLOBALS['cbuild_test_user']        = 4;
		$GLOBALS['cbuild_test_cookie_user'] = 7;
		self::assertSame( 4, self::readAs( GraphicReadNonce::of( self::TOKEN ) ) );
		self::assertSame( 4, get_current_user_id() );
		self::assertArrayNotHasKey( 'cbuild_test_cookie_asked', $GLOBALS );
	}

	public function test_a_read_that_throws_still_leaves_the_request_no_ones(): void {
		$GLOBALS['cbuild_test_cookie_user'] = 7;
		try {
			GraphicReadNonce::reading(
				GraphicReadNonce::of( self::TOKEN ),
				self::TOKEN,
				static function (): never {
					throw new RuntimeException( 'the read failed' );
				}
			);
			self::fail( 'the read\'s exception is passed on' );
		} catch ( RuntimeException $thrown ) {
			self::assertSame( 'the read failed', $thrown->getMessage() );
		}
		self::assertSame( 0, get_current_user_id() );
	}
}
