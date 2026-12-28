<?php
/**
 * A visitor's graphics carried into their account on sign-in.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Hooks\GraphicHooks;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Service\OwnGraphics;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Tests\Support\CartTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\PlacesGraphics;

/**
 * #296 (D-2739): a visitor who signs in, on the review's Sign in to save this build or at checkout, keeps the graphics
 * they uploaded and where they placed them: as WooCommerce moves the guest's session to the account
 * (`woocommerce_guest_session_to_user_id`, includes/class-wc-session-handler.php:254 in 11.3.1), each graphic the
 * session's token owns becomes the account's. Another visitor's stay theirs.
 */
final class GraphicSignInTest extends CartTestCase {

	use PlacesGraphics;

	/** The visitor's session token. */
	private const VISITOR = '0123456789abcdef0123456789abcdef';

	/** Their graphics. */
	private const TOKENS = array( 'a1a1a1a1a1a1a1a1a1a1a1a1a1a1a1a1', 'b2b2b2b2b2b2b2b2b2b2b2b2b2b2b2b2' );

	/** Another visitor's. */
	private const OTHER = 'c3c3c3c3c3c3c3c3c3c3c3c3c3c3c3c3';

	public function set_up(): void {
		parent::set_up();
		$this->service( GraphicHooks::class )->register();
		wp_set_current_user( 0 );
		WC()->session->set( GraphicKeys::SESSION, self::VISITOR );
		foreach ( self::TOKENS as $token ) {
			$this->graphic( $token, GraphicOwner::session( self::VISITOR )->key, 2550, 9600 );
		}
		$this->graphic( self::OTHER, GraphicOwner::session( 'ffffffffffffffffffffffffffffffff' )->key, 2550, 9600 );
		WC()->session->set( GraphicKeys::PLACED, array( $this->kit => array( 'token' => self::TOKENS[0], 'at' => '0,0,150000,0' ) ) );
	}

	public function tear_down(): void {
		WC()->session->set( GraphicKeys::SESSION, null );
		WC()->session->set( GraphicKeys::PLACED, null );
		wp_set_current_user( 0 );
		parent::tear_down();
	}

	public function test_signing_in_carries_the_visitors_graphics_into_the_account_with_their_placement(): void {
		$shopper = self::factory()->user->create( array( 'role' => 'customer', 'user_email' => 'shopper+4@example.com' ) );
		wp_set_current_user( $shopper );
		self::assertNull( $this->service( OwnGraphics::class )->find( self::TOKENS[0] ), 'before, the account has none of them' );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own.
		do_action( 'woocommerce_guest_session_to_user_id', 't_0123456789abcdef0123456789abc', (string) $shopper );
		$store = $this->service( GraphicStore::class );
		foreach ( self::TOKENS as $token ) {
			self::assertSame( GraphicOwner::signedIn( $shopper )->key, $store->find( $token )?->owner, $token );
			self::assertNotNull( $this->service( OwnGraphics::class )->find( $token ), 'the account\'s now' );
		}
		self::assertCount( 2, $store->ofOwner( GraphicOwner::signedIn( $shopper )->key ), 'found by the account, as its own uploads are' );
		self::assertSame( GraphicOwner::session( 'ffffffffffffffffffffffffffffffff' )->key, $store->find( self::OTHER )?->owner, 'another visitor\'s stays theirs' );
		self::assertNull( WC()->session->get( GraphicKeys::SESSION ), 'the token goes: nothing is left for it to own' );
		self::assertSame( self::TOKENS[0], WC()->session->get( GraphicKeys::PLACED )[ $this->kit ]['token'] ?? null, 'the placement stays with the session' );
	}

	// ROT-S-7: a graphic the site would not move was left with a token let go, so the shopper could no longer place it.
	public function test_a_graphic_the_site_will_not_move_stays_with_the_token_it_keeps(): void {
		$shopper = self::factory()->user->create( array( 'role' => 'customer', 'user_email' => 'shopper+8@example.com' ) );
		wp_set_current_user( $shopper );
		$refuse = static fn( bool $empty, array $post ): bool => $empty || GraphicKeys::POST_TYPE === ( $post['post_type'] ?? '' );
		add_filter( 'wp_insert_post_empty_content', $refuse, 10, 2 );
		try {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own.
			do_action( 'woocommerce_guest_session_to_user_id', 't_0123456789abcdef0123456789abc', (string) $shopper );
		} finally {
			remove_filter( 'wp_insert_post_empty_content', $refuse );
		}
		self::assertSame( GraphicOwner::session( self::VISITOR )->key, $this->service( GraphicStore::class )->find( self::TOKENS[0] )?->owner );
		self::assertSame( self::VISITOR, WC()->session->get( GraphicKeys::SESSION ), 'the token stays, to carry them at the next sign-in' );
	}

	public function test_a_session_with_no_token_or_no_account_carries_nothing(): void {
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own.
		do_action( 'woocommerce_guest_session_to_user_id', 't_0123456789abcdef0123456789abc', '0' );
		self::assertSame( GraphicOwner::session( self::VISITOR )->key, $this->service( GraphicStore::class )->find( self::TOKENS[0] )?->owner, 'no account' );
		$shopper = self::factory()->user->create( array( 'role' => 'customer', 'user_email' => 'shopper+5@example.com' ) );
		WC()->session->set( GraphicKeys::SESSION, 'not a token' );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own.
		do_action( 'woocommerce_guest_session_to_user_id', 't_0123456789abcdef0123456789abc', (string) $shopper );
		self::assertSame( GraphicOwner::session( self::VISITOR )->key, $this->service( GraphicStore::class )->find( self::TOKENS[0] )?->owner, 'no token' );
	}

	// The release audit's SEC-2 (D-2831): wp-login.php takes a sign-in with no nonce, so another site's form can sign
	// the visitor's browser in to an account that site chose. The graphics stay with the visitor's token.
	public function test_a_sign_in_sent_from_another_site_leaves_the_graphics_with_the_token(): void {
		$shopper = self::factory()->user->create( array( 'role' => 'customer', 'user_email' => 'shopper+6@example.com' ) );
		$user    = get_userdata( $shopper );
		self::assertInstanceOf( \WP_User::class, $user );
		$_SERVER['HTTP_SEC_FETCH_SITE'] = 'cross-site';
		$_SERVER['HTTP_ORIGIN']         = 'https://elsewhere.example.com';
		try {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress's own.
			do_action( 'wp_login', $user->user_login, $user );
		} finally {
			unset( $_SERVER['HTTP_SEC_FETCH_SITE'], $_SERVER['HTTP_ORIGIN'] );
		}
		wp_set_current_user( $shopper );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own.
		do_action( 'woocommerce_guest_session_to_user_id', 't_0123456789abcdef0123456789abc', (string) $shopper );
		$store = $this->service( GraphicStore::class );
		foreach ( self::TOKENS as $token ) {
			self::assertSame( GraphicOwner::session( self::VISITOR )->key, $store->find( $token )?->owner, $token );
			self::assertNull( $this->service( OwnGraphics::class )->find( $token ), 'not the account\'s' );
		}
		self::assertSame( array(), $store->ofOwner( GraphicOwner::signedIn( $shopper )->key ) );
	}

	public function test_a_sign_in_sent_from_the_shops_own_pages_carries_them(): void {
		$shopper = self::factory()->user->create( array( 'role' => 'customer', 'user_email' => 'shopper+7@example.com' ) );
		$user    = get_userdata( $shopper );
		self::assertInstanceOf( \WP_User::class, $user );
		$_SERVER['HTTP_SEC_FETCH_SITE'] = 'same-origin';
		try {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress's own.
			do_action( 'wp_login', $user->user_login, $user );
		} finally {
			unset( $_SERVER['HTTP_SEC_FETCH_SITE'] );
		}
		wp_set_current_user( $shopper );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own.
		do_action( 'woocommerce_guest_session_to_user_id', 't_0123456789abcdef0123456789abc', (string) $shopper );
		self::assertCount( 2, $this->service( GraphicStore::class )->ofOwner( GraphicOwner::signedIn( $shopper )->key ) );
	}
}
