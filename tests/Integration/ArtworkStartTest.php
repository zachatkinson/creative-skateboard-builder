<?php
/**
 * A deck that takes the shopper's graphic, on its own page.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Front\ArtworkStart;
use CreativeBranding\SkateboardBuilder\Front\StartButton;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\KitFactory;

/**
 * #373, Zach's call of 20 Dec (D-3808): on a deck that takes the shopper's graphic, in a kit that offers one, the
 * product page's Add to cart and quantity are replaced by Add artwork to this board, which opens the builder with the
 * deck picked. Other decks keep Build a complete with this deck beside Add to cart.
 */
final class ArtworkStartTest extends IntegrationTestCase {

	use \CreativeBranding\SkateboardBuilder\Tests\Support\StocksDecksAndTrucks;

	private int $taking;

	private int $plain;

	private int $kit;

	private int $decks;

	private int $trucks;

	public function set_up(): void {
		parent::set_up();
		[ $decks, $trucks ] = self::deckAndTruckCategories();
		$this->decks        = $decks;
		$this->trucks       = $trucks;
		$this->taking       = $this->part( 'Blank deck 8.25', '50', array( 'deck_width' => '8.2500' ), $decks );
		$this->plain        = $this->part( 'Deck 8.5', '50', array( 'deck_width' => '8.5000' ), $decks );
		$deck               = wc_get_product( $this->taking );
		self::assertNotFalse( $deck );
		$deck->update_meta_data( GraphicKeys::DECK, 'yes' );
		$deck->save();
		$this->kit = KitFactory::kit(
			'Complete',
			array(
				Options::META_KIT_SLOTS    => self::deckAndTruckSlots( $decks, $trucks ),
				Options::META_KIT_SETTINGS => array(
					'schema_version' => 1,
					'own_graphic'    => true,
				),
			)
		)->get_id();
		$this->service( ArtworkStart::class )->register();
	}

	public function tear_down(): void {
		remove_action( 'wp', array( $this->service( ArtworkStart::class ), 'page' ), 9 );
		remove_all_filters( 'cbuild_start_button' );
		remove_all_actions( 'woocommerce_after_add_to_cart_form' );
		remove_all_actions( 'woocommerce_simple_add_to_cart' );
		add_action( 'woocommerce_simple_add_to_cart', 'woocommerce_simple_add_to_cart', 30 );
		parent::tear_down();
	}

	/**
	 * What a simple product's Add to cart prints on its page, the button placed.
	 *
	 * @param int $product The product.
	 */
	private function form( int $product ): string {
		$this->go_to( (string) get_permalink( $product ) );
		// The plugin's own `wp` hook may have placed it already, as the request went to the page.
		remove_all_actions( 'woocommerce_after_add_to_cart_form' );
		$this->service( StartButton::class )->place();
		$GLOBALS['product'] = wc_get_product( $product );
		ob_start();
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own.
		do_action( 'woocommerce_simple_add_to_cart' );
		return (string) ob_get_clean();
	}

	public function test_a_deck_that_takes_a_graphic_is_sold_from_its_page_only_with_artwork(): void {
		$html = $this->form( $this->taking );
		self::assertStringContainsString( '>Add artwork to this board</a>', $html );
		self::assertStringNotContainsString( 'class="single_add_to_cart_button', $html, 'no Add to cart' );
		self::assertSame( 1, substr_count( $html, 'Add artwork to this board' ), 'the button once, where the form was' );
		self::assertStringNotContainsString( 'name="quantity"', $html, 'no quantity' );
		self::assertStringContainsString( 'cbuild[deck]=' . $this->taking, rawurldecode( html_entity_decode( $html ) ), 'with the deck picked' );
		self::assertStringContainsString( 'cbuild[step]=deck', rawurldecode( html_entity_decode( $html ) ), 'on the deck step, where its artwork is added' );
		self::assertStringContainsString( 'cbuild[_alone]=1', rawurldecode( html_entity_decode( $html ) ), 'in deck-alone mode (#374)' );
	}

	public function test_a_shops_filter_names_the_step_the_button_opens_on_a_slot_of_the_kits_alone(): void {
		$asked = 'trucks';
		add_filter(
			'cbuild_start_button',
			static function ( mixed $button ) use ( &$asked ): mixed {
				return is_array( $button ) ? array( 'step' => $asked ) + $button : $button;
			}
		);
		self::assertStringContainsString( 'cbuild[step]=trucks', rawurldecode( html_entity_decode( $this->form( $this->plain ) ) ) );
		$asked = 'no-such-slot';
		self::assertStringNotContainsString( 'cbuild[step]', rawurldecode( html_entity_decode( $this->text( $this->plain ) . $this->form( $this->plain ) ) ), 'no slot of the kit\'s: the step after the part\'s' );
	}

	public function test_where_the_first_kit_offers_no_graphic_the_button_opens_the_first_that_does(): void {
		$first = KitFactory::kit( 'Cruiser complete', array( Options::META_KIT_SLOTS => self::deckAndTruckSlots( $this->decks, $this->trucks ) ) )->get_id();
		wp_update_post(
			array(
				'ID'         => $first,
				'menu_order' => 1,
			)
		);
		wp_update_post(
			array(
				'ID'         => $this->kit,
				'menu_order' => 2,
			)
		);
		$html = $this->form( $this->taking );
		self::assertStringContainsString( '>Add artwork to this board</a>', $html );
		$href = html_entity_decode( (string) preg_replace( '/\A.*?href="([^"]*)".*\z/s', '$1', $html ) );
		self::assertStringStartsWith( (string) get_permalink( $this->kit ), $href, 'the kit that offers a graphic' );
		self::assertStringNotContainsString( 'class="single_add_to_cart_button', $html );
		self::assertSame( 'Build a complete with this deck', $this->text( $this->plain ), 'a plain blank keeps the first kit' );
	}

	/**
	 * The button's words on a product's page.
	 *
	 * @param int $product The product.
	 */
	private function text( int $product ): string {
		remove_all_actions( 'woocommerce_simple_add_to_cart' );
		add_action( 'woocommerce_simple_add_to_cart', 'woocommerce_simple_add_to_cart', 30 );
		return (string) preg_replace( '/\A.*?cbuild-start__link[^>]*>([^<]*)<.*\z/s', '$1', $this->form( $product ) );
	}

	public function test_a_plain_blank_and_a_kit_that_offers_none_keep_add_to_cart_and_build_a_complete(): void {
		$html = $this->form( $this->plain );
		self::assertStringContainsString( '>Build a complete with this deck</a>', $html );
		self::assertStringContainsString( 'class="single_add_to_cart_button', $html );
		self::assertStringNotContainsString( '_alone', rawurldecode( html_entity_decode( $html ) ), 'no deck-alone mode (#374)' );
		remove_all_actions( 'woocommerce_after_add_to_cart_form' );
		remove_all_actions( 'woocommerce_simple_add_to_cart' );
		add_action( 'woocommerce_simple_add_to_cart', 'woocommerce_simple_add_to_cart', 30 );
		update_post_meta( $this->kit, Options::META_KIT_SETTINGS, (string) wp_json_encode( array( 'schema_version' => 1 ) ) );
		$off = $this->form( $this->taking );
		self::assertStringContainsString( '>Build a complete with this deck</a>', $off );
		self::assertStringContainsString( 'class="single_add_to_cart_button', $off );
	}
}
