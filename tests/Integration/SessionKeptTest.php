<?php
/**
 * A session of another class than WooCommerce's handler is written all the same.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Port\Cart;
use CreativeBranding\SkateboardBuilder\Port\GraphicOwners;
use CreativeBranding\SkateboardBuilder\Port\PlacedArts;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;

/**
 * The release audit's ALL-E2 (D-2976): a site may put a session handler of its own in WooCommerce's place
 * (`woocommerce_session_handler`), one that extends `WC_Session` alone. The visitor's token and their placement set
 * its cookie and save its data as they do WooCommerce's own, through the one `Adapter\SessionKept`.
 */
final class SessionKeptTest extends IntegrationTestCase {

	/**
	 * WooCommerce's own session, put back after each test.
	 *
	 * @var mixed
	 */
	private $session;

	public function set_up(): void {
		parent::set_up();
		$this->session = WC()->session;
		// A handler that is a WC_Session and not a WC_Session_Handler, with the two methods core calls on any handler.
		WC()->session = new class() extends \WC_Session {
			/**
			 * What was called, in order.
			 *
			 * @var list<string>
			 */
			public array $calls = array();

			public function set_customer_session_cookie( bool $set ): void {
				$this->calls[] = 'cookie:' . ( $set ? '1' : '0' );
			}

			public function save_data(): void {
				$this->calls[] = 'save';
			}
		};
	}

	public function tear_down(): void {
		WC()->session = $this->session;
		parent::tear_down();
	}

	public function test_a_visitors_token_sets_the_cookie_and_saves_on_a_handler_of_another_class(): void {
		wp_set_current_user( 0 );
		$owner = $this->service( GraphicOwners::class )->current( true );
		self::assertNotNull( $owner );
		self::assertSame( array( 'cookie:1', 'save' ), WC()->session->calls, 'the cookie, then the save' );
		self::assertIsString( WC()->session->get( GraphicKeys::SESSION ) );
		$this->service( GraphicOwners::class )->current( true );
		self::assertCount( 2, WC()->session->calls, 'a token already there writes nothing' );
	}

	public function test_a_placement_sets_the_cookie_and_saves_on_a_handler_of_another_class(): void {
		$this->service( PlacedArts::class )->keep( 77, 'abababababababababababababababab', '0,0,150000,0' );
		self::assertSame( array( 'cookie:1', 'save' ), WC()->session->calls );
		$this->service( PlacedArts::class )->forget( 77 );
		self::assertSame( array( 'cookie:1', 'save', 'cookie:1', 'save' ), WC()->session->calls, 'and taking it off' );
	}

	// The 1.11.0 audit's ALL-E-1 (D-3423): the cart written before the REST answer goes out (#51, #108) is written on a
	// handler of another class too, and sets no cookie, as before.
	public function test_a_kept_cart_saves_a_handler_of_another_class_and_sets_no_cookie(): void {
		$this->service( Cart::class )->keep();
		self::assertSame( array( 'save' ), WC()->session->calls );
	}
}
