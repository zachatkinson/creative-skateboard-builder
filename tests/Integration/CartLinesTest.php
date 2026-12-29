<?php
/**
 * A build in the cart, kept together.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Cart\KitLineEntries;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Service\Build;
use CreativeBranding\SkateboardBuilder\Service\SpecIndexer;
use CreativeBranding\SkateboardBuilder\Support\Options;
use Automattic\WooCommerce\Blocks\Domain\Services\Hydration;
use Automattic\WooCommerce\Blocks\Package;
use CreativeBranding\SkateboardBuilder\Tests\Support\CartTestCase;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Spec, Cart, checkout and orders, Keeping it together. Roadmap, milestone 5, Done when: no route through any
 * cart can split, change or orphan a build.
 */
final class CartLinesTest extends CartTestCase {

	/**
	 * Ask a route of the Store API's cart.
	 *
	 * @param string               $method The method.
	 * @param string               $route  The route under the cart's.
	 * @param array<string, mixed> $body   The body.
	 */
	private function cart( string $method, string $route, array $body = array() ): WP_REST_Response {
		$request = new WP_REST_Request( $method, '/wc/store/v1/cart' . $route );
		$request->set_header( 'Content-Type', 'application/json' );
		$request->set_body( (string) wp_json_encode( $body ) );
		return rest_get_server()->dispatch( $request );
	}

	/**
	 * A loose product, in the cart beside the build.
	 */
	private function loose(): string {
		return (string) WC()->cart->add_to_cart( self::looseProduct( 'Sticker', '2' ), 3 );
	}

	/**
	 * Each line's quantity, by cart key.
	 *
	 * @return array<string, int>
	 */
	private static function quantities(): array {
		return array_map( static fn( array $item ): int => (int) $item['quantity'], WC()->cart->get_cart() );
	}

	/**
	 * Keep a count of a part, as the shop does.
	 *
	 * @param string $slot  The slot whose part it is.
	 * @param int    $stock How many the shop has.
	 */
	private function stock( string $slot, int $stock ): void {
		$product = wc_get_product( $this->parts[ $slot ] );
		$product->set_manage_stock( true );
		$product->set_stock_quantity( $stock );
		$product->save();
	}

	public function test_the_kits_quantity_sets_its_parts_by_every_route_and_the_totals_follow(): void {
		$loose    = $this->loose();
		$key      = $this->kitLine();
		$children = WC()->cart->get_cart()[ $key ][ Options::CART_CHILDREN ];
		$one      = array_intersect_key( self::quantities(), array_flip( $children ) );

		$response = $this->cart( 'POST', '/update-item', array( 'key' => $key, 'quantity' => 3 ) );
		self::assertSame( 200, $response->get_status(), (string) wp_json_encode( $response->get_data() ) );
		$now = self::quantities();
		foreach ( $one as $child => $each ) {
			self::assertSame( 3 * $each, $now[ $child ] );
		}
		self::assertSame( 3, $now[ $loose ] );
		self::assertSame( 3 * ( 70 + 2 * 27 + 32 + 15 + 4 + 8 ) + 6, (int) WC()->cart->get_subtotal(), 'worked out with the parts already following' );
		self::assertSame( (string) ( ( 3 * 183 + 6 ) * 100 ), $response->get_data()['totals']->total_items );

		// The classic cart's Update cart, and any plugin, set a quantity this way.
		WC()->cart->set_quantity( $key, 2 );
		foreach ( $one as $child => $each ) {
			self::assertSame( 2 * $each, self::quantities()[ $child ] );
		}
		self::assertSame( 2 * 183 + 6, (int) WC()->cart->get_subtotal() );

		// A part set alone, past every check, goes back to what its kit's line asks for.
		WC()->cart->set_quantity( $children[0], 9 );
		self::assertSame( 2 * $one[ $children[0] ], self::quantities()[ $children[0] ] );
	}

	public function test_a_parts_quantity_is_locked_in_the_store_api_and_refused_by_both_carts(): void {
		$key      = $this->kitLine( array(), 2 );
		$children = WC()->cart->get_cart()[ $key ][ Options::CART_CHILDREN ];
		$before   = self::quantities();

		$items = array_column( $this->cart( 'GET', '' )->get_data()['items'], null, 'key' );
		self::assertTrue( $items[ $key ]['quantity_limits']->editable );
		foreach ( $children as $child ) {
			self::assertFalse( $items[ $child ]['quantity_limits']->editable );
		}

		$response = $this->cart( 'POST', '/update-item', array( 'key' => $children[0], 'quantity' => 5 ) );
		self::assertContains( $response->get_status(), array( 400, 409 ), (string) wp_json_encode( $response->get_data() ) );
		self::assertSame( $before, self::quantities() );

		// The plugin's own answer to the Store API, were WooCommerce's lock not asked first.
		$item  = WC()->cart->get_cart()[ $children[0] ];
		$error = apply_filters( 'woocommerce_store_api_cart_item_quantity_validation', true, 5, $item['data'], $item );
		self::assertInstanceOf( WP_Error::class, $error );
		self::assertSame( 'cbuild_part_locked', $error->get_error_code() );
		self::assertSame( 'A part of a build comes in the quantity the build needs. Change the quantity of the build instead.', $error->get_error_message() );
		self::assertSame( 400, $error->get_error_data()['status'] );
		self::assertTrue( apply_filters( 'woocommerce_store_api_cart_item_quantity_validation', true, $before[ $children[0] ], $item['data'], $item ) );

		// The classic cart's Update cart (includes/class-wc-form-handler.php:859).
		self::assertFalse( apply_filters( 'woocommerce_update_cart_validation', true, $children[0], $item, 5 ) );
		self::assertSame( array( 'A part of a build comes in the quantity the build needs. Change the quantity of the build instead.' ), self::errors() );
		wc_clear_notices();
		self::assertTrue( apply_filters( 'woocommerce_update_cart_validation', true, $key, WC()->cart->get_cart()[ $key ], 9 ) );
		self::assertSame( array(), self::errors() );
	}

	public function test_a_kits_line_is_held_to_what_the_scarcest_part_allows(): void {
		$this->stock( 'deck', 5 );
		$this->stock( 'trucks', 7 );
		$key = $this->kitLine( array(), 2 );

		$items = array_column( $this->cart( 'GET', '' )->get_data()['items'], null, 'key' );
		self::assertSame( 3, $items[ $key ]['quantity_limits']->maximum, 'seven trucks, two a build' );

		$response = $this->cart( 'POST', '/update-item', array( 'key' => $key, 'quantity' => 4 ) );
		self::assertSame( 400, $response->get_status(), (string) wp_json_encode( $response->get_data() ) );
		self::assertSame( 2, self::quantities()[ $key ] );

		$item  = WC()->cart->get_cart()[ $key ];
		$error = apply_filters( 'woocommerce_store_api_cart_item_quantity_validation', true, 6, $item['data'], $item );
		self::assertInstanceOf( WP_Error::class, $error );
		self::assertSame( 'cbuild_build_refused', $error->get_error_code() );
		self::assertSame( 'Deck: the shop has fewer of Deck than a build takes. Choose another part. Trucks: the shop has fewer of Trucks than a build takes. Choose another part.', $error->get_error_message() );
		self::assertSame(
			array(
				array( 'code' => 'part_short', 'slot' => 'deck', 'part' => $this->parts['deck'] ),
				array( 'code' => 'part_short', 'slot' => 'trucks', 'part' => $this->parts['trucks'] ),
			),
			$error->get_error_data()['problems']
		);

		self::assertFalse( apply_filters( 'woocommerce_update_cart_validation', true, $key, $item, 4 ) );
		self::assertSame( array( 'Trucks: the shop has fewer of Trucks than a build takes. Choose another part.' ), self::errors() );
		wc_clear_notices();
		self::assertTrue( apply_filters( 'woocommerce_update_cart_validation', true, $key, $item, 3 ) );

		$response = $this->cart( 'POST', '/update-item', array( 'key' => $key, 'quantity' => 3 ) );
		self::assertSame( 200, $response->get_status() );
		self::assertSame( 3, self::quantities()[ $key ] );
	}

	/**
	 * The 1.9.0 release audit's COH-B4-1 (D-2334): the Store API refuses an add and a change of a line's quantity
	 * alike, with the same code, every sentence, the same status and the same problems.
	 */
	public function test_an_add_and_a_change_of_quantity_the_stock_refuses_are_answered_alike(): void {
		$this->stock( 'deck', 5 );
		$this->stock( 'trucks', 7 );
		$add = $this->store(
			array(
				'id'       => $this->kit,
				'quantity' => 6,
				'cbuild'   => array( 'picks' => $this->picks() ),
			)
		);
		$key  = $this->kitLine();
		$item = WC()->cart->get_cart()[ $key ];
		$line = apply_filters( 'woocommerce_store_api_cart_item_quantity_validation', true, 6, $item['data'], $item );
		self::assertInstanceOf( WP_Error::class, $line );
		$data = $add->get_data();
		self::assertSame(
			array( $line->get_error_code(), esc_html( $line->get_error_message() ), $line->get_error_data()['status'], $line->get_error_data()['problems'] ),
			array( $data['code'], $data['message'], $add->get_status(), $data['data']['problems'] )
		);
		self::assertSame( 'Deck: the shop has fewer of Deck than a build takes. Choose another part. Trucks: the shop has fewer of Trucks than a build takes. Choose another part.', $line->get_error_message() );
	}

	public function test_removing_any_line_of_a_build_removes_all_of_it_by_every_route(): void {
		$loose  = $this->loose();
		$first  = $this->kitLine();
		$second = $this->kitLine();
		$third  = $this->kitLine();
		self::assertCount( 22, WC()->cart->get_cart() );

		$child = WC()->cart->get_cart()[ $first ][ Options::CART_CHILDREN ][3];
		self::assertSame( 200, $this->cart( 'POST', '/remove-item', array( 'key' => $child ) )->get_status() );
		self::assertCount( 15, WC()->cart->get_cart(), 'from a part, through the Store API' );
		self::assertArrayNotHasKey( $first, WC()->cart->get_cart() );

		self::assertSame( 200, $this->cart( 'POST', '/remove-item', array( 'key' => $second ) )->get_status() );
		self::assertCount( 8, WC()->cart->get_cart(), 'from the kit' );

		WC()->cart->set_quantity( WC()->cart->get_cart()[ $third ][ Options::CART_CHILDREN ][0], 0 );
		self::assertSame( array( $loose ), array_keys( WC()->cart->get_cart() ), 'and a quantity of none is a removal' );
		self::assertSame( 6, (int) WC()->cart->get_subtotal() );
	}

	public function test_the_classic_carts_undo_brings_the_whole_build_back(): void {
		$key      = $this->kitLine( array(), 2 );
		$children = WC()->cart->get_cart()[ $key ][ Options::CART_CHILDREN ];
		$before   = self::quantities();

		foreach ( array( $children[2], $key ) as $removed ) {
			WC()->cart->remove_cart_item( $removed );
			self::assertSame( array(), WC()->cart->get_cart() );
			WC()->cart->restore_cart_item( $removed );
			self::assertEquals( $before, self::quantities() );
			$line = WC()->cart->get_cart()[ $key ];
			self::assertSame( $children, $line[ Options::CART_CHILDREN ] );
			self::assertTrue( $line['data']->is_purchasable(), 'the kit\'s line is one the cart sells' );
			self::assertSame( 2 * 183, (int) WC()->cart->get_subtotal() );
			self::assertSame( array(), WC()->cart->get_removed_cart_contents() );
		}
	}

	public function test_the_cart_is_looked_over_and_a_build_that_came_apart_is_taken_out(): void {
		$loose = $this->loose();
		$this->cart( 'GET', '' );
		self::assertSame( array(), $this->cart( 'GET', '' )->get_data()['errors'], 'a cart with no build in it' );

		$key      = $this->kitLine();
		$children = WC()->cart->get_cart()[ $key ][ Options::CART_CHILDREN ];
		self::assertSame( array(), $this->cart( 'GET', '' )->get_data()['errors'] );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own, as its cart page does it.
		do_action( 'woocommerce_check_cart_items' );
		self::assertSame( array(), self::errors() );
		self::assertCount( 8, WC()->cart->get_cart() );

		// A part's line lost past every hook, as a session cut short or another plugin's filter leaves it.
		unset( WC()->cart->cart_contents[ $children[1] ] );
		$errors = $this->cart( 'GET', '' )->get_data()['errors'];
		self::assertSame( array( 'A build in your cart had lost one of its parts and was removed. Add the build again.' ), array_column( $errors, 'message' ) );
		self::assertSame( array( $loose ), array_keys( WC()->cart->get_cart() ) );
		self::assertSame( array(), $this->cart( 'GET', '' )->get_data()['errors'], 'said once' );

		// And a kit's line lost, on the classic cart's page.
		$key = $this->kitLine();
		unset( WC()->cart->cart_contents[ $key ] );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own.
		do_action( 'woocommerce_check_cart_items' );
		self::assertSame( array( 'A build in your cart had lost one of its parts and was removed. Add the build again.' ), self::errors() );
		self::assertSame( array( $loose ), array_keys( WC()->cart->get_cart() ) );
	}

	// Cowork's 1.12.0 review, #388 (D-3845): two builds of one kit held for the same sold-out part said the same
	// sentences twice, with nothing to tell them apart, and the cart's lines carried no mark. Each is named with its place
	// among the kit's builds in the cart, and its line says the same place.
	public function test_two_held_builds_of_one_kit_are_told_apart_in_the_notice_and_on_their_lines(): void {
		$first  = $this->kitLine();
		$second = $this->kitLine();
		$this->stock( 'grip', 0 );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own.
		do_action( 'woocommerce_check_cart_items' );
		$errors = self::errors();
		self::assertContains( 'Complete (1 of 2) cannot be bought as it is now. Use Edit build to change it, or remove it to check out.', $errors, implode( ' | ', $errors ) );
		self::assertContains( 'Complete (2 of 2) cannot be bought as it is now. Use Edit build to change it, or remove it to check out.', $errors, implode( ' | ', $errors ) );
		wc_clear_notices();
		$said = array_column( $this->cart( 'GET', '' )->get_data()['errors'], 'message' );
		self::assertCount( 1, $said, implode( ' | ', $said ) );
		self::assertStringStartsWith( 'Complete (1 of 2) cannot be bought as it is now.', $said[0] );
		self::assertStringContainsString( ' Complete (2 of 2) cannot be bought as it is now.', $said[0] );
		// From 1.14.0 each line's name says its place, and no entry under Build says it again (#412, D-4083).
		foreach ( array( $first => 'Complete (1 of 2)', $second => 'Complete (2 of 2)' ) as $key => $named ) {
			$item = WC()->cart->get_cart()[ $key ];
			self::assertSame( $named, apply_filters( 'woocommerce_cart_item_name', 'Complete', $item, $key ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own.
			$data = apply_filters( 'woocommerce_get_item_data', array(), $item ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- as above.
			self::assertNotContains( 'Build', array_column( $data, 'key' ), $named );
		}
	}

	// #412 (D-4083): two builds of one kit gave the classic cart and the Cart block the same names, "Edit build:
	// Complete" twice and the remove links alike. Each kit line's name, its Edit build's and the Store API's name, which
	// the Cart block's remove button says, carry its place; one build of a kit is named as before.
	public function test_two_builds_of_one_kit_are_named_apart_in_both_carts(): void {
		$keys = array( $this->kitLine(), $this->kitLine() );
		$said = array_column( $this->cart( 'GET', '' )->get_data()['items'], null, 'key' );
		foreach ( $keys as $at => $key ) {
			$named = sprintf( 'Complete (%d of 2)', $at + 1 );
			$item  = WC()->cart->get_cart()[ $key ];
			self::assertSame( $named, apply_filters( 'woocommerce_cart_item_name', 'Complete', $item, $key ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own.
			$data = apply_filters( 'woocommerce_get_item_data', array(), $item ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- as above.
			self::assertStringContainsString( 'aria-label="Edit build: ' . $named . '"', implode( ' ', array_column( $data, 'display' ) ) );
			self::assertSame( $named, ( (array) $said[ $key ]['extensions']->{'creative-skateboard-builder'} )['name'] ?? null );
		}
		// The previous release's KitLineData asks KitLineEntries, which reads the build and kit itself and gives the same
		// Edit build (the 1.14.0 whole read's SRV-63).
		$entries = KitLineEntries::of( array(), WC()->cart->get_cart()[ $keys[0] ], $this->service( Kits::class ), null, 'Complete (1 of 2)', true, '' );
		self::assertStringContainsString( 'aria-label="Edit build: Complete (1 of 2)"', implode( ' ', array_column( $entries, 'display' ) ) );
		WC()->cart->remove_cart_item( $keys[1] );
		$item = WC()->cart->get_cart()[ $keys[0] ];
		self::assertSame( 'Complete', apply_filters( 'woocommerce_cart_item_name', 'Complete', $item, $keys[0] ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own.
	}

	public function test_one_build_of_a_kit_carries_no_place(): void {
		$key = $this->kitLine();
		$this->stock( 'grip', 0 );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own.
		do_action( 'woocommerce_check_cart_items' );
		self::assertSame( 'Complete cannot be bought as it is now. Use Edit build to change it, or remove it to check out.', self::errors()[0] );
		// The 1.14.0 audit's TPHP-5: named as before, and no entry under Build, as two builds' lines are checked above.
		$item = WC()->cart->get_cart()[ $key ];
		self::assertSame( 'Complete', apply_filters( 'woocommerce_cart_item_name', 'Complete', $item, $key ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- as above.
		$data = apply_filters( 'woocommerce_get_item_data', array(), $item ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- as above.
		self::assertNotContains( 'Build', array_column( $data, 'key' ) );
	}

	public function test_a_build_the_shop_would_no_longer_sell_stops_the_order_and_stays(): void {
		$key = $this->kitLine();

		// The deck's spec changes after the build is in the cart: it is now too wide for the trucks.
		$this->deckTooWide();
		$this->stock( 'grip', 0 );

		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own.
		do_action( 'woocommerce_check_cart_items' );
		$errors = self::errors();
		self::assertCount( 7, WC()->cart->get_cart(), 'the build stays, for the shopper to change' );
		self::assertNotSame( array(), preg_grep( '/^Trucks: /', $errors ), implode( ' | ', $errors ) );
		self::assertNotSame( array(), preg_grep( '/^Grip: /', $errors ), implode( ' | ', $errors ) );
		// The reviews of milestone 5: the notice names the build and says what to do, before it says why.
		self::assertSame( 'Complete cannot be bought as it is now. Use Edit build to change it, or remove it to check out.', $errors[0] );
		wc_clear_notices();

		// The Store API's one error says it all, for the Cart block, which keys a notice by its code (#240, D-2007).
		$errors = array_column( $this->cart( 'GET', '' )->get_data()['errors'], 'message' );
		self::assertCount( 1, $errors, implode( ' | ', $errors ) );
		self::assertStringStartsWith( 'Complete cannot be bought as it is now. Use Edit build to change it, or remove it to check out. ', $errors[0] );
		self::assertStringContainsString( ' Trucks: ', $errors[0], 'and the Store API says the same' );
		self::assertStringContainsString( ' Grip: ', $errors[0] );

		// The kit taken down.
		$kit = wc_get_product( $this->kit );
		$kit->set_status( 'draft' );
		$kit->save();
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own.
		do_action( 'woocommerce_check_cart_items' );
		self::assertSame( array( 'Complete is no longer sold. Remove it from your cart to check out.' ), self::errors(), 'and nothing is said of an add that never happened' );
		self::assertArrayHasKey( $key, WC()->cart->get_cart() );
	}

	// Issue #116, the auditor's M12 should-fix 4: a part the shop keeps out of the builder after a build with it was
	// carted is drift as a spec changed is: the build stays for the shopper to change, and the order stops, naming it.
	public function test_a_part_kept_out_after_the_build_was_carted_stops_the_order_and_is_named(): void {
		$key  = $this->kitLine();
		$deck = wc_get_product( $this->parts['deck'] );
		$deck->update_meta_data( Options::META_NOT_OFFERED, 'yes' );
		$deck->save();

		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own.
		do_action( 'woocommerce_check_cart_items' );
		$errors = self::errors();
		self::assertArrayHasKey( $key, WC()->cart->get_cart(), 'the build stays, for the shopper to change' );
		self::assertSame( 'Complete cannot be bought as it is now. Use Edit build to change it, or remove it to check out.', $errors[0] ?? '' );
		self::assertContains( 'Deck: Deck is no longer offered here. Choose another part.', $errors, implode( ' | ', $errors ) );
		wc_clear_notices();

		$errors = array_column( $this->cart( 'GET', '' )->get_data()['errors'], 'message' );
		self::assertCount( 1, $errors, 'one error, for the Cart block (#240, D-2007)' );
		self::assertStringStartsWith( 'Complete cannot be bought as it is now. Use Edit build to change it, or remove it to check out. Deck: Deck is no longer offered here. Choose another part.', $errors[0], 'and the Store API says the same' );
	}

	/**
	 * The 1.6.0 audit's S11-7: one part sold out after the build was carted told the shopper to throw the build away
	 * and build it again, beside Edit build, and named the slot alone (SPEC.md: "told which part changed").
	 */
	public function test_a_part_sold_out_after_the_build_was_carted_is_named_and_edit_build_is_the_way_on(): void {
		$this->kitLine();
		$this->stock( 'wheels', 0 );

		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own.
		do_action( 'woocommerce_check_cart_items' );
		self::assertSame(
			array(
				'Complete cannot be bought as it is now. Use Edit build to change it, or remove it to check out.',
				'Wheels: Wheels is sold out. Choose another part.',
			),
			self::errors()
		);
	}

	/**
	 * The Store API cart's errors, as the Cart block reads them: each one's code and message.
	 *
	 * @return list<array{string, string}>
	 */
	private function storeErrors(): array {
		return array_map( static fn( array $error ): array => array( (string) $error['code'], (string) $error['message'] ), $this->cart( 'GET', '' )->get_data()['errors'] );
	}

	/**
	 * The cart read again from the session, its products as the shop has them now, as the next request reads it.
	 */
	private static function fresh(): void {
		WC()->cart->set_session();
		WC()->cart->cart_contents = array();
		WC()->cart->get_cart_from_session();
		self::assertSame( array(), self::errors(), 'nothing taken out on the way' );
	}

	/**
	 * What the classic cart says of the cart, its notices read together as one sentence after another.
	 */
	private static function classic(): string {
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own.
		do_action( 'woocommerce_check_cart_items' );
		$said = implode( ' ', self::errors() );
		wc_clear_notices();
		return $said;
	}

	/**
	 * Cowork's 1.7.0 review, F2 (#240), case 1: in the Cart block a build whose part sold out said only WooCommerce's
	 * "Please remove it from your cart", of a part's line that has no remove button, since the Store API stops at the
	 * part's stock before `woocommerce_check_cart_items` runs (D-2007). The cart's one error is the builder's: the
	 * kit, Edit build or remove it, and the part.
	 */
	public function test_the_store_apis_cart_says_a_sold_out_parts_build_in_the_builders_words(): void {
		$this->kitLine();
		$this->stock( 'wheels', 0 );
		self::fresh();
		self::assertSame(
			array(
				array( 'cbuild_build_refused', 'Complete cannot be bought as it is now. Use Edit build to change it, or remove it to check out. Wheels: Wheels is sold out. Choose another part.' ),
			),
			$this->storeErrors()
		);
		self::assertCount( 7, WC()->cart->get_cart(), 'the build stays, for the shopper to change' );
	}

	/**
	 * Cowork's 1.11.0 review, #362 (D-3701): the page Edit build opens draws WooCommerce's Mini-Cart from the cart as it
	 * is then, its errors as notices nothing draws again, so once Save changes had replaced a refused build the drawer
	 * went on saying the old build could not be bought. The cart that page draws leaves out the edited build's refusal
	 * alone: another refused build is still said, in its own words, and no stock error of WooCommerce's takes the edited
	 * build's place.
	 */
	public function test_the_page_that_edits_a_build_draws_the_cart_without_that_builds_refusal_alone(): void {
		$edited = $this->kitLine();
		$this->kitLine( array(), 2 );
		$this->stock( 'wheels', 0 );
		self::fresh();
		// Each drawn as a page request of its own: the look over the cart a REST request kept is forgotten first, as a
		// new request has none (D-2012).
		$drawn = static function (): array {
			apply_filters( 'rest_pre_dispatch', null, rest_get_server(), new WP_REST_Request() );
			$errors = Package::container()->get( Hydration::class )->get_rest_api_response_data( '/wc/store/v1/cart' )['body']['errors'] ?? array();
			return array_map( static fn( array $error ): array => array( (string) $error['code'], substr_count( (string) $error['message'], 'cannot be bought as it is now' ) ), $errors );
		};
		self::assertSame( array( array( 'cbuild_build_refused', 2 ) ), $drawn(), 'a page that edits no build says both' );
		try {
			$_GET['cbuild'] = array( '_replace' => '0b6f3a52-6a3c-4f4e-9d2a-2a8c1c0c5f7e' );
			self::assertSame( array( array( 'cbuild_build_refused', 2 ) ), $drawn(), 'nor one that edits a build the cart does not hold' );
			$_GET['cbuild'] = array( '_replace' => Build::read( WC()->cart->get_cart()[ $edited ][ Options::CART_BUILD ] )->id ?? '' );
			self::assertSame( array( array( 'cbuild_build_refused', 1 ) ), $drawn(), 'the page that edits one says the other alone' );
			WC()->cart->remove_cart_item( array_keys( WC()->cart->get_cart() )[7] ?? '' );
			self::assertCount( 7, WC()->cart->get_cart(), 'the edited build alone' );
			self::assertSame( array(), $drawn(), 'nothing said of it, nor WooCommerce\'s stock error in its place' );
		} finally {
			unset( $_GET['cbuild'] );
		}
		self::assertSame( array( array( 'cbuild_build_refused', 1 ) ), $drawn(), 'and every other page says it' );
	}

	/**
	 * F2's case 2: a build that no longer fits made three errors with one code, and the Cart block, which keys a
	 * notice by its code, showed the last alone. One error, of the plugin's code, says it all; two builds in one.
	 */
	public function test_the_store_apis_cart_says_a_build_that_no_longer_fits_in_one_error(): void {
		$this->kitLine();
		$this->kitLine( array(), 2 );
		$deck = wc_get_product( $this->parts['deck'] );
		$deck->update_meta_data( Options::META_NOT_OFFERED, 'yes' );
		$deck->save();
		self::fresh();
		$errors = $this->storeErrors();
		self::assertSame( array( 'cbuild_build_refused' ), array_column( $errors, 0 ), 'one notice for the block' );
		// Two builds of the kit, each named with its place among them (#388, D-3845).
		self::assertStringStartsWith( 'Complete (1 of 2) cannot be bought as it is now. Use Edit build to change it, or remove it to check out. Deck: Deck is no longer offered here.', $errors[0][1] ?? '' );
		self::assertStringContainsString( ' Complete (2 of 2) cannot be bought as it is now.', $errors[0][1] ?? '' );
		self::assertSame( self::classic(), $errors[0][1] ?? '', 'what the classic cart says, each build in the cart\'s order' );
	}

	/**
	 * Cowork's 1.7.0 review, F1 (#239): a part that no longer fits after the build was carted was "the part chosen" in
	 * both carts, where a sold-out one is named. Each part that no longer fits is named, by both carts.
	 */
	public function test_a_part_that_no_longer_fits_after_the_build_was_carted_is_named_by_both_carts(): void {
		$this->kitLine();
		$this->deckTooWide();
		$named = array(
			'Deck: Deck does not fit the rest of the build. Choose another part, or change the parts it does not fit.',
			'Trucks: Trucks does not fit the rest of the build. Choose another part, or change the parts it does not fit.',
		);

		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own.
		do_action( 'woocommerce_check_cart_items' );
		$errors = self::errors();
		foreach ( $named as $sentence ) {
			self::assertContains( $sentence, $errors, implode( ' | ', $errors ) );
		}
		wc_clear_notices();

		$said = implode( ' ', array_column( $this->storeErrors(), 1 ) );
		foreach ( $named as $sentence ) {
			self::assertStringContainsString( esc_html( $sentence ), $said, 'and the Store API names it too, in its one error (D-2007)' );
		}
	}

	// The 1.8.0 audit (D-2012): WooCommerce checks each line of the Store API's cart on every cart answer, and each kit's
	// line looked the whole cart over again, so N builds cost N² + N re-checks an answer. Each build is now re-checked
	// once for the per-line checks and once for woocommerce_check_cart_items, however many the cart holds. A re-check
	// asks whether the kit is public, which reads the kit's password through WooCommerce's getter and its filter.
	public function test_the_store_api_cart_re_checks_each_build_as_often_however_many_the_cart_holds(): void {
		$checked = 0;
		$count   = static function ( mixed $password ) use ( &$checked ): mixed {
			++$checked;
			return $password;
		};
		$asked   = function () use ( &$checked, $count ): int {
			$checked = 0;
			add_filter( 'woocommerce_product_get_post_password', $count );
			$status = $this->cart( 'GET', '' )->get_status();
			remove_filter( 'woocommerce_product_get_post_password', $count );
			self::assertSame( 200, $status );
			return $checked;
		};
		$this->kitLine();
		$one = $asked();
		$this->kitLine();
		$this->kitLine();
		self::assertGreaterThan( 0, $one, 'one build, re-checked' );
		self::assertSame( 3 * $one, $asked(), 'three builds, each re-checked as often as one alone' );
	}

	/**
	 * The deck's spec changes after the build is in the cart: it is now too wide for the trucks. The job a save
	 * queues, run.
	 */
	private function deckTooWide(): void {
		$deck = wc_get_product( $this->parts['deck'] );
		$deck->update_meta_data(
			Options::META_SPECS,
			array(
				'deck_width'   => '9.5000',
				'deck_length'  => '32.0000',
				'hole_pattern' => 'new_school',
			)
		);
		$deck->save();
		$this->service( SpecIndexer::class )->index( $deck->get_id() );
	}
}
