<?php
/**
 * Who the board is for, on the build's cart and order lines.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\Builder;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\CartTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\ChequeCheckout;
use WC_Order;
use WC_Order_Item_Product;

/**
 * #380 (D-3891): "Who's this board for?" is passed on as the build's line meta, so a checkout plugin can read a gift.
 * The answer goes with the review's add, on the plain form and the Store API's, onto the kit's cart line and from there
 * onto its order line as `_cbuild_line_for`: `skate`, `first` or `gift`. Skip, Ask, no answer and anything else put
 * nothing there. The order screen words it for staff; the shopper's pages and emails leave it out, as the build's other
 * lines for people. The suite's HPOS variants run these with orders in posts, in their own tables, and in both.
 */
final class BoardForLineTest extends CartTestCase {

	use ChequeCheckout;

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
	 * Each answer kept.
	 *
	 * @return array<string, array{string}>
	 */
	public static function answers(): array {
		return array(
			'already skate' => array( 'skate' ),
			'first board'   => array( 'first' ),
			'gift'          => array( 'gift' ),
		);
	}

	/**
	 * Each answer, or none, that puts nothing on the line.
	 *
	 * @return array<string, array{mixed}>
	 */
	public static function none(): array {
		return array(
			'skip'    => array( 'skip' ),
			'ask'     => array( 'ask' ),
			'unknown' => array( 'someone' ),
			'a list'  => array( array( 'gift' ) ),
		);
	}

	/**
	 * @dataProvider answers
	 *
	 * @param string $answer The answer.
	 */
	public function test_the_store_apis_add_keeps_the_answer_on_the_kits_order_line( string $answer ): void {
		$this->addBuild( array( 'for' => $answer ) );
		self::assertKitsCartLineAlone( $answer );
		$kit = self::kitLine( $this->classic() );
		self::assertSame( $answer, $kit->get_meta( self::KEY ) );
		foreach ( $kit->get_order()->get_items() as $item ) {
			if ( $item->get_id() !== $kit->get_id() ) {
				self::assertSame( '', $item->get_meta( self::KEY ), 'on the kit\'s line alone' );
			}
		}
	}

	/**
	 * @dataProvider answers
	 *
	 * @param string $answer The answer.
	 */
	public function test_the_plain_forms_add_keeps_the_answer_on_the_kits_order_line( string $answer ): void {
		$this->form(
			array(
				'picks' => array_map( 'strval', $this->picks() ),
				'for'   => $answer,
			)
		);
		self::assertSame( array(), self::errors() );
		self::assertKitsCartLineAlone( $answer );
		self::assertSame( $answer, self::kitLine( $this->classic() )->get_meta( self::KEY ) );
	}

	/**
	 * The 1.13.0 audit's TST-6: the answer goes on the kit's cart line alone, the one with the build, never on a part's
	 * (`BoardForCart::posted()`'s "a line without a build never gets it"). The order leaves a part's out by its own
	 * check (`BoardForOrder::item()`), so only the cart shows it.
	 *
	 * @param string $answer The answer sent.
	 */
	private static function assertKitsCartLineAlone( string $answer ): void {
		$carrying = array_filter( WC()->cart->get_cart(), static fn( array $line ): bool => isset( $line['cbuild_for'] ) );
		self::assertCount( 1, $carrying, 'one cart line carries the answer' );
		$line = reset( $carrying );
		self::assertIsArray( $line );
		self::assertArrayHasKey( Options::CART_BUILD, $line, 'the kit\'s, with the build' );
		self::assertSame( $answer, $line['cbuild_for'] );
	}

	/**
	 * @dataProvider none
	 *
	 * @param mixed $answer What is sent.
	 */
	public function test_skip_or_no_answer_puts_nothing_on_the_line( mixed $answer ): void {
		$this->addBuild( array( 'for' => $answer ) );
		$this->form(
			array(
				'picks' => array_map( 'strval', $this->picks() ),
				'for'   => $answer,
			)
		);
		foreach ( WC()->cart->get_cart() as $line ) {
			self::assertArrayNotHasKey( 'cbuild_for', $line );
		}
		$order = $this->classic();
		foreach ( $order->get_items() as $item ) {
			self::assertFalse( $item->meta_exists( self::KEY ) );
		}
	}

	public function test_none_given_puts_nothing_on_the_line(): void {
		$this->addBuild();
		self::assertFalse( self::kitLine( $this->classic() )->meta_exists( self::KEY ) );
	}

	public function test_staff_read_it_on_the_order_screen_and_the_shopper_does_not(): void {
		$this->addBuild( array( 'for' => 'gift' ) );
		$kit = self::kitLine( $this->classic() );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own, as its order screen applies it.
		$hidden = apply_filters( 'woocommerce_hidden_order_itemmeta', array() );
		$shown  = array();
		foreach ( $kit->get_all_formatted_meta_data( '' ) as $meta ) {
			if ( ! in_array( $meta->key, $hidden, true ) ) {
				$shown[ wp_strip_all_tags( $meta->display_key ) ] = trim( wp_strip_all_tags( $meta->display_value ) );
			}
		}
		self::assertSame( 'A gift', $shown['Who it\'s for'] ?? null, 'the order screen words it' );
		self::assertSame( array(), array_filter( $kit->get_formatted_meta_data(), static fn( object $meta ): bool => self::KEY === $meta->key ), 'the shopper\'s pages and emails leave it out' );
		$said = wc_display_item_meta(
			$kit,
			array( 'echo' => false )
		);
		self::assertStringNotContainsString( 'gift', strtolower( (string) $said ) );
	}

	public function test_the_order_screen_words_it_in_the_language_it_is_read_in(): void {
		$french = array(
			'Who it\'s for'                  => 'Pour qui',
			'A gift'                         => 'Un cadeau',
			'The shopper, who already skates' => 'Le client, qui fait déjà du skate',
			'The shopper\'s first board'      => 'La première planche du client',
		);
		$words  = static fn( string $translation, string $text ): string => $french[ $text ] ?? $translation;
		$this->addBuild( array( 'for' => 'first' ) );
		$kit = self::kitLine( $this->classic() );
		add_filter( 'gettext_creative-skateboard-builder', $words, 10, 2 );
		$said = array();
		foreach ( $kit->get_meta_data() as $meta ) {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own, as get_formatted_meta_data() applies it.
			$key = (string) apply_filters( 'woocommerce_order_item_display_meta_key', $meta->key, $meta, $kit );
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own, as get_formatted_meta_data() applies it.
			$said[ $key ] = apply_filters( 'woocommerce_order_item_display_meta_value', $meta->value, $meta, $kit );
		}
		remove_filter( 'gettext_creative-skateboard-builder', $words, 10 );
		self::assertSame( 'La première planche du client', $said['Pour qui'] ?? null );
		self::assertSame( 'first', $kit->get_meta( self::KEY ), 'stored as its code' );
	}

	public function test_the_reviews_add_sends_the_links_answer_and_save_build_does_not(): void {
		foreach ( array( 'gift' => array( 'cbuild[for]' => 'gift' ), 'skip' => array(), '' => array() ) as $answer => $sent ) {
			$review = $this->review( $answer );
			$fields = array_column( $review['fields'], 'value', 'name' );
			self::assertSame( $sent, array_intersect_key( $fields, array( 'cbuild[for]' => true ) ), 'the add, for ' . $answer );
			self::assertNotContains( 'cbuild[for]', array_column( $review['saveFields'], 'name' ), 'a saved build keeps no answer' );
		}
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

	/**
	 * The order's kit's line.
	 *
	 * @param WC_Order $order The order.
	 */
	private static function kitLine( WC_Order $order ): WC_Order_Item_Product {
		foreach ( $order->get_items() as $item ) {
			if ( $item instanceof WC_Order_Item_Product && Options::ROLE_KIT === $item->get_meta( Options::ORDER_ROLE ) ) {
				return $item;
			}
		}
		self::fail( 'No kit line on the order.' );
	}
}
