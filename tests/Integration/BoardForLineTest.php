<?php
/**
 * Who the board is for, kept on no line from 1.14.0.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\ForQuestion;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\WidthAsked;
use CreativeBranding\SkateboardBuilder\Front\Builder;
use CreativeBranding\SkateboardBuilder\Order\BoardForOrder;
use CreativeBranding\SkateboardBuilder\Support\BoardForKeys;
use CreativeBranding\SkateboardBuilder\Tests\Support\CartTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\ChequeCheckout;
use CreativeBranding\SkateboardBuilder\Tests\Support\KitOrderLine;

/**
 * #420 (D-4124): "Who's this board for?" is gone. In 1.13.0 the answer went with the review's add onto the kit's cart
 * line, `cbuild_for`, and its order line, `_cbuild_line_for` (#380, D-3891). From 1.14.0 an add that still sends one,
 * on the plain form or the Store API's, puts it on no line, a link that says it is read as one that says nothing, and an
 * order placed on 1.13.0 keeps its answer hidden from staff and worded by nothing. The suite's HPOS variants run these
 * with orders in posts, in their own tables, and in both.
 */
final class BoardForLineTest extends CartTestCase {

	use ChequeCheckout;
	use KitOrderLine;

	private const string KEY = '_cbuild_line_for';

	public function set_up(): void {
		parent::set_up();
		$this->takeCheques();
	}

	public function tear_down(): void {
		$this->stopCheques();
		parent::tear_down();
	}

	/**
	 * Each answer 1.13.0 kept, and those it did not.
	 *
	 * @return array<string, array{mixed}>
	 */
	public static function answers(): array {
		return array(
			'already skate' => array( 'skate' ),
			'first board'   => array( 'first' ),
			'gift'          => array( 'gift' ),
			'skip'          => array( 'skip' ),
			'a list'        => array( array( 'gift' ) ),
		);
	}

	/**
	 * @dataProvider answers
	 *
	 * @param mixed $answer What a 1.13.0 review sent.
	 */
	public function test_the_store_apis_add_puts_no_answer_on_any_line( mixed $answer ): void {
		$this->addBuild( array( 'for' => $answer ) );
		self::assertNoLineCarriesIt();
		$order = $this->classic();
		foreach ( $order->get_items() as $item ) {
			self::assertFalse( $item->meta_exists( self::KEY ), 'no order meta written' );
		}
	}

	/**
	 * @dataProvider answers
	 *
	 * @param mixed $answer What a 1.13.0 review sent.
	 */
	public function test_the_plain_forms_add_puts_no_answer_on_any_line( mixed $answer ): void {
		$this->form(
			array(
				'picks' => array_map( 'strval', $this->picks() ),
				'for'   => $answer,
			)
		);
		self::assertSame( array(), self::errors() );
		self::assertNoLineCarriesIt();
		self::assertFalse( self::orderKitLine( $this->classic() )->meta_exists( self::KEY ), 'no order meta written' );
	}

	/**
	 * No cart line carries the answer, the kit's or a part's.
	 */
	private static function assertNoLineCarriesIt(): void {
		self::assertNotSame( array(), WC()->cart->get_cart(), 'the build went in' );
		foreach ( WC()->cart->get_cart() as $line ) {
			self::assertArrayNotHasKey( BoardForKeys::CART, $line );
		}
	}

	// An order placed on 1.13.0 keeps its answer as the shop's record: the order screen hides it, as it hides the
	// plugin's other keys, and nothing words it; the shopper's pages and emails leave it out, as before.
	public function test_an_order_placed_on_1_13_0_keeps_its_answer_hidden_and_unworded(): void {
		$this->addBuild();
		$kit = self::orderKitLine( $this->classic() );
		$kit->update_meta_data( self::KEY, 'gift' );
		$kit->save();
		$kit = self::orderKitLine( wc_get_order( $kit->get_order_id() ) );
		self::assertSame( 'gift', $kit->get_meta( self::KEY ), 'kept' );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own, as its order screen applies it.
		$hidden = apply_filters( 'woocommerce_hidden_order_itemmeta', array() );
		self::assertContains( self::KEY, $hidden, 'the order screen hides it' );
		foreach ( $kit->get_all_formatted_meta_data( '' ) as $meta ) {
			if ( self::KEY === $meta->key ) {
				self::assertSame( self::KEY, wp_strip_all_tags( $meta->display_key ), 'no words of the plugin\'s for it' );
				self::assertSame( 'gift', trim( wp_strip_all_tags( $meta->display_value ) ) );
			}
		}
		self::assertStringNotContainsString( 'gift', strtolower( (string) wc_display_item_meta( $kit, array( 'echo' => false ) ) ), 'the shopper\'s pages and emails leave it out' );
	}

	public function test_the_reviews_add_carries_no_answer_whatever_the_link_says(): void {
		foreach ( array( 'gift', 'first', 'skip', '' ) as $answer ) {
			$review = $this->review( $answer );
			self::assertNotContains( 'cbuild[for]', array_column( $review['fields'], 'name' ), 'the add, for ' . $answer );
			self::assertNotContains( 'cbuild[for]', array_column( $review['saveFields'], 'name' ), 'Save build, for ' . $answer );
		}
	}

	// A 1.13.0 link's `cbuild[_for]` is read as nothing: no question, no line in the bar, and no link carries it on.
	public function test_the_link_key_is_ignored(): void {
		$shown = $this->service( Builder::class )->show( $this->kit, BuildLink::read( array( '_for' => 'gift' ) ), (string) get_permalink( $this->kit ) );
		self::assertNotNull( $shown );
		$view = $shown['view'];
		self::assertArrayNotHasKey( 'for', $view['step'] );
		self::assertArrayNotHasKey( 'for', $view['bar'] );
		self::assertStringNotContainsString( '_for', (string) wp_json_encode( $view ) );
	}

	// What 1.13.0's code reaches in the request that replaces the files (D-208): its `BoardForHooks` hooks
	// `BoardForOrder`'s three on WooCommerce's order hooks, and its step view asks `ForQuestion` and `WidthAsked`. Each
	// answers as for a link that says nothing, so a checkout in that request writes no answer and words none.
	public function test_what_the_previous_release_reaches_in_the_update_request_writes_and_words_nothing(): void {
		$this->addBuild();
		$kit   = self::orderKitLine( $this->classic() );
		$lines = WC()->cart->get_cart();
		$line  = reset( $lines );
		self::assertIsArray( $line );
		BoardForOrder::item( $kit, 'key', array( BoardForKeys::CART => 'gift' ) + $line );
		self::assertFalse( $kit->meta_exists( self::KEY ), 'no order meta written' );
		$meta = (object) array( 'key' => self::KEY );
		self::assertSame( self::KEY, BoardForOrder::key( self::KEY, $meta ), 'the key as it was' );
		self::assertSame( 'gift', BoardForOrder::value( 'gift', $meta ), 'the value as it was' );
		$link = BuildLink::read( array( '_for' => 'gift' ) );
		self::assertFalse( ForQuestion::asks( 'deck', $link, false ) );
		self::assertFalse( ForQuestion::said( $link, static fn(): string => '' )['shown'] );
		self::assertSame( array( 'legend' => 'x' ), WidthAsked::onto( array( 'legend' => 'x' ), 'gift' ) );
	}

	/**
	 * The review's form, for a link with this answer.
	 *
	 * @param string $answer Who the board is for, or empty.
	 * @return array{fields: list<array{name: string, value: string}>, saveFields: list<array{name: string, value: string}>}
	 */
	private function review( string $answer ): array {
		$shown = $this->service( Builder::class )->show( $this->kit, new BuildLink( $this->picks(), null, 'review', boardFor: $answer ), (string) get_permalink( $this->kit ) );
		self::assertNotNull( $shown );
		return $shown['view']['review'];
	}
}
