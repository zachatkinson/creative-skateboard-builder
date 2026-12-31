<?php
/**
 * A deck that takes the shopper's graphic, on its own page.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Front\ArtworkStart;
use CreativeBranding\SkateboardBuilder\Front\Builder;
use CreativeBranding\SkateboardBuilder\Front\BuildLinkReader;
use CreativeBranding\SkateboardBuilder\Front\StartButton;
use CreativeBranding\SkateboardBuilder\Service\SpecIndexer;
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

	/**
	 * The classes the start button was last drawn with, on a variable deck's page.
	 */
	private string $classes = '';

	/**
	 * The start button's own link, which a variable deck's page keeps where no variation is chosen (#430).
	 */
	private string $own = '';

	private int $trucks;

	public function set_up(): void {
		parent::set_up();
		[ $decks, $trucks ] = self::deckAndTruckCategories();
		$this->decks        = $decks;
		$this->trucks       = $trucks;
		[ $this->taking, $this->plain ] = $this->takingAndPlain( $decks );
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
		// includes/wc-template-hooks.php:188 (WooCommerce 11.2.1), which a variable deck's page takes off.
		add_action( 'woocommerce_single_variation', 'woocommerce_single_variation_add_to_cart_button', 20 );
		// The page's product, set as WooCommerce sets it, so no later test reads this one (TINT-2).
		unset( $GLOBALS['product'] );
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
		self::assertStringNotContainsString( 'single_add_to_cart_button', self::withoutModel( $html ), 'no Add to cart' );
		self::assertSame( 1, substr_count( self::withoutModel( $html ), 'Add artwork to this board' ), 'the button once, where the form was' );
		self::assertStringNotContainsString( 'name="quantity"', $html, 'no quantity' );
		self::assertStringContainsString( 'cbuild[deck]=' . $this->taking, rawurldecode( html_entity_decode( $html ) ), 'with the deck picked' );
		self::assertStringContainsString( 'cbuild[step]=deck', rawurldecode( html_entity_decode( $html ) ), 'on the deck step, where its artwork is added' );
		self::assertStringContainsString( 'cbuild[_alone]=1', rawurldecode( html_entity_decode( $html ) ), 'in deck-alone mode (#374)' );
	}

	// #419 (D-4122): standing in for Add to cart, the button was the theme's second button, and its script found no Add
	// to cart to match it to, so it took the plain button's words and hover. It is drawn as Add to cart is drawn, the
	// page's main action, and a deck that keeps Add to cart keeps the second button and its match script (D-377).
	public function test_standing_in_for_add_to_cart_the_button_is_drawn_as_add_to_cart_is(): void {
		$alone = $this->form( $this->taking );
		self::assertStringContainsString( '<a class="button alt wp-element-button cbuild-start__link--main cbuild-start__link"', $alone );
		self::assertStringNotContainsString( 'single_add_to_cart_button', self::withoutModel( $alone ) );
		// #424 (D-4234): a model of Add to cart before it, which nothing reaches, and the script that draws it as one.
		self::assertSame( 1, preg_match( '/<div class="cbuild-start__model" hidden><form class="cart" inert aria-hidden="true"><button type="button" class="single_add_to_cart_button button alt wp-element-button" tabindex="-1">Add artwork to this board<\/button><\/form><\/div><p class="cbuild-start">/', $alone ), 'hidden, inert, out of the accessibility tree, submitting nothing, just before the button' );
		self::assertSame( 1, substr_count( $alone, '<script' ), 'the script that draws it as its model' );
		self::assertStringContainsString( 'cbuild-start__model', (string) preg_replace( '/\A.*<script[^>]*>/s', '', $alone ), 'and not the match script' );
		remove_all_actions( 'woocommerce_simple_add_to_cart' );
		add_action( 'woocommerce_simple_add_to_cart', 'woocommerce_simple_add_to_cart', 30 );
		$beside = $this->form( $this->plain );
		self::assertStringContainsString( '<a class="button wp-element-button cbuild-start__link"', $beside, 'the second button beside Add to cart' );
		self::assertStringContainsString( '<script', $beside, 'matched to Add to cart' );
		self::assertStringNotContainsString( 'cbuild-start__model', $beside, 'beside Add to cart, no model' );
	}

	// The M23 audit's F6 (D-4015): in place of a simple deck's form, the after-form action fired without the one before,
	// so what a theme or plugin prints before WooCommerce's form went missing on a deck sold only with artwork.
	public function test_a_simple_deck_sold_only_with_artwork_fires_the_action_before_the_form_and_the_one_after(): void {
		$before = static function (): void {
			echo '<p class="before-the-form">Before the form</p>';
		};
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own.
		add_action( 'woocommerce_before_add_to_cart_form', $before );
		try {
			$html = $this->form( $this->taking );
		} finally {
			remove_action( 'woocommerce_before_add_to_cart_form', $before );
		}
		$said   = strpos( $html, 'Before the form' );
		$button = strpos( $html, 'Add artwork to this board' );
		self::assertIsInt( $said, 'the action before the form, as WooCommerce\'s template fires it' );
		self::assertIsInt( $button );
		self::assertLessThan( $button, $said, 'before the button, which the action after the form prints' );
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
		self::assertStringNotContainsString( 'single_add_to_cart_button', self::withoutModel( $html ) );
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

	// The 1.13.0 audit's F6-6: no test sold a variable deck only with artwork. On its page the variation's Add to cart
	// is left out, the form keeping its choices, and each variation's link opens the deck step in deck-alone mode
	// (`ArtworkStart::page()`, `StartButton::place()`). A bare add of a variation is refused by
	// `ArtRequiredCartTest::test_a_variable_deck_is_refused_bare_and_goes_alone_with_its_graphic_by_either_route`.
	public function test_a_variable_deck_that_takes_a_graphic_loses_its_add_to_cart_and_each_variation_opens_the_deck_step_alone(): void {
		[ $parent, $variations ] = $this->variableDeck( 'Variable blank', true );

		$starts = $this->starts( $parent );

		self::assertFalse( has_action( 'woocommerce_single_variation', 'woocommerce_single_variation_add_to_cart_button' ), 'no Add to cart for the variation chosen' );
		self::assertSame( 'button alt wp-element-button cbuild-start__link--main cbuild-start__link', $this->classes, 'the page\'s main action (#419, #424)' );
		self::assertSame( array_map( 'strval', $variations ), array_map( 'strval', array_keys( $starts ) ), 'each variation in stock' );
		foreach ( $starts as $variation => $start ) {
			$start = rawurldecode( $start );
			self::assertStringContainsString( 'cbuild[deck]=' . $variation, $start, 'with its variation picked' );
			self::assertStringContainsString( 'cbuild[step]=deck', $start, 'on the deck step, where its artwork is added' );
			self::assertStringContainsString( 'cbuild[_alone]=1', $start, 'in deck-alone mode (#374)' );
		}
	}

	// #430 (D-4235): with no width chosen in the form, the button opened the builder on the first variation, so a shopper
	// who did not notice carried on with that width. With none chosen it opens the deck step with no deck picked, where
	// the builder asks for the width, as WooCommerce's Add to cart waits for an option; a width chosen takes its link.
	public function test_a_variable_deck_sold_only_with_artwork_asks_for_the_width_where_none_is_chosen(): void {
		[ $parent, $variations ] = $this->variableDeck( 'Variable blank', true );

		$starts = $this->starts( $parent );

		$own = rawurldecode( $this->own );
		self::assertStringNotContainsString( 'cbuild[deck]', $own, 'no width picked for the shopper' );
		self::assertStringContainsString( 'cbuild[step]=deck', $own, 'on the deck step, which asks for the width' );
		self::assertStringContainsString( 'cbuild[_alone]=1', $own, 'in deck-alone mode (#374)' );
		self::assertStringStartsWith( (string) get_permalink( $this->kit ), $own, 'the kit that offers a graphic' );
		self::assertStringContainsString( 'cbuild[deck]=' . $variations[1], rawurldecode( $starts[ $variations[1] ] ), 'a width chosen keeps its own link' );
	}

	// The M25 walkthrough's W1 (D-4247): the link with no width chosen opened the whole complete builder, its rail of
	// seven, Next: Trucks, every width the kit sells and after one every deck of it, none picked. Deck-alone mode only
	// switched on with a deck picked. The link carries the product: the builder asks for its widths alone, and a width
	// chosen picks its deck at that width, with the editor, in the mode.
	public function test_with_no_width_chosen_the_builder_asks_the_decks_own_widths_and_picks_it_at_the_one_chosen(): void {
		[ $parent, $variations ] = $this->variableDeck( 'Variable blank', true );
		$this->starts( $parent );

		$asked = $this->opened( $this->own );
		self::assertSame( array( 'deck' ), array_column( $asked['progress'], 'key' ), 'the deck step alone, no rail of a complete' );
		self::assertSame( 'Add artwork to this board', $asked['bar']['next']['text'], 'no Next: Trucks' );
		self::assertTrue( $asked['step']['shelf']['width']['asking'], 'the width asked' );
		self::assertSame( array( '8in', '8.5in' ), array_column( $asked['step']['shelf']['width']['options'], 'value' ), 'its own widths: not the kit\'s 8.25, nor All widths' );
		self::assertFalse( $asked['step']['shelf']['width']['search']['shown'], 'no way to every deck' );
		self::assertContains(
			array(
				'name'  => 'cbuild[_board]',
				'value' => (string) $parent,
			),
			$asked['step']['tail'],
			'the step\'s form keeps the product'
		);

		$chosen = $this->opened( $this->own . '&' . rawurlencode( 'cbuild[_width]' ) . '=8.5in' );
		self::assertStringContainsString( rawurlencode( 'cbuild[deck]' ) . '=' . $variations[1], $chosen['url'], 'its deck at 8.5, not the kit\'s other 8.5' );
		self::assertTrue( $chosen['graphic']['shown'], 'with the editor' );
		self::assertTrue( $chosen['alone']['on'], 'in deck-alone mode' );
		self::assertSame( array( 'deck' ), array_column( $chosen['progress'], 'key' ) );
	}

	// #446 (D-4292): with no width chosen, Add artwork to this board opened a width question dressed as a complete's first
	// step: "Step 1 of 6: Choose your deck", its lead promising later steps, "Pick a deck to start" in the board's place,
	// and the page's title "Step 1 of 6: Deck". The step names the deck and asks its width alone.
	public function test_with_no_width_chosen_the_step_names_the_deck_and_asks_its_width_alone(): void {
		[ $parent ] = $this->variableDeck( 'Variable blank', true );
		$this->starts( $parent );

		$asked = $this->opened( $this->own );
		self::assertSame( 'Choose a width for Variable blank', $asked['heading'], 'the deck named' );
		self::assertSame( '', $asked['count'], 'no step count' );
		self::assertSame( 'Choose a width for Variable blank', $asked['title'], 'the page\'s title says the same' );
		self::assertFalse( $asked['step']['hasLead'], 'no lead of later steps' );
		self::assertSame( 'Variable blank', $asked['picture']['empty'], 'the board\'s place names the deck' );
		self::assertSame( 'Your deck', $asked['picture']['heading'] );
		self::assertFalse( $asked['guide']['shown'], 'no guided start' );
		self::assertFalse( $asked['presets']['shown'], 'no ready builds' );

		// The page as the server draws it: none of a complete's ways in. A page of its own: the container's draws one
		// builder a request, which another test's render would then find drawn.
		$page = new \CreativeBranding\SkateboardBuilder\Front\BuilderPage( $this->service( Builder::class ), $this->service( \CreativeBranding\SkateboardBuilder\Port\Kits::class ), $this->service( \CreativeBranding\SkateboardBuilder\Port\Logger::class ) );
		$html = $page->render( $this->kit, $this->link( $this->own ), (string) get_permalink( $this->kit ) );
		self::assertStringNotContainsString( 'Find a build for you', $html );
		self::assertStringNotContainsString( 'Start from a ready build', $html );
		self::assertStringNotContainsString( 'Step 1 of', $html );
		self::assertStringContainsString( 'Choose a width for Variable blank', $html );

		// Its width chosen, the step is the mode's artwork, as before.
		$chosen = $this->opened( $this->own . '&' . rawurlencode( 'cbuild[_width]' ) . '=8.5in' );
		self::assertNotSame( 'Choose a width for Variable blank', $chosen['heading'] );
	}

	// The 1.15.0 audit's X-3 (D-4256): a product with no deck on the kit's shelf, here one deleted after its link was
	// made, left the question with no width and no search, and a width chosen was cleared.
	public function test_a_product_gone_from_the_kits_shelf_opens_the_kits_own_width_question(): void {
		[ $parent ] = $this->variableDeck( 'Variable blank', true );
		$this->starts( $parent );
		wc_get_product( $parent )->delete( true );

		$asked = $this->opened( $this->own );
		self::assertContains( 'all', array_column( $asked['step']['shelf']['width']['options'], 'value' ), 'the kit\'s question' );
		self::assertNotContains( 'cbuild[_board]', array_column( $asked['step']['tail'], 'name' ), 'the product left behind' );

		$chosen = $this->opened( $this->own . '&' . rawurlencode( 'cbuild[_width]' ) . '=8.5in' );
		self::assertFalse( $chosen['step']['shelf']['width']['asking'], 'the width kept, its decks listed' );
		self::assertStringContainsString( rawurlencode( 'cbuild[_width]' ) . '=8.5in', $chosen['url'] );
	}

	public function test_a_plain_variable_blank_keeps_its_add_to_cart_and_its_links_open_no_deck_alone_mode(): void {
		[ $parent ] = $this->variableDeck( 'Variable plain', false );

		$starts = $this->starts( $parent );

		self::assertSame( 20, has_action( 'woocommerce_single_variation', 'woocommerce_single_variation_add_to_cart_button' ) );
		self::assertSame( 'button wp-element-button cbuild-start__link', $this->classes, 'the second button beside Add to cart (D-377)' );
		self::assertNotSame( array(), $starts );
		foreach ( $starts as $start ) {
			self::assertStringNotContainsString( '_alone', rawurldecode( $start ) );
		}
	}

	/**
	 * A page's markup without the hidden, inert model of Add to cart the main start button is drawn from, and without its
	 * scripts, whose words name the model's class (#424).
	 *
	 * @param string $html The markup.
	 */
	private static function withoutModel( string $html ): string {
		return (string) preg_replace( '/<div class="cbuild-start__model" hidden>.*?<\/div>|<script\b.*?<\/script>/s', '', $html );
	}

	/**
	 * A variable deck in the kit's decks, with two sizes in stock.
	 *
	 * @param string $name    Its name.
	 * @param bool   $graphic Whether it takes the shopper's graphic.
	 * @return array{int, list<int>} The product's ID and its variations'.
	 */
	private function variableDeck( string $name, bool $graphic ): array {
		$width = new \WC_Product_Attribute();
		$width->set_name( 'Width' );
		$width->set_options( array( '8.0', '8.5' ) );
		$width->set_visible( true );
		$width->set_variation( true );
		$product = new \WC_Product_Variable();
		$product->set_name( $name );
		$product->set_status( 'publish' );
		$product->set_attributes( array( $width ) );
		$product->set_category_ids( array( $this->decks ) );
		if ( $graphic ) {
			$product->update_meta_data( GraphicKeys::DECK, 'yes' );
		}
		$parent     = $product->save();
		$variations = array();
		foreach ( array( '8.0' => '8.0000', '8.5' => '8.5000' ) as $option => $spec ) {
			$variation = new \WC_Product_Variation();
			$variation->set_parent_id( $parent );
			$variation->set_status( 'publish' );
			$variation->set_regular_price( '60' );
			$variation->set_attributes( array( 'width' => $option ) );
			$variation->update_meta_data( Options::META_SPECS, array( 'deck_width' => $spec ) );
			$variations[] = $variation->save();
		}
		\WC_Product_Variable::sync( $parent );
		foreach ( array( $parent, ...$variations ) as $id ) {
			$this->service( SpecIndexer::class )->index( $id );
		}
		return array( $parent, $variations );
	}

	/**
	 * The builder's view at an address the page links to.
	 *
	 * @param string $url The address.
	 * @return array<string, mixed>
	 */
	private function opened( string $url ): array {
		$shown = $this->service( Builder::class )->show( $this->kit, $this->link( $url ), (string) get_permalink( $this->kit ) );
		self::assertNotNull( $shown );
		return $shown['view'];
	}

	/**
	 * The build link of an address the page links to.
	 *
	 * @param string $url The address.
	 */
	private function link( string $url ): \CreativeBranding\SkateboardBuilder\Front\BuildLink {
		parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $query );
		return BuildLinkReader::read( $query['cbuild'] ?? null );
	}

	/**
	 * Each variation's link on a variable deck's page, by its ID, the request gone to the page and the button placed.
	 *
	 * @param int $product The variable product.
	 * @return array<int|string, string>
	 */
	private function starts( int $product ): array {
		$this->go_to( (string) get_permalink( $product ) );
		// `ArtworkStart::page()` runs on `wp`, as the request went to the page; asked again, it changes nothing.
		$this->service( ArtworkStart::class )->page();
		remove_all_actions( 'woocommerce_after_add_to_cart_form' );
		$this->service( StartButton::class )->place();
		ob_start();
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own.
		do_action( 'woocommerce_after_add_to_cart_form' );
		$html = (string) ob_get_clean();
		self::assertSame( 1, preg_match( '/data-cbuild-starts="([^"]*)"/', $html, $found ), $html );
		self::assertSame( 1, preg_match( '/<a class="([^"]*)" href="([^"]*)"/', $html, $drawn ) );
		$this->classes = $drawn[1];
		$this->own     = html_entity_decode( $drawn[2] );
		$starts = json_decode( html_entity_decode( $found[1] ), true );
		self::assertIsArray( $starts );
		return array_map( 'strval', $starts );
	}
}
