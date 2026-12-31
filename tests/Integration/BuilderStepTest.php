<?php
/**
 * The builder's step, rendered on the server: its form, its cards and its controls.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Adapter\KitDocuments as StoredDocuments;
use CreativeBranding\SkateboardBuilder\Adapter\KitProduct;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\ThemeClasses;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use WP_Interactivity_API;

/**
 * Spec, The builder: every step is a GET form whose picks travel in the address (Without JavaScript), with a card for
 * each part that says its price, stock and fit, the parts that do not fit under a disclosure, the guided start,
 * widths, sort and count, and the assembly switch.
 */
final class BuilderStepTest extends IntegrationTestCase {

	use \CreativeBranding\SkateboardBuilder\Tests\Support\RendersTheBuilder;

	public function test_the_kits_page_renders_the_first_step_as_a_form_with_a_radio_for_each_deck(): void {
		$html = $this->kitPage();
		$dom  = self::dom( $html );

		self::assertStringContainsString( 'data-wp-interactive="creative-skateboard-builder"', $html );
		self::assertSame( 'Step 1 of 7: Choose your deck', self::text( $dom, '//h2[contains(@class,"cbuild__heading")]' ) );
		$form = $dom->query( '//form[contains(@class,"cbuild-step")]' )->item( 0 );
		self::assertNotNull( $form );
		self::assertSame( 'get', $form->getAttribute( 'method' ) );
		// A GET form drops its action's query, so the page's own query travels as fields.
		self::assertSame( home_url( '/' ), $form->getAttribute( 'action' ) );
		$carried = $dom->query( '//form[contains(@class,"cbuild-step")]//input[@type="hidden" and @name="product"]' )->item( 0 );
		self::assertNotNull( $carried );
		self::assertSame( 'complete', $carried->getAttribute( 'value' ) );
		self::assertFalse( $form->hasAttribute( 'hidden' ) );

		$radios = $dom->query( '//input[@type="radio" and @name="cbuild[deck]"]' );
		self::assertSame( array( '0' ), array_map( static fn( $radio ) => $radio->getAttribute( 'value' ), iterator_to_array( $radios ) ), 'The width first (D-241): no deck until one is pressed, and None, which the deck step hides.' );

		// The 1.10.0 audit's ALL-P-1 (D-3278): the markup checked is this render's, which lists the deck, not the first.
		$html   = $this->kitPage( array( '_width' => '8in' ) );
		$dom    = self::dom( $html );
		$radios = $dom->query( '//input[@type="radio" and @name="cbuild[deck]"]' );
		self::assertSame( array( (string) $this->parts['deck 8.0'], '0' ), array_map( static fn( $radio ) => $radio->getAttribute( 'value' ), iterator_to_array( $radios ) ), 'The width’s deck, then None.' );
		self::assertSame( 'Choose Deck 8.0 & co', $radios->item( 0 )->getAttribute( 'aria-label' ), 'A name is plain text, escaped as an attribute and read back.' );
		self::assertStringNotContainsString( '<b>co</b>', $html, 'A part\'s name is text, never markup.' );
		self::assertStringContainsString( 'Deck 8.0 &amp; co', $html, 'and is in this render, the one that lists the deck' );
		self::assertSame( '$60.00', self::text( $dom, '//li[contains(@class,"cbuild-card")][1]//span[@class="cbuild-card__price"]' ), 'the full price (D-249)' );
		self::assertNotNull( $dom->query( '//li[contains(@class,"cbuild-card")][1]//span[@class="cbuild-card__delta"][@hidden]' )->item( 0 ), 'and no change before the step has a pick' );
		self::assertSame( 'Next: Trucks', self::text( $dom, '//button[@name="cbuild[step]"]' ) );
		self::assertSame( 'trucks', $dom->query( '//button[@name="cbuild[step]"]' )->item( 0 )->getAttribute( 'value' ) );
		self::assertSame( 1, $dom->query( '//*[@role="status"][contains(@class,"cbuild__status")]' )->length, 'The status region is in the page from the start.' );
		// And the sizing chart's own, inside its dialog, which speaks while the chart is a modal (RR-J-1, D-4214).
		self::assertSame( 2, $dom->query( '//*[@role="status"]' )->length );
		self::assertSame( 1, $dom->query( '//dialog[contains(@class,"cbuild-width__guide")]//*[@role="status"]' )->length );
		self::assertNotNull( $dom->query( '//section[contains(@class,"cbuild-review")][@hidden]' )->item( 0 ), 'The review is not this step.' );
		self::assertNotNull( $dom->query( '//section[contains(@class,"cbuild-changes")][@hidden]' )->item( 0 ) );
		self::assertNotNull( $dom->query( '//figcaption[contains(@class,"cbuild-picture__description")][@hidden]' )->item( 0 ), 'With nothing chosen, the summary says so alone (Cowork minor 15).' );
		// The stage keeps its heading and says what starts the board, as the prototype has it.
		self::assertNull( $dom->query( '//figure[@id="cbuild-picture"]//*[contains(@class,"cbuild-picture__heading")][@hidden]' )->item( 0 ), 'The stage is headed before anything is picked.' );
		self::assertSame( 'Pick a deck to start', self::text( $dom, '//figure[@id="cbuild-picture"]//p[contains(@class,"cbuild-picture__empty")][not(@hidden)]' ) );
	}

	/**
	 * #134: "Help me choose" works with no JavaScript, as a GET form whose answers travel in the address, its answers
	 * checked as sent, with Skip a plain link to the start; once sent, what it found is in the page.
	 */
	public function test_the_guided_start_is_a_get_form_at_the_start_with_its_answers_checked_and_skip_a_link(): void {
		$dom  = self::dom( $this->kitPage() );
		$form = '//section[contains(@class, "cbuild-guide")]//form[@method="get"]';
		self::assertSame( 'Find a build for you', self::text( $dom, '//summary[@id="cbuild-guide-summary"]' ) );
		self::assertSame( 5, $dom->query( $form . '//input[@type="radio"][@name="cbuild[_guide][shoe]"]' )->length, 'Not sure and four rows' );
		self::assertSame( 5, $dom->query( $form . '//input[@type="radio"][@name="cbuild[_guide][style]"]' )->length );
		self::assertSame( 1, $dom->query( $form . '//input[@id="cbuild-guide-budget"][@name="cbuild[_guide][budget]"]' )->length );
		self::assertSame( 1, $dom->query( '//label[@for="cbuild-guide-budget"]' )->length );
		self::assertSame( 1, $dom->query( $form . '//input[@type="hidden"][@name="cbuild[_guide][asked]"][@value="1"]' )->length );
		self::assertSame( 1, $dom->query( $form . '//input[@type="radio"][@name="cbuild[_guide][style]"][@value=""][@checked]' )->length, 'Not sure, until answered' );
		self::assertSame( 1, $dom->query( '//div[contains(@class, "cbuild-guide__builds")][@hidden]' )->length, 'no builds until asked' );

		$dom = self::dom(
			$this->kitPage(
				array(
					'_guide' => array(
						'style'  => 'park',
						'budget' => '90',
						'asked'  => '1',
					),
				)
			)
		);
		self::assertSame( 'Change your answers', self::text( $dom, '//summary[@id="cbuild-guide-summary"]' ) );
		self::assertSame( 1, $dom->query( $form . '//input[@type="radio"][@name="cbuild[_guide][style]"][@value="park"][@checked]' )->length );
		self::assertSame( 0, $dom->query( $form . '//input[@type="radio"][@name="cbuild[_guide][style]"][@value=""][@checked]' )->length );
		self::assertSame( 1, $dom->query( $form . '//input[@name="cbuild[_guide][budget]"][@value="90"]' )->length );
		self::assertSame( 0, $dom->query( '//div[contains(@class, "cbuild-guide__builds")][@hidden]' )->length );
		// This catalogue holds no wheels: no build, said so.
		self::assertSame( 'The shop cannot make a build from these answers right now. Leave one blank, or skip to the builder.', self::text( $dom, '//p[contains(@class, "cbuild-guide__none")]' ) );
		foreach ( $dom->query( '//a[contains(@class, "cbuild-guide__skip")]' ) ?: array() as $skip ) {
			self::assertInstanceOf( \DOMElement::class, $skip );
			self::assertStringNotContainsString( 'cbuild', $skip->getAttribute( 'href' ), 'Skip is the builder with nothing in its address' );
		}
	}

	// D-409: with the kit's Help me choose off, the page draws no guide: no disclosure, no form, no label and no region,
	// and the step follows the lead as it would with no guide at all, without JavaScript too.
	public function test_help_me_choose_off_draws_no_guide_and_the_step_follows_the_lead(): void {
		$product = wc_get_product( $this->kit );
		self::assertInstanceOf( KitProduct::class, $product );
		StoredDocuments::write( $product, Options::META_KIT_SETTINGS, array( 'schema_version' => 1, 'guide' => false ) );
		$product->save();
		foreach ( array(
			'at the start'      => null,
			'with answers sent' => array(
				'_guide' => array(
					'style' => 'park',
					'asked' => '1',
				),
			),
		) as $case => $sent ) {
			$html = $this->kitPage( $sent );
			$dom  = self::dom( $html );
			self::assertStringNotContainsString( 'cbuild-guide', $html, $case . ': nothing of the guide' );
			self::assertStringNotContainsString( 'Find a build for you', $html, $case );
			self::assertSame( 0, $dom->query( '//*[@for="cbuild-guide-budget"]' )->length, $case . ': no label' );
			// Between them only the smart swap's notice (#135, D-397), hidden where no swap was made. From 1.16.0 the lead
			// is the step's, under the width question (#444, D-4291), so the step follows the heading.
			$notice = $dom->query( '//h2[@id="cbuild-heading"]/following-sibling::*[1]' )->item( 0 );
			self::assertInstanceOf( \DOMElement::class, $notice, $case );
			self::assertSame( 'cbuild-swapped', $notice->getAttribute( 'class' ), $case . ': the swap\'s notice next' );
			self::assertTrue( $notice->hasAttribute( 'hidden' ), $case . ': hidden, with no swap' );
			$next = $dom->query( '//h2[@id="cbuild-heading"]/following-sibling::*[2]' )->item( 0 );
			self::assertInstanceOf( \DOMElement::class, $next, $case );
			self::assertSame( 'form', $next->tagName, $case . ': the step next' );
			self::assertStringContainsString( 'cbuild-step', $next->getAttribute( 'class' ), $case );
		}
	}

	public function test_a_build_link_opens_on_its_step_with_its_picks_carried_and_the_recommendation_labelled_not_checked(): void {
		$dom = self::dom( $this->kitPage( array( 'deck' => (string) $this->parts['deck 8.5'] ) ) );

		self::assertSame( 'Step 2 of 7: Choose your trucks', self::text( $dom, '//h2[contains(@class,"cbuild__heading")]' ) );
		$deck = $dom->query( '//form[contains(@class,"cbuild-step")]//input[@type="hidden" and @name="cbuild[deck]"]' )->item( 0 );
		self::assertNotNull( $deck, 'The deck travels with the form.' );
		self::assertSame( (string) $this->parts['deck 8.5'], $deck->getAttribute( 'value' ) );
		// Nothing is picked for the shopper (D-213): the trucks that fit are labelled, and the form sends no trucks.
		self::assertSame( 0, $dom->query( '//input[@type="radio" and @name="cbuild[trucks]" and @checked]' )->length );
		$recommended = '//li[.//span[@class="cbuild-card__recommended" and not(@hidden)]]';
		self::assertSame( 1, $dom->query( $recommended )->length );
		self::assertSame( (string) $this->parts['truck 149'], $dom->query( $recommended . '//input[@type="radio"]' )->item( 0 )?->getAttribute( 'value' ) );
		self::assertSame( 'Recommended for your 8.5″ deck', self::text( $dom, $recommended . '//span[@class="cbuild-card__recommended"]' ) );
		self::assertSame( 'Fits your 8.5″ deck', self::text( $dom, $recommended . '//span[contains(@class,"cbuild-card__fit")]' ) );
		self::assertSame( 0, $dom->query( '//li[contains(@class,"cbuild-card--chosen")]' )->length );
		$back = $dom->query( '//a[contains(@class,"cbuild-step__back")]' )->item( 0 );
		self::assertNotNull( $back );
		self::assertSame( 'Back: Deck', trim( $back->textContent ) );
		self::assertSame( add_query_arg( array( 'cbuild' => array( 'deck' => $this->parts['deck 8.5'], 'step' => 'deck' ) ), get_permalink( $this->kit ) ), html_entity_decode( $back->getAttribute( 'href' ) ) );
		self::assertSame( 'nofollow', $back->getAttribute( 'rel' ) );
	}

	// D-340: the browser's forced-colours case pressed the first wheels on the page, the recommended 54, and the route's
	// answer listed them 52, 54, 58: with the pick, the step had no recommendation to list first, so the cards fell back
	// to sales and name, and moved. The step's cards keep the page's order whatever is picked in it, cold and warm, with
	// parts tied on everything but their IDs.
	public function test_a_pick_keeps_the_steps_cards_in_the_order_the_page_listed_them_cold_and_warm(): void {
		$trucks = (int) wp_get_object_terms( $this->parts['truck 139'], 'product_cat', array( 'fields' => 'ids' ) )[0];
		$truck  = array(
			'axle_width'    => '8.0000',
			'deck_min'      => '7.8000',
			'deck_max'      => '8.2000',
			'baseplate'     => 'new_school',
			'max_wheel'     => '56.0000',
			'axle_diameter' => '8.0000',
			'set_size'      => '2',
		);
		// Prices 20, 25, 27 (the 149, which a 8.0 deck hides), 30 and 30: the middle is 27, so the 139 is recommended,
		// and by name it is second. The two Truck 160 are tied on everything but their IDs.
		$this->parts['truck 120']   = $this->part( 'Truck 120', '20', $truck, $trucks );
		$this->parts['truck 160']   = $this->part( 'Truck 160', '30', $truck, $trucks );
		$this->parts['truck 160 b'] = $this->part( 'Truck 160', '30', $truck, $trucks );
		$listed                     = array( $this->parts['truck 139'], $this->parts['truck 120'], $this->parts['truck 160'], $this->parts['truck 160 b'] );

		rest_get_server();
		$this->service( \CreativeBranding\SkateboardBuilder\Rest\StateRoute::class )->register();
		$this->restRoutes();
		$deck  = (string) $this->parts['deck 8.0'];
		$cold  = function (): void {
			$this->service( Kits::class )->forget();
			wp_cache_flush();
		};
		$page  = function () use ( $deck ): array {
			$GLOBALS['wp_interactivity'] = new WP_Interactivity_API();
			$radios                      = self::dom(
				$this->kitPage(
					array(
						'deck' => $deck,
						'step' => 'trucks',
					)
				)
			)->query( '//li[contains(@class,"cbuild-card")]/input[@type="radio" and @name="cbuild[trucks]"]' );
			self::assertNotFalse( $radios );
			$ids = array();
			foreach ( $radios as $radio ) {
				$ids[] = (int) $radio->getAttribute( 'value' );
			}
			return $ids;
		};
		$route = function ( int $picked ) use ( $deck ): array {
			$request = new \WP_REST_Request( 'GET', '/cbuild/v1/kits/' . $this->kit . '/state' );
			$request->set_query_params(
				array(
					'cbuild' => array(
						'deck'   => $deck,
						'trucks' => (string) $picked,
						'step'   => 'trucks',
					),
				)
			);
			$data = rest_get_server()->response_to_data( rest_get_server()->dispatch( $request ), false );
			self::assertIsArray( $data );
			$looks = $data['shelf']['looks'] ?? null;
			self::assertIsArray( $looks );
			return array_map( static fn( array $look ): int => (int) $look['part']['id'], $looks );
		};

		$cold();
		self::assertSame( $listed, $page(), 'the page, cold: the recommendation, then by name, then by ID' );
		self::assertSame( $listed, $page(), 'the page, warm' );
		foreach ( $listed as $picked ) {
			$cold();
			self::assertSame( $listed, $route( $picked ), 'the route, cold, with ' . $picked . ' picked' );
			self::assertSame( $listed, $route( $picked ), 'the route, warm, with ' . $picked . ' picked' );
		}
	}

	// Cowork's review of 0.9.0 (#65): "Fits your %s" with "8.5″ deck" in it left French no room for its determiner, so
	// the deck's labels are sentences of their own, and a translation says « votre planche de 8,5″ ».
	public function test_a_translation_gives_the_decks_fit_labels_their_own_sentence(): void {
		$french = array(
			'Fits your %s deck'            => 'Compatible avec votre planche de %s',
			'Recommended for your %s deck' => 'Recommandé pour votre planche de %s',
		);
		$filter = static fn( string $translation, string $text ): string => $french[ $text ] ?? $translation;
		add_filter( 'gettext_creative-skateboard-builder', $filter, 10, 2 );
		try {
			$dom = self::dom( $this->kitPage( array( 'deck' => (string) $this->parts['deck 8.5'] ) ) );
		} finally {
			remove_filter( 'gettext_creative-skateboard-builder', $filter, 10 );
		}
		$recommended = '//li[.//span[@class="cbuild-card__recommended" and not(@hidden)]]';
		self::assertSame( 'Recommandé pour votre planche de 8.5″', self::text( $dom, $recommended . '//span[@class="cbuild-card__recommended"]' ) );
		self::assertSame( 'Compatible avec votre planche de 8.5″', self::text( $dom, $recommended . '//span[contains(@class,"cbuild-card__fit")]' ) );
	}

	public function test_each_cards_radio_is_described_by_its_price_stock_fit_recommendation_and_notes(): void {
		$dom    = self::dom( $this->kitPage( array( 'deck' => (string) $this->parts['deck 8.5'] ) ) );
		$radios = $dom->query( '//li[contains(@class,"cbuild-card")]/input[@type="radio"]' );
		self::assertGreaterThan( 0, $radios->length );
		foreach ( $radios as $radio ) {
			$ids = preg_split( '/\s+/', trim( $radio->getAttribute( 'aria-describedby' ) ), -1, PREG_SPLIT_NO_EMPTY );
			self::assertSame( array( $radio->getAttribute( 'id' ) . '-about', $radio->getAttribute( 'id' ) . '-notes' ), $ids, 'The name says the part; the description says the rest (spec: Accessibility).' );
			foreach ( $ids as $id ) {
				self::assertSame( 1, $dom->query( '//*[@id="' . $id . '"]' )->length, $id );
			}
		}
		$chosen = $dom->query( '//li[.//span[@class="cbuild-card__recommended" and not(@hidden)]]/input' )->item( 0 );
		self::assertNotNull( $chosen, 'the card the step recommends' );
		$about = trim( (string) preg_replace( '/\s+/', ' ', self::text( $dom, '//*[@id="' . $chosen->getAttribute( 'id' ) . '-about"]' ) ) );
		self::assertStringContainsString( 'Fits your 8.5″ deck', $about );
		self::assertStringContainsString( 'Recommended for your 8.5″ deck', $about );
		self::assertMatchesRegularExpression( '/^\$\d+\.\d\d /', $about, 'its full price first, and no change, since nothing is picked in its slot (D-213, D-249)' );
	}

	public function test_parts_that_do_not_fit_are_listed_under_a_disclosure_with_their_reasons(): void {
		$dom = self::dom( $this->kitPage( array( 'deck' => (string) $this->parts['deck 8.5'] ) ) );

		$details = $dom->query( '//details[contains(@class,"cbuild-hidden")]' )->item( 0 );
		self::assertNotNull( $details );
		self::assertFalse( $details->hasAttribute( 'hidden' ) );
		self::assertSame( '1 part hidden: the trucks are made for another width of deck.', self::text( $dom, '//details[contains(@class,"cbuild-hidden")]/summary' ) );
		self::assertSame( 'Truck 139', self::text( $dom, '//li[contains(@class,"cbuild-hidden__part")]/a' ) );
		self::assertSame( get_permalink( $this->parts['truck 139'] ), $dom->query( '//li[contains(@class,"cbuild-hidden__part")]/a' )->item( 0 )->getAttribute( 'href' ) );
		self::assertStringContainsString( 'The deck is 8.5″.', self::text( $dom, '//ul[contains(@class,"cbuild-hidden__reasons")]/li' ) );
	}

	public function test_the_deck_step_has_a_button_for_each_width_in_its_form(): void {
		$dom  = self::dom( $this->kitPage( array() ) );
		$path = '//fieldset[contains(@class,"cbuild-width")]';
		self::assertFalse( $dom->query( $path )->item( 0 )->hasAttribute( 'hidden' ) );
		self::assertSame( 'What width do you ride?', self::text( $dom, $path . '//legend' ) );
		$buttons = $dom->query( $path . '//button[contains(@class,"cbuild-width__option")]' );
		self::assertSame( array( '8in', '8.5in', 'all' ), array_map( static fn( $button ) => $button->getAttribute( 'value' ), iterator_to_array( $buttons ) ), 'each width, then All widths (D-3800)' );
		self::assertSame( 'cbuild[_width]', $buttons->item( 1 )->getAttribute( 'name' ) );
		self::assertSame( 'submit', $buttons->item( 1 )->getAttribute( 'type' ) );
		self::assertSame( 'false', $buttons->item( 1 )->getAttribute( 'aria-pressed' ) );
		self::assertNull( $dom->query( '//details[contains(@class,"cbuild-filters")][not(@hidden)]' )->item( 0 ), 'the width question takes the place of the filters' );
	}

	/**
	 * D-4000 (the 1.13.0 LCP read's cut 1): closed, the width guide is a link to itself open, and the page draws none
	 * of its table or help, which a shopper who never opens it was sent and parsed before the builder's first paint. The
	 * link is a page without the script, and the guide it opens is drawn whole: its table, its charts and their buttons.
	 * From 1.14.0 the link is "I don't know", a chip among the widths, and the chart a dialog drawn open, with a heading
	 * that names it and a Close back to the step; a 1.13.0 link's first board opens nothing (#420, D-4124).
	 */
	public function test_the_closed_width_guide_is_a_link_to_itself_open_and_draws_neither_its_table_nor_its_help(): void {
		$dom  = self::dom( $this->kitPage( array() ) );
		$link = $dom->query( '//div[contains(@class,"cbuild-width__options")]/span[contains(@class,"cbuild-width__ask")][not(@hidden)]/a' )->item( 0 );
		self::assertInstanceOf( \DOMElement::class, $link, '"I don\'t know", among the widths' );
		self::assertSame( 'I don\'t know', trim( $link->textContent ) );
		self::assertSame( 'nofollow', $link->getAttribute( 'rel' ) );
		self::assertStringContainsString( 'cbuild[_fit]=open', rawurldecode( $link->getAttribute( 'href' ) ) );
		self::assertSame( 1, $dom->query( '//div[contains(@class,"cbuild-width__sizing")][@hidden]/dialog[contains(@class,"cbuild-width__guide")]' )->length, 'the chart itself unseen' );
		self::assertSame( 0, $dom->query( '//fieldset[contains(@class,"cbuild-width__help")]' )->length, 'no chart drawn' );
		self::assertSame( 0, $dom->query( '//table[contains(@class,"cbuild-width__table")]/tbody/tr' )->length, 'no row of the table' );
		self::assertSame( 0, $dom->query( '//button[@name="cbuild[_fit]"][@value!=""]' )->length, 'no button of the help' );

		foreach ( array( array( '_fit' => 'open' ), array( '_fit' => 'shoe-1' ) ) as $sent ) {
			$open  = self::dom( $this->kitPage( $sent ) );
			$case  = (string) wp_json_encode( $sent );
			$guide = '//div[contains(@class,"cbuild-width__sizing")][not(@hidden)]/dialog[contains(@class,"cbuild-width__guide")][@open]';
			self::assertSame( 1, $open->query( $guide )->length, $case . ': open' );
			self::assertSame( 'cbuild-width-sizing', $open->query( $guide )->item( 0 )?->getAttribute( 'aria-labelledby' ), $case . ': named by its heading' );
			self::assertSame( 'Help me pick a width', trim( (string) $open->query( $guide . '//h3[@id="cbuild-width-sizing"]' )->item( 0 )?->textContent ), $case );
			$close = $open->query( $guide . '//a[contains(@class,"cbuild-width__close")]' )->item( 0 );
			self::assertInstanceOf( \DOMElement::class, $close, $case . ': Close' );
			self::assertSame( 'Close', trim( $close->textContent ) );
			self::assertStringNotContainsString( '_fit', rawurldecode( $close->getAttribute( 'href' ) ), $case . ': Close goes to the step with it closed' );
			self::assertSame( 1, $open->query( '//span[contains(@class,"cbuild-width__ask")][not(@hidden)]' )->length, $case . ': "I don\'t know" stays, for focus to come back to' );
			self::assertSame( 2, $open->query( $guide . '//fieldset[contains(@class,"cbuild-width__help")]' )->length, $case . ': by shoe size and by height' );
			self::assertGreaterThan( 0, $open->query( $guide . '//table/tbody/tr' )->length, $case . ': the table' );
		}
		self::assertSame( 0, self::dom( $this->kitPage( array( '_for' => 'first' ) ) )->query( '//dialog[@open]/ancestor::div[contains(@class,"cbuild-width__sizing")][not(@hidden)]' )->length, 'a 1.13.0 first board opens nothing' );
	}

	/**
	 * D-4002 (the 1.13.0 LCP read's cut 3, the CI run's kadence-build): the guided start and the ready builds show at the
	 * start alone, so a page that opens past it draws neither, and the store loads the page for a view that shows one.
	 */
	public function test_a_page_past_the_start_draws_neither_the_guided_start_nor_the_ready_builds(): void {
		$start = self::dom( $this->kitPage( array() ) );
		self::assertSame( 1, $start->query( '//section[contains(@class,"cbuild-guide")][not(@hidden)]' )->length, 'the guided start, at the start' );
		$past = $this->kitPage( array( 'deck' => (string) $this->parts['deck 8.5'] ) );
		self::assertStringNotContainsString( 'cbuild-guide', $past, 'no guided start past the start' );
		self::assertStringNotContainsString( 'cbuild-presets', $past, 'no ready builds past the start' );
		self::assertStringContainsString( '<template data-cbuild-left="guide"></template>', $past, 'its place marked, for the store' );
		self::assertStringContainsString( '<template data-cbuild-left="presets"></template>', $past );
		self::assertStringNotContainsString( 'data-cbuild-left="guide"', $this->kitPage( array() ), 'nothing left out at the start' );
	}

	/**
	 * #428 (D-4241): the deck step opens on its width question, and the guided start, named for the builds it finds,
	 * comes after the question and the ready builds' place, with the other ways in, never between the step's heading
	 * and its question.
	 */
	public function test_the_guided_start_follows_the_width_question_and_the_ready_builds_named_for_what_it_gives(): void {
		$html  = $this->kitPage( array() );
		$dom   = self::dom( $html );
		$guide = '//section[contains(@class,"cbuild-guide")]';
		self::assertSame( 'Find a build for you', self::text( $dom, $guide . '//summary[@id="cbuild-guide-summary"]' ) );
		self::assertSame( 0, $dom->query( '//h2[@id="cbuild-heading"]/following-sibling::section[contains(@class,"cbuild-guide")][following-sibling::form]' )->length, 'not before the step' );
		self::assertSame( 1, $dom->query( $guide . '[preceding::legend[contains(@class,"cbuild-width__legend")]]' )->length, 'after the width question' );
		$presets = (int) preg_match( '#<section class="cbuild-presets"|<template data-cbuild-left="presets">#', $html, $found, PREG_OFFSET_CAPTURE );
		self::assertSame( 1, $presets, 'the ready builds\' place' );
		self::assertLessThan( (int) strpos( $html, '<section class="cbuild-guide"' ), $found[0][1], 'after the ready builds\' place' );
	}

	/**
	 * #420 (D-4124): the deck step starts on the width alone. "Who's this board for?" is drawn nowhere, nor the bar's
	 * line that said it, and a 1.13.0 link's answer brings neither back.
	 */
	public function test_the_start_draws_no_question_of_who_the_board_is_for(): void {
		foreach ( array( array(), array( '_for' => 'gift' ), array( '_for' => 'ask' ) ) as $sent ) {
			$html = $this->kitPage( $sent );
			$case = (string) wp_json_encode( $sent );
			self::assertDoesNotMatchRegularExpression( '/\bcbuild-for\b/', $html, $case );
			self::assertStringNotContainsString( 'cbuild-bar__for', $html, $case );
			self::assertStringNotContainsString( 'cbuild[_for]', $html, $case );
			self::assertSame( 'What width do you ride?', trim( (string) self::dom( $html )->query( '//fieldset[contains(@class,"cbuild-width")]/legend' )->item( 0 )?->textContent ), $case );
		}
	}

	public function test_a_width_pressed_in_the_step_lists_only_its_decks_and_keeps_the_step(): void {
		$path   = '//fieldset[contains(@class,"cbuild-width")]';
		$dom    = self::dom( $this->kitPage( array( '_on' => 'deck', '_width' => '8.5in' ) ) );
		$radios = $dom->query( '//input[@name="cbuild[deck]"][not(@value="0")]' );
		self::assertSame( array( (string) $this->parts['deck 8.5'] ), array_map( static fn( $radio ) => $radio->getAttribute( 'value' ), iterator_to_array( $radios ) ) );
		self::assertSame( 'true', $dom->query( $path . '//button[@value="8.5in"]' )->item( 0 )->getAttribute( 'aria-pressed' ) );
		self::assertSame( 'false', $dom->query( $path . '//button[@value="8in"]' )->item( 0 )->getAttribute( 'aria-pressed' ) );
		self::assertNotNull( $dom->query( '//input[@type="hidden"][@name="cbuild[_width]"][@value="8.5in"]' )->item( 0 ), 'the width stays on through a pick' );
		self::assertNotNull( $dom->query( '//input[@type="hidden"][@name="cbuild[_on]"][@value="deck"]' )->item( 0 ), 'the step its form is on' );
	}

	/**
	 * #151 (Mature Content's ask, from Cowork's review of 1.2.0): a documented place just above the step's cards, which
	 * the builder renders empty on every step and never draws into, so another plugin's notice there comes in with the
	 * cards. In the step's form, inside the part the width question hides, and the cards' list its next sibling.
	 */
	public function test_the_step_has_an_empty_place_for_another_plugin_just_above_its_cards(): void {
		foreach ( array( array(), array( '_width' => '8in' ), array( 'step' => 'trucks', 'deck' => (string) $this->parts['deck 8.0'] ) ) as $sent ) {
			$dom    = self::dom( $this->kitPage( $sent ) );
			$places = $dom->query( '//*[contains(concat(" ", normalize-space(@class), " "), " ' . ThemeClasses::CLASS_ABOVE_CARDS . ' ")]' );
			self::assertSame( 1, $places->length, 'one place a page' );
			$place = $places->item( 0 );
			self::assertInstanceOf( \DOMElement::class, $place );
			self::assertSame( 'div', $place->nodeName );
			self::assertSame( 0, $place->childNodes->length, 'rendered empty' );
			self::assertSame( ThemeClasses::CLASS_ABOVE_CARDS, $place->getAttribute( 'class' ) );
			self::assertSame( 1, $place->attributes->length, 'its class alone: nothing the store binds' );
			self::assertSame( 1, $dom->query( 'ancestor::form[contains(@class,"cbuild-step")]', $place )->length, 'in the step\'s form' );
			self::assertSame( 1, $dom->query( 'ancestor::fieldset[contains(@class,"cbuild-step__fieldset")]', $place )->length, 'with the cards, hidden while the width is asked' );
			$next = $dom->query( 'following-sibling::*[1]', $place )->item( 0 );
			self::assertInstanceOf( \DOMElement::class, $next );
			self::assertSame( 'cbuild-cards', strtok( $next->getAttribute( 'class' ), ' ' ), 'just above the cards' );
		}
	}

	/**
	 * The deck step at 8″ with more decks than a step lists alone, so it has Sort, as the step's form sends it: Sort's
	 * row and the count's paragraph, as served.
	 *
	 * @param array<string, string> $sent The build link's shelf fields.
	 * @return array{0: DOMXPath, 1: \DOMElement, 2: \DOMElement}
	 */
	private function sortAndCount( array $sent ): array {
		$decks = (int) wp_get_object_terms( $this->parts['deck 8.0'], 'product_cat', array( 'fields' => 'ids' ) )[0];
		for ( $at = 0; $at < 13; $at++ ) {
			$this->parts[ 'deck 8.0 ' . $at ] = $this->part( 'Deck 8.0 no. ' . $at, '65', array( 'deck_width' => '8.0000' ), $decks );
		}
		$dom   = self::dom( $this->kitPage( array( '_on' => 'deck', '_width' => '8in' ) + $sent ) );
		$sort  = $dom->query( '//div[contains(@class,"cbuild-step__bar")]' )->item( 0 );
		$count = $dom->query( '//p[contains(@class,"cbuild-step__more")]' )->item( 0 );
		self::assertInstanceOf( \DOMElement::class, $sort );
		self::assertInstanceOf( \DOMElement::class, $count );
		return array( $dom, $sort, $count );
	}

	// Cowork's 1.1.0 review, F26 (#124): a search that found nothing still showed Sort and "Showing 0 of 0" under its
	// message. With nothing listed, neither is in the page; with decks listed, both are (the next test).
	public function test_a_search_that_lists_nothing_shows_no_sort_and_no_count(): void {
		[ $dom, $sort, $count ] = $this->sortAndCount( array( '_q' => 'zzzq' ) );
		self::assertFalse( $dom->query( '//div[contains(@class,"cbuild-found")]' )->item( 0 )->hasAttribute( 'hidden' ), 'the search says it found nothing' );
		self::assertTrue( $sort->hasAttribute( 'hidden' ), 'no Sort' );
		self::assertTrue( $count->hasAttribute( 'hidden' ), 'no count' );
		self::assertSame( '', trim( $count->textContent ) );
	}

	public function test_a_step_that_lists_decks_shows_sort_and_the_count(): void {
		[ , $sort, $count ] = $this->sortAndCount( array() );
		self::assertFalse( $sort->hasAttribute( 'hidden' ), 'Sort' );
		self::assertFalse( $count->hasAttribute( 'hidden' ), 'the count' );
		self::assertSame( 'Showing 14 of 14', trim( $count->textContent ) );
	}

	public function test_a_step_past_one_the_build_leaves_empty_stays_there_and_says_why(): void {
		$dom = self::dom( $this->kitPage( array( 'step' => 'review' ) ) );

		self::assertSame( 'Step 1 of 7: Choose your deck', self::text( $dom, '//h2[contains(@class,"cbuild__heading")]' ) );
		$errors = $dom->query( '//div[contains(@class,"cbuild-errors")]' )->item( 0 );
		self::assertNotNull( $errors );
		self::assertFalse( $errors->hasAttribute( 'hidden' ) );
		self::assertSame( 1, $dom->query( '//div[contains(@class,"cbuild-errors")]/h2[contains(@class,"cbuild-errors__heading")]' )->length, 'an h2, as the step\'s heading after it (UX-9)' );
		self::assertSame( 'Deck: nothing is chosen yet. Choose a part.', self::text( $dom, '//div[contains(@class,"cbuild-errors")]//a' ) );
	}

	public function test_the_assembly_switch_is_a_button_in_a_get_form_on_every_state(): void {
		$states = array(
			'the blank start' => array(),
			'a step'          => array(
				'deck' => (string) $this->parts['deck 8.5'],
				'step' => 'trucks',
			),
			'the step it sends a build short of a part back to' => array(
				'deck' => (string) $this->parts['deck 8.5'],
				'step' => 'review',
			),
		);
		$shown = array(
			'a step' => 'trucks',
			// The first slot the kit requires with no pick: nothing is picked for the shopper (D-213).
			'the step it sends a build short of a part back to' => 'trucks',
		);
		foreach ( $states as $state => $build ) {
			$dom = self::dom( $this->kitPage( $build ) );
			// Spec, SEO and sharing: builder state is reached by forms, not links (milestone 6's audit 29).
			self::assertSame( 0, $dom->query( '//*[contains(@class,"cbuild-review__assembly")]//a' )->length, $state . ': the switch is no link.' );
			$forms = $dom->query( '//form[contains(@class,"cbuild-review__toggle")][@method="get"]' );
			self::assertSame( 1, $forms->length, $state . ': one GET form.' );
			$form = $forms->item( 0 );
			self::assertInstanceOf( \DOMElement::class, $form );
			$button = $dom->query( './/button[@type="submit"]', $form );
			self::assertSame( 1, $button->length, $state . ': with its button.' );
			$names = array();
			foreach ( $dom->query( './/input[@type="hidden"]', $form ) as $field ) {
				if ( $field instanceof \DOMElement ) {
					$names[ $field->getAttribute( 'name' ) ] = $field->getAttribute( 'value' );
				}
			}
			self::assertSame( '0', $names['cbuild[assembly]'] ?? null, $state . ': it takes off the assembly the kit starts with.' );
			if ( isset( $shown[ $state ] ) ) {
				self::assertSame( $shown[ $state ], $names['cbuild[step]'] ?? null, $state . ': it stays on the step shown.' );
			}
		}
	}
}
