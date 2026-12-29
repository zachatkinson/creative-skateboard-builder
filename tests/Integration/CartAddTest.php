<?php
/**
 * A build added to the cart, by both routes.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use Closure;
use CreativeBranding\SkateboardBuilder\Service\Build;
use CreativeBranding\SkateboardBuilder\Service\BuildState;
use CreativeBranding\SkateboardBuilder\Service\SpecIndexer;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\CartTestCase;
use RuntimeException;
use WC_AJAX;
use WC_Product_Simple;
use CreativeBranding\SkateboardBuilder\Adapter\KitDocuments;

/**
 * Spec, Cart, checkout and orders, Adding a build: the same three steps whichever way it arrives, the Store API
 * or the classic form. Roadmap, milestone 5: a bare kit is refused. Issue #26: the cart reads a picked part from
 * WooCommerce itself.
 */
final class CartAddTest extends CartTestCase {

	public function test_the_store_api_adds_the_kit_with_its_build_and_a_line_for_each_part(): void {
		$this->addBuild( array( 'assembly' => true ), 2 );

		$builds = self::builds();
		self::assertCount( 1, $builds );
		self::assertCount( 7, WC()->cart->get_cart(), 'the kit and six parts' );
		self::assertSame( $this->kit, $builds[0]['build']->kit );
		self::assertSame( $this->picks(), $builds[0]['build']->picks );
		self::assertTrue( $builds[0]['build']->assembly );
		self::assertTrue( wp_is_uuid( $builds[0]['build']->id, 4 ) );
		self::assertSame( 2, $builds[0]['quantity'] );
		self::assertSame( '15.00', $builds[0]['price'], 'the assembly fee' );
		$expected = array();
		foreach ( $this->picks() as $slot => $part ) {
			$expected[ $slot ] = array( $part, 2 * $builds[0]['build']->quantities[ $slot ] );
		}
		self::assertSame( $expected, $builds[0]['parts'], 'each part at what two builds take of it' );
		self::assertSame( 2, $builds[0]['build']->quantities['trucks'], 'trucks sold singly: a build takes a pair' );

		WC()->cart->calculate_totals();
		self::assertSame( 2 * ( 70 + 2 * 27 + 32 + 15 + 4 + 8 + 15 ), (int) WC()->cart->get_subtotal(), "each part at the shop's own price, and the fee" );
	}

	public function test_the_form_adds_the_same_build_with_the_kits_default_for_assembly(): void {
		$this->form( array( 'picks' => array_map( 'strval', $this->picks() ) ) );
		self::assertSame( array(), self::errors() );

		$builds = self::builds();
		self::assertCount( 1, $builds );
		self::assertCount( 7, WC()->cart->get_cart() );
		self::assertSame( $this->picks(), $builds[0]['build']->picks );
		self::assertFalse( $builds[0]['build']->assembly );
		self::assertSame( '0.00', $builds[0]['price'], 'no assembly, no fee' );
		self::assertSame( array_keys( $this->picks() ), array_keys( $builds[0]['parts'] ) );
		self::assertNotSame( array(), wc_get_notices( 'success' ), "WooCommerce's own message that it was added" );
	}

	// The options audit's B6 (D-651), a hostile post: a kit that says always or never is followed by the Store API and by
	// the form whatever is sent, the kit's line charging the fee only for a build it assembles.
	public function test_a_kit_that_decides_assembly_is_followed_by_both_routes_whatever_is_posted(): void {
		$product = wc_get_product( $this->kit );
		self::assertInstanceOf( \CreativeBranding\SkateboardBuilder\Adapter\KitProduct::class, $product );
		foreach ( array(
			'always' => array( true, '15.00' ),
			'never'  => array( false, '0.00' ),
		) as $choice => [ $assembled, $price ] ) {
			KitDocuments::write( $product, \CreativeBranding\SkateboardBuilder\Support\Options::META_KIT_SETTINGS, array( 'schema_version' => 1, 'assembly' => $choice ) );
			$product->save();
			foreach ( array( true, false, 'yes', '0' ) as $sent ) {
				WC()->cart->empty_cart();
				$this->addBuild( array( 'assembly' => $sent ) );
				self::assertSame( array( $assembled, $price ), array( self::builds()[0]['build']->assembly, self::builds()[0]['price'] ), $choice . ', the Store API, sent ' . var_export( $sent, true ) );

				WC()->cart->empty_cart();
				$this->form(
					array(
						'picks'    => array_map( 'strval', $this->picks() ),
						'assembly' => is_bool( $sent ) ? ( $sent ? '1' : '0' ) : $sent,
					)
				);
				self::assertSame( array(), self::errors() );
				self::assertSame( array( $assembled, $price ), array( self::builds()[0]['build']->assembly, self::builds()[0]['price'] ), $choice . ', the form, sent ' . var_export( $sent, true ) );
			}
		}
	}

	// Walkthrough D-4 (D-2771, D-2825): a deck sold alone, from a kit with the deck required and the rest optional, has
	// nothing to assemble. Asked for, assembly is neither charged nor named on its line, even where the kit says always;
	// a build with a part besides the deck is assembled as the kit decides.
	public function test_a_deck_alone_is_not_assembled_or_charged_and_its_line_names_no_assembly(): void {
		$product = wc_get_product( $this->kit );
		self::assertInstanceOf( \CreativeBranding\SkateboardBuilder\Adapter\KitProduct::class, $product );
		$slots = KitDocuments::read( $product, \CreativeBranding\SkateboardBuilder\Support\Options::META_KIT_SLOTS );
		self::assertIsArray( $slots );
		self::assertIsArray( $slots['slots'] );
		foreach ( $slots['slots'] as $at => $slot ) {
			$slots['slots'][ $at ]['required'] = 'deck' === $slot['key'];
		}
		KitDocuments::write( $product, \CreativeBranding\SkateboardBuilder\Support\Options::META_KIT_SLOTS, $slots );
		$product->save();
		$deck = array( 'deck' => $this->picks()['deck'] );
		foreach ( array( 'shopper', 'always' ) as $choice ) {
			KitDocuments::write( $product, \CreativeBranding\SkateboardBuilder\Support\Options::META_KIT_SETTINGS, array( 'schema_version' => 1, 'assembly' => $choice ) );
			$product->save();
			WC()->cart->empty_cart();
			$response = $this->store(
				array(
					'id'     => $this->kit,
					'cbuild' => array(
						'picks'    => $deck,
						'assembly' => true,
					),
				)
			);
			self::assertSame( 201, $response->get_status(), (string) wp_json_encode( $response->get_data() ) );
			self::assertSame( array( false, '0.00' ), array( self::builds()[0]['build']->assembly, self::builds()[0]['price'] ), $choice . ': the deck alone' );
			$line = null;
			foreach ( WC()->cart->get_cart() as $item ) {
				if ( \CreativeBranding\SkateboardBuilder\Support\Options::PRODUCT_TYPE_KIT === $item['data']->get_type() ) {
					$line = $item;
				}
			}
			self::assertNotNull( $line );
			$data = apply_filters( 'woocommerce_get_item_data', array(), $line ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own.
			self::assertStringNotContainsString( 'Assembly', (string) wp_json_encode( $data ), $choice . ': its line names no assembly' );
		}
		WC()->cart->empty_cart();
		$this->addBuild( array( 'assembly' => true ) );
		self::assertSame( array( true, '15.00' ), array( self::builds()[0]['build']->assembly, self::builds()[0]['price'] ), 'with its parts, it is assembled' );
	}

	public function test_two_builds_alike_are_two_lines_each_with_parts_of_its_own(): void {
		$this->addBuild();
		$this->addBuild();
		$builds = self::builds();
		self::assertCount( 2, $builds );
		self::assertCount( 14, WC()->cart->get_cart() );
		self::assertNotSame( $builds[0]['build']->id, $builds[1]['build']->id );
		self::assertSame( array( 1, 1 ), array_column( $builds, 'quantity' ) );
	}

	public function test_edit_builds_add_takes_the_place_of_the_build_it_came_from_by_both_routes(): void {
		$add = fn( array $build ) => $this->store(
			array(
				'id'     => $this->kit,
				'cbuild' => $build,
			)
		);
		self::assertSame( 201, $add( array( 'picks' => $this->picks() ) )->get_status() );
		self::assertSame( 201, $add( array( 'picks' => $this->picks() ) )->get_status() );
		[ $first, $second ] = array_column( self::builds(), 'build' );

		$response = $add(
			array(
				'picks'    => $this->picks(),
				'assembly' => true,
				'replace'  => $first->id,
			)
		);
		self::assertSame( 201, $response->get_status() );
		$builds = array_column( self::builds(), 'build' );
		self::assertCount( 2, $builds, 'the first is gone, its parts with it' );
		self::assertCount( 14, WC()->cart->get_cart() );
		self::assertSame( $second->id, $builds[0]->id, 'the other build stays' );
		self::assertTrue( $builds[1]->assembly, 'and the edited one is in its place' );
		self::assertSame( 14, count( $response->get_data()['items'] ), 'the Store API\'s answer is the cart after the swap' );

		$this->form(
			array(
				'picks'   => $this->picks(),
				'replace' => $builds[1]->id,
			)
		);
		$after = array_column( self::builds(), 'build' );
		self::assertCount( 2, $after, 'the form replaces as the Store API does' );
		self::assertFalse( $after[1]->assembly );
		self::assertNotSame( $builds[1]->id, $after[1]->id );
	}

	public function test_an_edited_build_keeps_the_quantity_the_cart_held_of_the_one_it_replaces_by_both_routes(): void {
		$this->addBuild();
		$old = self::builds()[0];
		WC()->cart->set_quantity( $old['key'], 3 );

		$this->addBuild( array( 'assembly' => true, 'replace' => $old['build']->id ) );
		$builds = self::builds();
		self::assertCount( 1, $builds );
		self::assertSame( 3, $builds[0]['quantity'], 'the review sends 1; the cart held 3, and keeps 3 (D-157)' );
		foreach ( $builds[0]['parts'] as $slot => [ , $quantity ] ) {
			self::assertSame( 3 * $builds[0]['build']->quantities[ $slot ], $quantity, "each part at what three builds take of it: $slot" );
		}

		$this->form(
			array(
				'picks'   => $this->picks(),
				'replace' => $builds[0]['build']->id,
			)
		);
		self::assertSame( array(), self::errors() );
		$after = self::builds();
		self::assertCount( 1, $after );
		self::assertSame( 3, $after[0]['quantity'], 'the form keeps it as the Store API does' );
	}

	public function test_an_edited_build_whose_parts_the_old_one_holds_the_last_of_is_taken(): void {
		$this->addBuild();
		$old = self::builds()[0];
		WC()->cart->set_quantity( $old['key'], 2 );
		$deck = wc_get_product( $this->parts['deck'] );
		$deck->set_manage_stock( true );
		$deck->set_stock_quantity( 2 );
		$deck->save();

		$this->addBuild( array( 'assembly' => true, 'replace' => $old['build']->id ), 0, 'the two decks the old build holds are the new one\'s once it goes' );
		$builds = self::builds();
		self::assertCount( 1, $builds );
		self::assertTrue( $builds[0]['build']->assembly );
		self::assertSame( 2, $builds[0]['quantity'] );
	}

	public function test_an_edited_build_with_a_part_woocommerce_will_not_add_puts_the_old_one_back_whole(): void {
		$this->addBuild();
		$old = self::builds()[0];
		WC()->cart->set_quantity( $old['key'], 2 );
		$before = self::builds();
		$this->wheelsStopSelling();

		$response = $this->store(
			array(
				'id'     => $this->kit,
				'cbuild' => array(
					'picks'   => $this->picks(),
					'replace' => $old['build']->id,
				),
			)
		);
		remove_all_filters( 'woocommerce_is_purchasable', 99 );
		self::assertSame( 'cbuild_not_added', $response->get_data()['code'] ?? null );
		self::assertEquals( $before, self::builds(), 'the old build, its parts and its quantity, as they were' );
	}

	public function test_an_edited_build_the_cart_refuses_leaves_the_one_it_came_from_in_the_cart(): void {
		$this->addBuild();
		$before = WC()->cart->get_cart();
		$old    = self::builds()[0]['build'];
		$sold   = wc_get_product( $this->parts['wheels'] );
		$sold->set_stock_status( 'outofstock' );
		$sold->save();
		$response = $this->store(
			array(
				'id'     => $this->kit,
				'cbuild' => array(
					'picks'   => $this->picks(),
					'replace' => $old->id,
				),
			)
		);
		self::assertSame( 400, $response->get_status() );
		self::assertSame( array_keys( $before ), array_keys( WC()->cart->get_cart() ), 'nothing taken out, nothing added' );
	}

	public function test_a_kit_with_no_build_is_refused_by_every_route(): void {
		$response = $this->store( array( 'id' => $this->kit ) );
		self::assertSame( 400, $response->get_status() );
		self::assertSame( 'cbuild_no_build', $response->get_data()['code'] );
		self::assertSame( 'Choose the parts for this build first, then add it to the cart.', $response->get_data()['message'] );

		$this->form( null );
		self::assertSame( array( 'Choose the parts for this build first, then add it to the cart.' ), self::errors() );
		wc_clear_notices();

		self::assertFalse( WC()->cart->add_to_cart( $this->kit ), 'another plugin, or an express button, adding the product itself' );
		self::assertFalse( WC()->cart->add_to_cart( $this->kit, 1, 0, array(), array( Options::CART_BUILD => ( new Build( wp_generate_uuid4(), $this->kit, $this->picks(), array_fill_keys( array_keys( $this->picks() ), 1 ), false ) )->toArray() ) ), 'nor with a build it made up' );
		self::assertSame( array(), WC()->cart->get_cart() );
		self::assertFalse( wc_get_product( $this->kit )->is_purchasable(), 'and the kit is still not for sale as a product' );
	}

	public function test_a_build_with_something_wrong_is_refused_and_says_what(): void {
		$sold = wc_get_product( $this->parts['wheels'] );
		$sold->set_stock_status( 'outofstock' );
		$sold->save();
		$picks = array_diff_key( $this->picks(), array( 'grip' => 0 ) );

		$data = $this->refusedBuild( $picks );
		$codes = array_column( $data['data']['problems'], 'slot', 'code' );
		self::assertSame( 'wheels', $codes['part_sold_out'] );
		self::assertSame( 'grip', $codes['slot_empty'] );
		self::assertSame( array(), WC()->cart->get_cart() );

		$this->form( array( 'picks' => $picks ) );
		self::assertEqualsCanonicalizing( array( 'Wheels: Wheels is sold out. Choose another part.', 'Grip: nothing is chosen yet. Choose a part.' ), self::errors() );
		self::assertSame( array(), WC()->cart->get_cart() );
		self::assertSame( array(), wc_get_notices( 'success' ) );
	}

	public function test_a_kit_that_is_not_published_is_not_found(): void {
		$draft = wc_get_product( $this->kit );
		$draft->set_status( 'draft' );
		$draft->save();
		$response = $this->store(
			array(
				'id'     => $this->kit,
				'cbuild' => array( 'picks' => $this->picks() ),
			)
		);
		self::assertSame( 404, $response->get_status() );
		self::assertSame( 'cbuild_kit_not_found', $response->get_data()['code'] );
		self::assertSame( 'This build is no longer sold. Nothing was added to the cart. Start another build from the shop.', $response->get_data()['message'] );
		self::assertSame( array(), WC()->cart->get_cart() );

		$this->form( array( 'picks' => $this->picks() ) );
		self::assertSame( array(), WC()->cart->get_cart() );
		self::assertSame( array(), wc_get_notices( 'success' ) );
	}

	/**
	 * Each way a pick is refused, by both routes: the code a script reads and the sentence a shopper does.
	 *
	 * @return iterable<string, array{string, string, list<string>}>
	 */
	public static function refused(): iterable {
		yield 'slot_unknown' => array( 'slot_unknown', 'nose', array( 'This kit has no slot called "nose". Start the build again.' ) );
		yield 'part_not_in_slot' => array( 'part_not_in_slot', 'deck', array( 'Deck: Wheels is no longer offered here. Choose another part.', 'Deck: nothing is chosen yet. Choose a part.' ) );
		yield 'part_short' => array( 'part_short', 'trucks', array( 'Trucks: the shop has fewer of Trucks than a build takes. Choose another part.' ) );
		yield 'part_blocked' => array( 'part_blocked', 'deck', array( 'Deck: Deck does not fit the rest of the build. Choose another part, or change the parts it does not fit.', 'Trucks: Wide trucks does not fit the rest of the build. Choose another part, or change the parts it does not fit.' ) );
	}

	/**
	 * @dataProvider refused
	 *
	 * @param string       $code      The refusal's code.
	 * @param string       $slot      The slot it names.
	 * @param list<string> $sentences What the shopper is told, in order.
	 */
	public function test_each_refusal_of_a_pick_carries_its_code_and_its_sentence_by_both_routes( string $code, string $slot, array $sentences ): void {
		$picks = $this->picks();
		switch ( $code ) {
			case 'slot_unknown':
				$picks['nose'] = $this->parts['deck'];
				break;
			case 'part_not_in_slot':
				$picks['deck'] = $this->parts['wheels'];
				break;
			case 'part_short':
				$trucks = wc_get_product( $this->parts['trucks'] );
				$trucks->set_manage_stock( true );
				$trucks->set_stock_quantity( 1 );
				$trucks->save();
				break;
			case 'part_blocked':
				$wide = new WC_Product_Simple();
				$wide->set_name( 'Wide trucks' );
				$wide->set_status( 'publish' );
				$wide->set_regular_price( '30' );
				$wide->update_meta_data( Options::META_SPECS, array( 'axle_width' => '10.0000', 'deck_min' => '9.7500', 'deck_max' => '10.2500', 'baseplate' => 'new_school', 'max_wheel' => '60.0000', 'axle_diameter' => '8.0000', 'set_size' => '1' ) );
				$wide->save();
				wp_set_object_terms( $wide->get_id(), wp_get_object_terms( $this->parts['trucks'], 'product_cat', array( 'fields' => 'ids' ) ), 'product_cat' );
				$this->service( SpecIndexer::class )->index( $wide->get_id() );
				$picks['trucks'] = $wide->get_id();
				break;
		}

		$data = $this->refusedBuild( $picks );
		// The Store API's messages are HTML, as WooCommerce's own are: the Cart block decodes them. The add says every
		// sentence, as a change of quantity does (COH-B4-1, D-2334).
		self::assertSame( esc_html( implode( ' ', $sentences ) ), $data['message'] );
		self::assertContains( array( $code, $slot ), array_map( static fn( array $problem ): array => array( $problem['code'], $problem['slot'] ), $data['data']['problems'] ) );
		self::assertSame( array(), WC()->cart->get_cart() );

		$this->form( array( 'picks' => $picks ) );
		foreach ( $sentences as $sentence ) {
			self::assertContains( esc_html( $sentence ), self::errors(), 'a notice is HTML too' );
		}
		self::assertSame( array(), WC()->cart->get_cart() );
		self::assertSame( array(), wc_get_notices( 'success' ) );
	}

	// TINT-5: a part ID that names no part a shopper may buy, sent as the deck, is refused by both routes as a part the
	// slot does not offer: one that names nothing, none at all, and a draft.
	public function test_a_pick_that_names_no_part_on_sale_is_refused_by_both_routes(): void {
		$draft = new WC_Product_Simple();
		$draft->set_name( 'Draft deck' );
		$draft->set_status( 'draft' );
		$draft->set_regular_price( '70' );
		$draft->save();
		foreach ( array( 'none' => 999999, 'zero' => 0, 'draft' => $draft->get_id() ) as $case => $id ) {
			$picks         = $this->picks();
			$picks['deck'] = $id;
			$data          = $this->refusedBuild( $picks );
			self::assertContains( array( 'part_not_in_slot', 'deck' ), array_map( static fn( array $problem ): array => array( $problem['code'], $problem['slot'] ), $data['data']['problems'] ), $case );
			self::assertSame( array(), WC()->cart->get_cart(), $case );
			$this->form( array( 'picks' => $picks ) );
			self::assertSame( array(), WC()->cart->get_cart(), $case . ', by the form' );
			self::assertSame( array(), wc_get_notices( 'success' ), $case );
			wc_clear_notices();
		}
	}

	public function test_a_build_the_shop_can_no_longer_price_is_refused_by_both_routes(): void {
		// A shop set to more decimals than a price can be kept in: the fee has no such minor unit.
		update_option( 'woocommerce_price_num_decimals', '9' );
		$build = array(
			'picks'    => $this->picks(),
			'assembly' => true,
		);

		$response = $this->store(
			array(
				'id'     => $this->kit,
				'cbuild' => $build,
			)
		);
		self::assertSame( 400, $response->get_status() );
		self::assertSame( 'cbuild_no_price', $response->get_data()['code'] );
		self::assertSame( 'This build cannot be priced at the moment. Nothing was added to the cart. Try again in a moment.', $response->get_data()['message'] );

		$this->form( $build );
		self::assertSame( array( 'This build cannot be priced at the moment. Nothing was added to the cart. Try again in a moment.' ), self::errors() );
		self::assertSame( array(), WC()->cart->get_cart() );
	}

	public function test_woocommerces_ajax_add_refuses_a_kit_as_the_form_does(): void {
		$_POST['product_id'] = (string) $this->kit;
		add_filter( 'wp_doing_ajax', '__return_true' );
		$thrower = static fn(): Closure => static function (): never {
			throw new RuntimeException( 'sent' );
		};
		add_filter( 'wp_die_ajax_handler', $thrower );
		ob_start();
		try {
			WC_AJAX::add_to_cart();
			self::fail( 'the answer was not sent' );
		} catch ( RuntimeException $sent ) {
			self::assertSame( 'sent', $sent->getMessage() );
		} finally {
			while ( ob_get_level() > 1 ) {
				$answer = (string) ob_get_clean();
				if ( '' !== $answer ) {
					$said = $answer;
				}
			}
			remove_filter( 'wp_doing_ajax', '__return_true' );
			remove_filter( 'wp_die_ajax_handler', $thrower );
			unset( $_POST['product_id'] );
		}
		self::assertTrue( json_decode( $said ?? '', true )['error'] ?? null, 'WooCommerce says the add failed' );
		self::assertSame( array(), WC()->cart->get_cart() );
		self::assertSame( array( 'Choose the parts for this build first, then add it to the cart.' ), self::errors() );
	}

	// Issue #26: a price changed where no hook fires. The builder shows what is kept; the cart charges what is.
	public function test_the_cart_charges_what_woocommerce_holds_whatever_the_builder_was_shown(): void {
		$deck  = $this->parts['deck'];
		$state = $this->service( BuildState::class )->of( $this->kit, $this->picks() );
		self::assertSame( 7000, $state?->quote->lines[0]->price );

		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the test's point: a write that fires nothing.
		$wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->postmeta} SET meta_value = '99' WHERE post_id = %d AND meta_key IN ( '_price', '_regular_price' )", $deck ) );
		wp_cache_flush();
		self::assertSame( 7000, $this->service( BuildState::class )->of( $this->kit, $this->picks() )?->quote->lines[0]->price, 'the builder still shows what is kept' );

		self::assertSame( 201, $this->store( array( 'id' => $this->kit, 'cbuild' => array( 'picks' => $this->picks() ) ) )->get_status() );
		$seen = 0;
		foreach ( WC()->cart->get_cart() as $item ) {
			if ( $deck === $item['product_id'] ) {
				self::assertSame( '99', $item['data']->get_price(), 'the cart charges what the shop holds' );
				++$seen;
			}
		}
		self::assertSame( 1, $seen, 'the deck\'s line was found (the 1.10.0 audit\'s ALL-P-2, D-3278)' );
	}

	// The 1.13.0 audit's TST-13: prices are the server's. A build sent with a price, a total and a price for each part,
	// by either route, is charged what the shop holds, line by line and in all, as the same build sent without them.
	public function test_a_price_or_total_sent_with_the_build_is_never_charged(): void {
		$this->addBuild();
		$honest = self::charged();
		WC()->cart->empty_cart();
		$forged = array(
			'price'  => '1',
			'total'  => '1',
			'prices' => array_map( static fn(): string => '0.01', $this->picks() ),
		);
		$this->addBuild( $forged, 0, 'the Store API with prices sent' );
		self::assertSame( $honest, self::charged(), 'the Store API\'s add' );
		WC()->cart->empty_cart();
		$this->form( array( 'picks' => array_map( 'strval', $this->picks() ) ) + $forged );
		self::assertSame( array(), self::errors() );
		self::assertSame( $honest, self::charged(), 'the plain form\'s add' );
		self::assertNotSame( '0', $honest['total'] );
	}

	/**
	 * What the cart charges: each product's price, and the cart's total once worked out.
	 *
	 * @return array{lines: array<int, string>, total: string}
	 */
	private static function charged(): array {
		$lines = array();
		foreach ( WC()->cart->get_cart() as $item ) {
			$lines[ (int) $item['product_id'] ] = (string) $item['data']->get_price();
		}
		ksort( $lines );
		WC()->cart->calculate_totals();
		return array(
			'lines' => $lines,
			'total' => (string) WC()->cart->get_total( 'edit' ),
		);
	}

	public function test_a_part_woocommerce_will_not_add_takes_the_whole_build_out_and_fails_the_add(): void {
		// Once the build has been judged and its kit added, the wheels stop being for sale.
		$this->wheelsStopSelling();
		$this->form( array( 'picks' => $this->picks() ) );
		self::assertSame( array(), WC()->cart->get_cart(), 'nothing of the build stays' );
		self::assertContains( 'One of the parts could not be added, so nothing of the build was. Check the parts and add the build again.', self::errors() );
		self::assertSame( array(), wc_get_notices( 'success' ) );
		remove_all_filters( 'woocommerce_is_purchasable', 99 );

		$response = $this->store( array( 'id' => $this->kit, 'cbuild' => array( 'picks' => $this->picks() ) ) );
		self::assertSame( 400, $response->get_status(), (string) wp_json_encode( $response->get_data() ) );
		self::assertSame( 'cbuild_not_added', $response->get_data()['code'] );
		self::assertSame( array(), WC()->cart->get_cart() );
	}

	// Issues #51 and #108: WooCommerce keeps the session at `shutdown`, after a REST route has written its answer out,
	// so a cart page asked for as soon as the add answered found no build. The add keeps it before it answers.
	public function test_a_builds_add_is_kept_in_the_session_before_it_is_answered(): void {
		$stored = $this->storedCart(
			fn() => $this->store( array( 'id' => $this->kit, 'cbuild' => array( 'picks' => $this->picks() ) ) )
		);
		self::assertIsArray( $stored, 'the cart is in the stored session before the request ends' );
		self::assertSame( array_keys( WC()->cart->get_cart() ), array_keys( $stored ), 'the kit and its six parts' );
		self::assertCount( 7, $stored );
	}

	public function test_an_add_of_anything_but_a_build_leaves_the_session_to_woocommerce(): void {
		$product = new WC_Product_Simple();
		$product->set_name( 'Sticker' );
		$product->set_status( 'publish' );
		$product->set_regular_price( '3' );
		$product->save();
		$stored = $this->storedCart(
			fn() => $this->store( array( 'id' => $product->get_id() ) )
		);
		self::assertCount( 1, WC()->cart->get_cart() );
		self::assertNull( $stored, 'kept as WooCommerce keeps any add: as the request ends' );
	}

	/**
	 * The cart the session's store holds once an add has answered, before the request ends: read from the database,
	 * not from what this request remembers. The shopper has a session, as the cookie the add sets gives them one.
	 *
	 * @param Closure(): \WP_REST_Response $add The add.
	 * @return array<mixed>|null
	 */
	private function storedCart( Closure $add ): ?array {
		$cookie             = 'wp_woocommerce_session_' . COOKIEHASH;
		$_COOKIE[ $cookie ] = 'a shopper with a session';
		try {
			$response = $add();
			self::assertSame( 201, $response->get_status(), (string) wp_json_encode( $response->get_data() ) );
			wp_cache_flush();
			$kept = WC()->session->get_session( WC()->session->get_customer_id(), array() );
		} finally {
			unset( $_COOKIE[ $cookie ] );
		}
		$cart = is_array( $kept ) ? maybe_unserialize( $kept['cart'] ?? '' ) : null;
		return is_array( $cart ) ? $cart : null;
	}

	public function test_a_build_comes_back_from_the_session_whole_priced_and_for_sale(): void {
		self::assertSame( 201, $this->store( array( 'id' => $this->kit, 'cbuild' => array( 'picks' => $this->picks(), 'assembly' => true ) ) )->get_status() );
		$before = self::builds();
		WC()->cart->set_session();
		WC()->cart->cart_contents = array();
		wc_clear_notices();
		WC()->cart->get_cart_from_session();

		self::assertSame( array(), self::errors(), 'WooCommerce does not remove the kit as one that cannot be bought' );
		$after = self::builds();
		self::assertEquals( $before, $after );
		self::assertSame( '15.00', $after[0]['price'] );
		foreach ( WC()->cart->get_cart() as $item ) {
			self::assertTrue( $item['data']->is_purchasable() );
		}

		// A kit's line whose build another version wrote is not one this version sells.
		$key = array_key_first( WC()->cart->get_cart() );
		WC()->cart->cart_contents[ $key ][ Options::CART_BUILD ]['schema_version'] = 2;
		WC()->cart->set_session();
		WC()->cart->cart_contents = array();
		WC()->cart->get_cart_from_session();
		self::assertSame( array(), self::builds() );
		// Which error, not only how many: WooCommerce's own, for a kit with no build to price it (ALL-L2-11).
		$errors = self::errors();
		self::assertCount( 1, $errors );
		self::assertStringContainsString( 'has been removed from your cart because it can no longer be purchased', $errors[0] );
	}

	/**
	 * Once a build has been judged and its kit added, the wheels stop being for sale: WooCommerce will not add them.
	 * The filter goes with `remove_all_filters( 'woocommerce_is_purchasable', 99 )`.
	 */
	private function wheelsStopSelling(): void {
		$wheels = $this->parts['wheels'];
		add_action(
			'woocommerce_add_to_cart',
			static function () use ( $wheels ): void {
				add_filter( 'woocommerce_is_purchasable', static fn( $purchasable, $product ) => $wheels === $product->get_id() ? false : $purchasable, 99, 2 );
			},
			5
		);
	}
}
