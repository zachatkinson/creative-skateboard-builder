<?php
/**
 * The builder's document, from an answer written out by hand.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Domain\Guide\Span;
use CreativeBranding\SkateboardBuilder\Domain\Guide\Tier;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\ThreeButtons;
use CreativeBranding\SkateboardBuilder\Front\BuilderView;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\BarView;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\GuideView;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\ChangedWords;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\ProblemText;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\ShowMore;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\ChangesView;
use CreativeBranding\SkateboardBuilder\Front\BuildStart;
use CreativeBranding\SkateboardBuilder\Service\BuildState;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeMoney;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryShopSettings;
use PHPUnit\Framework\Attributes\DataProvider;
use CreativeBranding\SkateboardBuilder\Front\StateAnswer\ShelfAnswer;
use CreativeBranding\SkateboardBuilder\Domain\Look\Shelf;
use PHPUnit\Framework\TestCase;

/**
 * Spec, The builder; Rules, Markup: the view words the state route's answer, and decides nothing of fit, price or
 * step. Each case gives it the answer a build would have, cut down to what the case is about, and reads what the
 * template would show. The kit has a slot of a kind the plugin does not name, Stickers, after the usual seven.
 */
final class BuilderViewTest extends TestCase {

	private const int KIT = 77;

	private const string BASE = 'https://shop.test/kit/';

	private InMemoryKits $kits;

	protected function setUp(): void {
		$slots            = KitDocuments::slots();
		$slots['slots'][] = array(
			'key'      => 'stickers',
			'label'    => 'Stickers',
			'required' => false,
			'units'    => 1,
		);
		$this->kits = new InMemoryKits();
		$this->kits->add( self::KIT, KitDocuments::kit( $slots ), Shop::parts() + array( 'stickers' => array() ) );
	}

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_filters'] );
	}

	/**
	 * The answer's steps, each with its label, and the trucks named as the shop names them.
	 *
	 * @param array<string, array<string, mixed>> $more What a step's entry holds besides, by slot.
	 * @return list<array<string, mixed>>
	 */
	private static function steps( array $more = array() ): array {
		$steps = array();
		foreach ( array( 'deck' => 'Deck', 'trucks' => 'Truck set', 'wheels' => 'Wheels', 'risers' => 'Risers', 'bearings' => 'Bearings', 'hardware' => 'Hardware', 'grip' => 'Grip', 'stickers' => 'Stickers' ) as $slot => $label ) {
			$steps[] = array(
				'slot'  => $slot,
				'label' => $label,
			) + ( $more[ $slot ] ?? array() );
		}
		return $steps;
	}

	/**
	 * The view of an answer on a step.
	 *
	 * @param array<string, mixed> $answer The answer, without its steps.
	 * @param string               $step   The step shown.
	 * @param BuildLink|null       $link   The address, or the step's own.
	 * @return array<string, mixed>
	 */
	private function view( array $answer, string $step, ?BuildLink $link = null ): array {
		$link ??= new BuildLink( array(), null, $step );
		$state  = ( new BuildState( $this->kits, new InMemoryShopSettings(), new FakeLogger(), new FakeMoney(), new \CreativeBranding\SkateboardBuilder\Service\ShopFit() ) )->of( self::KIT, $link->picks, null, $step );
		self::assertNotNull( $state );
		return ( new BuilderView() )->of( $state->at( $step ), $answer + array( 'steps' => self::steps() ), $link, self::BASE, $state->kit->slots->keys(), null );
	}

	/**
	 * The view's step.
	 *
	 * @param array<string, mixed> $answer The answer.
	 * @param string               $step   The step shown.
	 * @param BuildLink|null       $link   The address.
	 * @return array<string, mixed>
	 */
	private function step( array $answer, string $step, ?BuildLink $link = null ): array {
		$view = $this->view( $answer, $step, $link )['step'];
		self::assertIsArray( $view );
		return $view;
	}

	// Spec: The layout, Footer. The footer's Back is the step's own, none on the first step, and the last step at the
	// review; the change panel has none.
	public function test_the_footers_back_goes_to_the_step_before_or_from_the_review_to_the_last(): void {
		$review = $this->view( array(), State::REVIEW )['bar']['back'];
		self::assertTrue( $review['shown'] );
		self::assertSame( 'Back: Stickers', $review['label'] );
		self::assertStringContainsString( 'cbuild%5Bstep%5D=stickers', $review['url'] );

		self::assertFalse( $this->view( array(), SlotKey::DECK )['bar']['back']['shown'], 'the first step has nothing before it' );
		self::assertTrue( $this->view( array(), SlotKey::TRUCKS )['bar']['back']['shown'] );
	}

	// #152 (D-512): the first step gives the bar the next step's Back, back to it, which the store shows at Next's
	// press; a step with its own Back, and the review, give none.
	public function test_the_first_step_gives_the_next_steps_back_for_nexts_press(): void {
		$first = $this->view( array(), SlotKey::DECK )['bar']['back']['ahead'];
		self::assertSame( 'Back: Deck', $first['label'] );
		self::assertStringContainsString( 'cbuild%5Bstep%5D=deck', $first['url'] );
		$none = array(
			'url'   => '',
			'label' => '',
		);
		self::assertSame( $none, $this->view( array(), SlotKey::TRUCKS )['bar']['back']['ahead'], 'a step with its own Back' );
		self::assertSame( $none, $this->view( array(), State::REVIEW )['bar']['back']['ahead'], 'the review' );
		// The review's Back is the last step's, whatever step the view names and whether or not it shows its own.
		$back = ( new \ReflectionMethod( BarView::class, 'back' ) )->invoke(
			null,
			true,
			array(
				'slot' => SlotKey::DECK,
				'back' => array( 'shown' => false ),
			),
			array( SlotKey::DECK, SlotKey::TRUCKS ),
			new BuildLink(),
			static fn( BuildLink $link ): string => 'https://shop.test/kit/',
			static fn( string $slot ): string => ucfirst( $slot )
		);
		self::assertIsArray( $back );
		self::assertSame( $none, $back['ahead'], 'the review, its step named' );
		self::assertSame( 'Back: Trucks', $back['label'] );
	}

	/**
	 * The footer's Next on a step, with the answer's steps saying which need a pick.
	 *
	 * @param string                      $step     The step shown.
	 * @param array<string, bool>         $required Whether each slot needs a pick, by slot.
	 * @param list<array<string, mixed>>  $lines    The total's lines: the picks the build counts.
	 * @return array<string, mixed>
	 */
	private function next( string $step, array $required, array $lines = array() ): array {
		$more = array();
		foreach ( $required as $slot => $needed ) {
			$more[ $slot ] = array( 'required' => $needed );
		}
		$answer = array(
			'steps' => self::steps( $more ),
			'total' => array( 'lines' => $lines ),
		);
		$next   = $this->view( $answer, $step )['bar']['next'];
		self::assertIsArray( $next );
		return $next;
	}

	// #100, F15: Next is ready once the step has a pick, or on a step that needs none, by the rule the server stops a
	// step on (Builder: a required slot with nothing counted). Until then it says what is missing, named by the step's
	// part.
	public function test_next_is_ready_once_the_step_has_a_pick_or_on_a_step_that_needs_none(): void {
		$empty = $this->next( SlotKey::DECK, array( 'deck' => true ) );
		self::assertFalse( $empty['ready'] );
		self::assertSame( 'Choose your deck first.', $empty['missing'] );

		$picked = $this->next(
			SlotKey::DECK,
			array( 'deck' => true ),
			array(
				array(
					'slot'  => 'deck',
					'part'  => 101,
					'total' => array( 'text' => '$60.00' ),
				),
			)
		);
		self::assertTrue( $picked['ready'], 'the deck picked' );

		self::assertTrue( $this->next( SlotKey::RISERS, array( 'risers' => false ) )['ready'], 'No risers is a pick of its own' );
		self::assertTrue( $this->next( State::REVIEW, array( 'deck' => true ) )['ready'], 'the review has Add to cart, which says itself whether it is ready' );
	}

	/**
	 * Each step's words for what is missing.
	 *
	 * @return iterable<string, array{string, string}>
	 */
	public static function missing(): iterable {
		yield 'deck' => array( SlotKey::DECK, 'Choose your deck first.' );
		yield 'trucks' => array( SlotKey::TRUCKS, 'Choose your trucks first.' );
		yield 'wheels' => array( SlotKey::WHEELS, 'Choose your wheels first.' );
		yield 'bearings' => array( SlotKey::BEARINGS, 'Choose your bearings first.' );
		yield 'risers' => array( SlotKey::RISERS, 'Choose your risers first.' );
		yield 'hardware' => array( SlotKey::HARDWARE, 'Choose your hardware first.' );
		yield 'grip' => array( SlotKey::GRIP, 'Choose your grip tape first.' );
		yield 'a slot the plugin does not name' => array( 'stickers', 'Stickers: make a choice first.' );
	}

	#[DataProvider( 'missing' )]
	public function test_next_says_what_is_missing_in_each_steps_own_words( string $slot, string $words ): void {
		$next = $this->next( $slot, array( $slot => true ) );
		self::assertFalse( $next['ready'] );
		self::assertSame( $words, $next['missing'] );
	}

	// #100, F15: the footer's Next is marked aria-disabled, never disabled, so it stays in the tab order and a press
	// can say what is missing; the words are in a polite live region beside it, drawn by the server (Rules, Markup).
	public function test_the_footers_next_is_aria_disabled_with_a_live_region_beside_it(): void {
		$bar = (string) file_get_contents( dirname( __DIR__, 3 ) . '/templates/builder/bar.php' );
		self::assertSame( 1, preg_match( '/<button class="[^"]*cbuild-bar__next"[^\n]*STEP_FORM[^\n]*<\/button>/', $bar, $found ) );
		$next = $found[0];
		self::assertStringContainsString( 'data-wp-bind--aria-disabled="state.dimmed"', $next );
		self::assertStringNotContainsString( 'disabled="', str_replace( 'aria-disabled="', '', $next ) );
		self::assertStringContainsString( 'aria-describedby="cbuild-bar-missing"', $next );
		self::assertSame( 1, preg_match( '/<p class="cbuild-bar__missing" id="cbuild-bar-missing" data-wp-text="state.missing"><\/p>/', $bar ), 'Next\'s description, and no second status region: the builder has one' );
	}

	// Spec: A change that breaks later picks. The panel asks for Use these or Undo, so the footer has no Back.
	public function test_the_change_panel_has_its_items_no_prices_and_no_back_in_the_footer(): void {
		$answer = array(
			'changes' => array(
				'kept'     => array(),
				'changes'  => array(
					array(
						'slot'     => 'wheels',
						'label'    => 'Wheels',
						'name'     => 'Retna',
						'messages' => array(),
						'closest'  => array(),
					),
				),
				'proposed' => array(),
			),
			'steps'   => self::steps( array( 'trucks' => array( 'required' => true ) ) ),
		);
		$view   = $this->view( $answer, SlotKey::TRUCKS );
		self::assertTrue( $view['step']['back']['shown'], 'the step has a Back of its own' );
		self::assertFalse( $view['bar']['back']['shown'], 'the panel shows none' );
		// The trucks are required and empty, so the step's own Next waits; the panel has no Next to dim (#100).
		self::assertFalse( $view['step']['next']['ready'] );
		self::assertSame( array( true, '' ), array( $view['bar']['next']['ready'], $view['bar']['next']['missing'] ) );
		self::assertTrue( $view['changes']['hasItems'] );
		self::assertFalse( $view['changes']['hasPrices'], 'a change made now has no new prices' );
		self::assertFalse( $view['changes']['hasTotals'] );
		self::assertSame( array( 'This change affects parts you chose', 'Kept', 'No longer fits' ), array( $view['changes']['heading'], $view['changes']['keptHead'], $view['changes']['goneHead'] ), 'a change made now says what it kept and what no longer fits' );
	}

	/**
	 * A preset as the answer has it.
	 *
	 * @param list<array<string, string>> $problems What keeps it from the cart.
	 * @return array<string, mixed>
	 */
	private static function preset( array $problems ): array {
		return array(
			'name'     => 'Street',
			'picks'    => array( array( 'slot' => 'deck', 'part' => 101 ) ),
			'problems' => $problems,
			'total'    => array( 'text' => '$184.00' ),
		);
	}

	// Spec: Presets. A part refused is named once a slot, and a slot left without its part leaves the tile no total.
	public function test_a_preset_tile_names_each_slot_once_and_has_no_total_once_a_slot_is_left_empty(): void {
		$answer = array(
			'presets' => array(
				self::preset(
					array(
						array( 'code' => 'slot_empty', 'slot' => 'wheels' ),
						array( 'code' => 'part_sold_out', 'slot' => 'trucks', 'name' => 'Indy' ),
					)
				),
				self::preset(
					array(
						array( 'code' => 'part_sold_out', 'slot' => 'trucks', 'name' => 'Indy' ),
						array( 'code' => 'part_blocked', 'slot' => 'trucks', 'name' => 'Indy' ),
						array( 'code' => 'part_short', 'slot' => 'grip', 'name' => 'Mob' ),
					)
				),
			),
		);
		$tiles  = $this->view( $answer, SlotKey::DECK )['presets']['tiles'];
		self::assertFalse( $tiles[0]['hasTotal'], 'empty wheels leave the total short' );
		self::assertSame(
			array(
				array( 'text' => 'Truck set: Indy is sold out. Choose another part.' ),
				array( 'text' => 'Grip: the shop has fewer of Mob than a build takes. Choose another part.' ),
			),
			$tiles[1]['notes'],
			'a list, as the template iterates it and the store reads it from JSON, not a map by slot'
		);
		self::assertTrue( $tiles[1]['hasTotal'], 'a part sold out still counts' );
	}

	// D-408: a build the guide recommends shows its deck's card picture, which is the deck's layer image where it has no
	// photo (D-282). That picture is marked drawn, as the card's is, so a plugin that flags the layer image alone finds
	// it; a photo is not, and a part's classes are merged either way (D-309).
	public function test_a_guide_tile_showing_a_decks_layer_image_is_marked_drawn_and_a_photo_is_not(): void {
		$state = ( new BuildState( $this->kits, new InMemoryShopSettings(), new FakeLogger(), new FakeMoney(), new \CreativeBranding\SkateboardBuilder\Service\ShopFit() ) )->of( self::KIT, array(), null, SlotKey::DECK );
		self::assertNotNull( $state );
		$image = array(
			'src'    => 'https://shop.test/deck.png',
			'width'  => 76,
			'height' => 300,
			'srcset' => '',
			'sizes'  => '',
		);
		$build = static fn( \CreativeBranding\SkateboardBuilder\Domain\Guide\Tier $tier, int $deck, bool $drawn ): array => array(
			'tier'  => $tier,
			'picks' => array( SlotKey::DECK => $deck ),
			'total' => '$100.00',
			'image' => $image,
			'drawn' => $drawn,
		);
		$GLOBALS['cbuild_test_filters']['cbuild_part_classes'] = static fn( array $classes, int $part ): array => 31 === $part ? array( 'is-flagged' ) : $classes;
		try {
			$guide = GuideView::guide(
				$state,
				array(),
				new BuildLink(),
				self::BASE,
				array(
					'builds' => array(
						$build( \CreativeBranding\SkateboardBuilder\Domain\Guide\Tier::Budget, 31, true ),
						$build( \CreativeBranding\SkateboardBuilder\Domain\Guide\Tier::Premium, 32, false ),
					),
				)
			);
		} finally {
			unset( $GLOBALS['cbuild_test_filters'] );
		}
		self::assertSame(
			array( 'cbuild-preset__photo cbuild-preset__photo--drawn is-flagged', 'cbuild-preset__photo' ),
			array_column( $guide['tiles'], 'photoClasses' )
		);
	}

	// F41 (#164): a shop's ready build whose picture is drawn from the parts' layers is marked drawn, as a guide's tile
	// with its deck's layer image is; one with a photo is not.
	public function test_a_ready_build_tile_drawn_from_the_layers_is_marked_drawn(): void {
		$drawn          = self::preset( array() );
		$drawn['drawn'] = true;
		$tiles          = $this->view( array( 'presets' => array( $drawn, self::preset( array() ) ) ), SlotKey::DECK )['presets']['tiles'];
		self::assertSame( array( 'cbuild-preset__photo cbuild-preset__photo--drawn', 'cbuild-preset__photo' ), array_column( $tiles, 'photoClasses' ) );
	}

	// The auditor's 1.1.0 should-fix 2: the answer lists every ready build, each saying whether it is shown, and the
	// page makes a tile for those shown alone, each opening its own place among the kit's.
	public function test_a_ready_build_the_answer_does_not_show_has_no_tile(): void {
		$answer = array(
			'presets' => array(
				array( 'at' => 0, 'shown' => false, 'name' => 'Park' ) + self::preset( array() ),
				array( 'at' => 1, 'shown' => true, 'name' => 'Street' ) + self::preset( array() ),
			),
		);
		$presets = $this->view( $answer, SlotKey::DECK )['presets'];
		self::assertSame( array( 'Start from Street' ), array_column( $presets['tiles'], 'button' ) );
		self::assertContains( array( 'name' => 'cbuild[preset]', 'value' => '1' ), $presets['tiles'][0]['fields'] );
		self::assertTrue( $presets['shown'] );

		$answer['presets'][1]['shown'] = false;
		self::assertFalse( $this->view( $answer, SlotKey::DECK )['presets']['shown'], 'none shown, no section' );
	}

	/**
	 * Filters as the answer has them.
	 *
	 * @param bool $brands Whether the parts have brands to filter by.
	 * @return array<string, mixed>
	 */
	private static function filters( bool $brands ): array {
		return array(
			'filters' => array(
				'brands' => $brands ? array( array( 'value' => 'indy', 'label' => 'Independent', 'count' => 2 ) ) : array(),
				'sizes'  => array( array( 'value' => '149', 'label' => '149', 'count' => 3 ) ),
			),
		);
	}

	// Spec: A step, "Long lists get filters (brand, size) above them". The deck's sizes come first.
	public function test_filters_list_the_brand_then_the_size_and_the_decks_width_first(): void {
		$groups = $this->step( self::filters( true ), SlotKey::TRUCKS )['filters']['groups'];
		self::assertSame( array( 'brand', 'size' ), array_column( $groups, 'key' ) );
		self::assertSame( array( 'cbuild[_brand]', 'cbuild[_size]' ), array_column( $groups, 'name' ) );
		self::assertSame( array( 'size', 'brand' ), array_column( $this->step( self::filters( true ), SlotKey::DECK )['filters']['groups'], 'key' ) );
		self::assertSame( array( 'size' ), array_column( $this->step( self::filters( false ), SlotKey::TRUCKS )['filters']['groups'], 'key' ), 'parts with no brand still filter by size' );
	}

	// D-150: a step's filter stays in its form.
	public function test_a_steps_brand_filter_travels_in_its_form(): void {
		$tail = $this->step( array(), SlotKey::TRUCKS, new BuildLink( array(), null, SlotKey::TRUCKS, brand: 'indy' ) )['tail'];
		self::assertSame( 'indy', array_column( $tail, 'value', 'name' )['cbuild[_brand]'] ?? null );
	}

	// Spec: Accessibility. After a Show more the status region says what it added, and nothing where it added none.
	public function test_a_show_more_that_added_nothing_says_nothing(): void {
		$shelf = array(
			'shelf' => array(
				'looks'    => array(),
				'matching' => 0,
			),
		);
		self::assertSame( '', $this->step( $shelf, SlotKey::WHEELS, ( new BuildLink( array(), null, SlotKey::WHEELS ) )->showing( 60 ) )['more']['added'] );
	}

	// Spec (configurator): The deck's width first. The width chosen is the step's first line, and travels with the
	// build where the address has none of its own, as the deck the build holds gives it.
	public function test_the_width_chosen_is_said_and_travels_in_the_form(): void {
		$width = static fn( string $value, string $text, bool $selected ): array => array(
			'value'    => $value,
			'text'     => $text,
			'in_stock' => 1,
			'selected' => $selected,
		);
		$step  = $this->step(
			array(
				'shelf' => array(
					'looks'  => array(),
					'widths' => array( $width( '8in', '8″', false ), $width( '8.25in', '8.25″', true ), $width( '8.5in', '8.5″', false ) ),
				),
			),
			SlotKey::DECK
		);
		self::assertSame( '8.25″', $step['shelf']['width']['chosen'] );
		self::assertSame( '8.25in', array_column( $step['tail'], 'value', 'name' )['cbuild[_width]'] ?? null );
	}

	/**
	 * The deck step's answer, 41 decks offered in two widths, one of them chosen or none.
	 *
	 * @param bool $chosen   Whether 8.25in is chosen.
	 * @param int  $matching How many decks the shelf finds.
	 * @return array<string, mixed>
	 */
	private function deckStep( bool $chosen, int $matching ): array {
		$width = static fn( string $value, bool $selected ): array => array(
			'value'    => $value,
			'text'     => $value,
			'in_stock' => 1,
			'selected' => $selected,
		);
		return $this->step(
			array(
				'shelf' => array(
					'looks'    => array(),
					'offered'  => 41,
					'matching' => $matching,
					'widths'   => array( $width( '8in', false ), $width( '8.25in', $chosen ) ),
				),
			),
			SlotKey::DECK
		);
	}

	// Cowork's 1.1.0 review, F26 (#124): a list that holds nothing has no Sort and no count; the step says why.
	public function test_a_list_that_holds_nothing_has_neither_sort_nor_count(): void {
		$listed = $this->deckStep( true, 41 );
		self::assertSame( array( true, 'Showing 0 of 41' ), array( $listed['shelf']['sort']['shown'], $listed['more']['count'] ) );
		$none = $this->deckStep( true, 0 );
		self::assertSame( array( false, '' ), array( $none['shelf']['sort']['shown'], $none['more']['count'] ), 'nothing listed' );
		self::assertSame( '', $this->step( array( 'shelf' => array( 'matching' => 0 ) ), SlotKey::WHEELS )['more']['count'], 'a step listing parts, none' );
	}

	// Cowork's 1.1.0 review, F24 (#122): the deck step says to start with a width until one is chosen, and Sort, which
	// sits beside the chips out of the step's fieldset, waits for the width as the cards do.
	public function test_the_deck_steps_lead_and_sort_wait_for_the_width(): void {
		$asked = $this->deckStep( false, 41 );
		self::assertSame( array( true, false ), array( $asked['hasLead'], $asked['shelf']['sort']['shown'] ), 'the width asked first' );
		$chosen = $this->deckStep( true, 41 );
		self::assertSame( array( false, true ), array( $chosen['hasLead'], $chosen['shelf']['sort']['shown'] ), 'the width chosen' );
	}

	// Spec (configurator): Tools that grow. Each chip is an input with an ID of its own.
	public function test_each_chip_has_an_id_of_its_step_its_group_and_its_place(): void {
		$chip   = static fn( string $value ): array => array(
			'value' => $value,
			'label' => ucfirst( $value ),
			'count' => 3,
		);
		$shelf  = array(
			'looks'   => array(),
			'offered' => 13,
			'chips'   => array(
				array(
					'name'  => 'brand',
					'label' => 'Brand',
					'chips' => array( $chip( 'bones' ), $chip( 'ricta' ) ),
				),
				array(
					'name'  => 'shape',
					'label' => 'Shape',
					'chips' => array( $chip( 'conical' ) ),
				),
			),
		);
		$groups = $this->step( array( 'shelf' => $shelf ), SlotKey::WHEELS )['shelf']['chips']['groups'];
		self::assertSame( array( 'cbuild-chip-wheels-brand-0', 'cbuild-chip-wheels-brand-1' ), array_column( $groups[0]['inputs'], 'id' ) );
		self::assertSame( array( 'cbuild-chip-wheels-shape-0' ), array_column( $groups[1]['inputs'], 'id' ), 'each group keeps its own chips' );
	}

	/**
	 * @return iterable<string, array{int, bool, bool}>
	 */
	public static function offered(): iterable {
		yield 'twelve looks have their cards alone' => array( 12, false, false );
		yield 'thirteen get Sort and the chips' => array( 13, true, false );
		yield 'forty have no search' => array( 40, true, false );
		yield 'forty-one get one' => array( 41, true, true );
	}

	// Spec (configurator): Tools that grow.
	#[DataProvider( 'offered' )]
	public function test_the_tools_grow_with_the_looks_a_step_offers( int $offered, bool $sorted, bool $searched ): void {
		$shelf = array(
			'looks'    => array(),
			'offered'  => $offered,
			'matching' => $offered,
			'chips'    => array(
				array(
					'name'  => 'brand',
					'label' => 'Brand',
					'chips' => array(
						array(
							'value' => 'bones',
							'label' => 'Bones',
							'count' => 3,
						),
					),
				),
			),
		);
		$tools = $this->step( array( 'shelf' => $shelf ), SlotKey::WHEELS )['shelf'];
		self::assertSame( array( $sorted, $sorted, $searched ), array( $tools['sort']['shown'], $tools['chips']['shown'], $tools['search']['shown'] ) );
	}

	/**
	 * @return iterable<string, array{string, string, string, string}>
	 */
	public static function slots(): iterable {
		yield 'deck' => array( 'deck', 'Choose your deck', 'Search deck', 'No decks match zzz.' );
		yield 'trucks' => array( 'trucks', 'Choose your trucks', 'Search truck set', 'No trucks match zzz.' );
		yield 'wheels' => array( 'wheels', 'Choose your wheels', 'Search wheels', 'No wheels match zzz.' );
		yield 'risers' => array( 'risers', 'Choose your risers', 'Search risers', 'No risers match zzz.' );
		yield 'bearings' => array( 'bearings', 'Choose your bearings', 'Search bearings', 'No bearings match zzz.' );
		yield 'hardware' => array( 'hardware', 'Choose your hardware', 'Search hardware', 'No hardware matches zzz.' );
		yield 'grip' => array( 'grip', 'Choose your grip tape', 'Search grip', 'No grip tape matches zzz.' );
		yield 'a slot of another kind' => array( 'stickers', 'Stickers', 'Search stickers', 'No parts match zzz.' );
	}

	// D-269 and Spec: Search, "When nothing is found". Each step asks, searches and finds nothing in its own words; its
	// search box is named by the step's label as the kit names it, the trucks' "Truck set" here (ALL-D-12, D-3406).
	#[DataProvider( 'slots' )]
	public function test_each_step_asks_and_searches_in_its_own_words( string $slot, string $heading, string $search, string $none ): void {
		$view = $this->view(
			array(
				'shelf' => array(
					'looks' => array(),
					'query' => 'zzz',
				),
			),
			$slot
		);
		self::assertSame( $heading, $view['heading'] );
		self::assertSame( $search, $view['step']['shelf']['search']['label'] );
		self::assertSame( $none, $view['step']['found']['text'] );
	}

	// Spec: Search, "When nothing is found". Parts that match and don't fit are said only after a search.
	public function test_parts_that_match_but_do_not_fit_are_said_only_after_a_search(): void {
		$found = $this->step(
			array(
				'shelf' => array(
					'looks'           => array(),
					'hidden_matching' => 3,
				),
			),
			SlotKey::WHEELS
		)['found'];
		self::assertFalse( $found['shown'] );
		self::assertFalse( $found['why']['shown'] );
	}

	// Spec: A step. The deck step asking its width lists nothing and says nothing is missing; a deck step with no
	// shelf that lists nothing says so.
	public function test_a_deck_step_with_no_shelf_and_nothing_to_list_says_so(): void {
		self::assertTrue( $this->step( array(), SlotKey::DECK )['empty'] );
	}

	/**
	 * An option as the answer has it.
	 *
	 * @param int                         $id       The part's ID.
	 * @param string                      $fit      `fits`, `warn` or `block`.
	 * @param list<array<string, string>> $messages What the rules said.
	 * @return array<string, mixed>
	 */
	private static function option( int $id, string $fit, array $messages = array() ): array {
		return array(
			'id'        => $id,
			'card'      => array( 'name' => 'Part ' . $id ),
			'fit'       => $fit,
			'available' => true,
			'messages'  => $messages,
		);
	}

	/**
	 * The wheels step's cards, by ID, checked against the trucks.
	 *
	 * @param list<array<string, mixed>> $options The options.
	 * @return array<int, array<string, mixed>>
	 */
	private function cards( array $options ): array {
		$answer = array(
			'options' => $options,
			'steps'   => self::steps( array( 'wheels' => array( 'against' => array( 'trucks' ) ) ) ),
		);
		return array_column( $this->step( $answer, SlotKey::WHEELS )['options'], null, 'id' );
	}

	// #81: only the picked deck's card, and only against a width asked, says it is picked in another width.
	public function test_only_the_picked_decks_card_says_the_width_asked_is_not_its_own(): void {
		$sized  = static fn( int $id, string $value, string $text ): array => array(
			'part' => array( 'size' => compact( 'value', 'text' ) ) + self::option( $id, 'fits' ),
			'name' => 'Part ' . $id,
		);
		$width  = static fn( string $value, string $text, bool $selected ): array => array(
			'value'    => $value,
			'text'     => $text,
			'in_stock' => 1,
			'selected' => $selected,
		);
		$notes  = function ( array $widths ) use ( $sized ): array {
			$answer = array(
				'total' => array( 'lines' => array( array( 'slot' => 'deck', 'part' => 102 ) ) ),
				'shelf' => array(
					'looks'  => array( $sized( 102, '8.25in', '8.25″' ), $sized( 103, '8.5in', '8.5″' ) ),
					'widths' => $widths,
				),
			);
			$cards  = $this->step( $answer, SlotKey::DECK, new BuildLink( array( SlotKey::DECK => 102 ), null, SlotKey::DECK ) )['options'];
			return array_map( static fn( array $card ): array => array_column( $card['notes'], 'text' ), array_column( $cards, null, 'id' ) );
		};
		$asked  = $notes( array( $width( '8.25in', '8.25″', false ), $width( '8.5in', '8.5″', true ) ) );
		self::assertSame( array( 'Picked in 8.25″. Not made in 8.5″.' ), $asked[102] );
		self::assertSame( array(), $asked[103], 'a card in the width asked that is not picked says nothing' );
		self::assertSame( array( 102 => array(), 103 => array() ), $notes( array( $width( '8.25in', '8.25″', false ), $width( '8.5in', '8.5″', false ) ) ), 'no width asked, nothing to say' );
	}

	// Spec: A step, P9; Cowork's review, minors 5 and 14. A fitting card names what it was checked against by the
	// slot's label inside a sentence.
	public function test_a_fitting_card_names_the_parts_before_it_by_their_labels(): void {
		self::assertSame( 'Fits your truck set', $this->cards( array( self::option( 301, 'fits' ) ) )[301]['fit'] );
	}

	// Spec: A step. A note the owner's to fix is kept quiet on a card that fits, and said on one that warns.
	public function test_a_card_says_its_notes_but_keeps_an_assumed_spec_quiet_where_it_fits(): void {
		$assumed = array(
			'severity' => 'fits',
			'text'     => 'The usual pattern is taken.',
		);
		$warning = array(
			'severity' => 'warn',
			'text'     => 'The bolts are long.',
		);
		$cards   = $this->cards( array( self::option( 302, 'warn', array( $assumed ) ), self::option( 303, 'fits', array( $assumed, $warning ) ) ) );
		self::assertSame( array( 'The usual pattern is taken.' ), array_column( $cards[302]['notes'], 'text' ), 'it may be the reason' );
		self::assertSame( 'Fits, with a note', $cards[302]['fit'], 'a warning with no short label of its own' );
		self::assertSame( array( 'The bolts are long.' ), array_column( $cards[303]['notes'], 'text' ) );
	}

	// Spec: Risers, "Before the pick". A short label is a warning's; a card that does not fit says so.
	public function test_a_card_that_does_not_fit_says_so_whatever_short_label_it_has(): void {
		$message = array(
			'severity' => 'block',
			'text'     => 'Too big.',
			'short'    => 'Needs ⅛″ risers with your trucks',
		);
		self::assertSame( 'Does not fit', $this->cards( array( self::option( 304, 'block', array( $message ) ) ) )[304]['fit'] );
	}

	// D-279 and D-273: the picked card's sizes follow it as picks of the step, a sold-out size said and not offered,
	// and its brand is said first by its own ID.
	public function test_the_picked_cards_sizes_are_radios_of_their_own_and_a_sold_out_one_cannot_be_picked(): void {
		$sized  = static fn( int $part, string $text, bool $stock, bool $picked ): array => array(
			'part'     => $part,
			'text'     => $text,
			'in_stock' => $stock,
			'picked'   => $picked,
		);
		$answer = array(
			'total' => array( 'lines' => array( array( 'slot' => 'wheels', 'part' => 301 ) ) ),
			'shelf' => array(
				'looks' => array(
					array(
						'part'  => self::option( 301, 'fits' ),
						'name'  => 'Retna',
						'brand' => 'Spitfire',
						'sized' => array( $sized( 301, '52 mm', true, true ), $sized( 305, '54 mm', true, false ), $sized( 306, '56 mm', false, false ) ),
					),
				),
			),
		);
		$card   = $this->step( $answer, SlotKey::WHEELS, new BuildLink( array( SlotKey::WHEELS => 301 ), null, SlotKey::WHEELS ) )['options'][0];
		self::assertSame( 'cbuild-77-301-brand', $card['brandId'] );
		$inputs = $card['sizeGroup']['inputs'];
		self::assertSame( array( 'cbuild-77-301-size-301', 'cbuild-77-301-size-305', 'cbuild-77-301-size-306' ), array_column( $inputs, 'id' ) );
		self::assertSame( array( false, false, true ), array_column( $inputs, 'disabled' ) );
		self::assertSame( array( '52 mm', '54 mm', '56 mm, sold out' ), array_column( $inputs, 'label' ) );
	}

	/**
	 * A saved build's changes as the answer says them.
	 *
	 * @param list<array<string, mixed>> $changes What changed.
	 * @return array<string, mixed>
	 */
	private function reopened( array $changes ): array {
		$state = ( new BuildState( $this->kits, new InMemoryShopSettings(), new FakeLogger(), new FakeMoney(), new \CreativeBranding\SkateboardBuilder\Service\ShopFit() ) )->of( self::KIT, array(), null, State::REVIEW );
		self::assertNotNull( $state );
		$view = array(
			'isStep'    => true,
			'isReview'  => true,
			'isChanges' => false,
		);
		return ChangesView::reopened(
			$view,
			array(
				'changes' => $changes,
				'prices'  => array(),
				'then'    => null,
				'now'     => '$100.00',
				'picks'   => array( SlotKey::DECK => 101 ),
				'first'   => SlotKey::WHEELS,
			),
			$state,
			null
		);
	}

	/**
	 * The 1.6.0 audit's S11-10: a part with no name is said by a sentence of its own for each reason, not by "a part"
	 * put in the named sentence's slot, which a language with gender and agreement cannot word.
	 */
	public function test_a_changed_part_with_no_name_is_said_by_a_sentence_of_its_own(): void {
		$change = static fn( string $reason ): array => array(
			'slot'    => 'wheels',
			'label'   => 'Wheels',
			'was'     => 1,
			'name'    => '',
			'reason'  => $reason,
			'closest' => null,
		);
		$words  = ChangedWords::of(
			array(
				'changes' => array( $change( 'gone' ), $change( 'sold_out' ), $change( 'blocked' ) ),
				'prices'  => array(),
				'then'    => null,
				'now'     => '$100.00',
			)
		);
		self::assertSame(
			array( 'Wheels: the part chosen is no longer in the shop.', 'Wheels: the part chosen is sold out.', 'Wheels: the part chosen no longer fits.' ),
			array_column( $words['changes'], 'text' )
		);
	}

	// A named part says why it changed in a sentence for each reason, as one with no name does.
	public function test_a_changed_part_with_a_name_says_why_for_each_reason(): void {
		$change = static fn( string $reason ): array => array(
			'slot'    => 'wheels',
			'label'   => 'Wheels',
			'was'     => 1,
			'name'    => 'Bones',
			'reason'  => $reason,
			'closest' => null,
		);
		$words  = ChangedWords::of(
			array(
				'changes' => array( $change( 'gone' ), $change( 'sold_out' ), $change( 'blocked' ) ),
				'prices'  => array(),
				'then'    => null,
				'now'     => '$100.00',
			)
		);
		self::assertSame(
			array( 'Wheels: Bones is no longer in the shop.', 'Wheels: Bones is sold out.', 'Wheels: Bones no longer fits.' ),
			array_column( $words['changes'], 'text' )
		);
	}

	// "0 of 0 parts shown" is not said: the step says why it lists nothing (#124). One part is counted as it is.
	/**
	 * The 1.9.0 release audit's COH-B3-5 (D-2344): the Show more button asks for the page after the one the answer
	 * pages the shelf at, at any size the link sends.
	 */
	public function test_show_more_asks_for_the_page_after_the_answers(): void {
		$shelf = array(
			'matching' => 200,
			'more'     => 1,
		);
		foreach ( array( 0, 7, Shelf::SHOWN, 90 ) as $sent ) {
			$link = ( new BuildLink( array(), null, SlotKey::WHEELS ) )->showing( $sent );
			self::assertSame( (string) ( ShelfAnswer::page( $link )->shown + Shelf::SHOWN ), ShowMore::page( $shelf, 30, $link )['value'], (string) $sent );
		}
	}

	public function test_show_more_counts_what_is_shown_only_where_something_matches(): void {
		self::assertSame( '', ShowMore::more( array( 'matching' => 0 ), 0 )['count'] );
		self::assertSame( '1 of 1 part shown', ShowMore::more( array( 'matching' => 1 ), 1 )['count'] );
		self::assertSame( array( false, '', '' ), array_values( array_intersect_key( ShowMore::none(), array_flip( array( 'shown', 'value', 'text' ) ) ) ) );
	}

	// Each of a part's messages is a reason of its own, in order.
	public function test_a_parts_reasons_are_each_of_its_messages(): void {
		self::assertSame(
			array( array( 'text' => 'Too wide.' ), array( 'text' => 'Sold out.' ) ),
			ProblemText::reasons( array( array( 'text' => 'Too wide.' ), array( 'text' => 'Sold out.' ) ) )
		);
	}

	// Spec: A saved build that has changed (D-254). Each changed part is named with why, one with no name in a sentence of its own.
	public function test_a_reopened_build_says_why_each_part_changed_and_its_total_now(): void {
		$change = static fn( string $slot, string $name, string $reason, ?array $closest ): array => array(
			'slot'    => $slot,
			'label'   => ucfirst( $slot ),
			'was'     => 1,
			'name'    => $name,
			'reason'  => $reason,
			'closest' => $closest,
		);
		$view   = $this->reopened(
			array(
				$change( 'wheels', '', 'gone', null ),
				$change(
					'trucks',
					'Indy',
					'blocked',
					array(
						'id'   => 139,
						'name' => 'Thunder',
					)
				),
			)
		);
		self::assertSame( array( 'Wheels: the part chosen is no longer in the shop.', 'Trucks: Indy no longer fits.' ), array_column( $view['changes']['items'], 'text' ) );
		self::assertSame( array( false, true, false, true ), array( $view['changes']['hasKept'], $view['changes']['hasItems'], $view['changes']['hasPrices'], $view['changes']['hasTotals'] ) );
		self::assertSame( 'Total now: $100.00', $view['changes']['totals'] );
		self::assertSame( array( 'Your build has changed', '', 'Changed since you saved it' ), array( $view['changes']['heading'], $view['changes']['keptHead'], $view['changes']['goneHead'] ), 'a saved build reopened keeps nothing by a pick' );
		self::assertSame( array( false, false, true ), array( $view['isStep'], $view['isReview'], $view['isChanges'] ) );

		self::assertFalse( $this->reopened( array() )['changes']['hasItems'], 'a build changed only in price has no items' );
	}

	/**
	 * The guided start's view (#134) at the kit's start, or at the step and picks the link has.
	 *
	 * @param BuildLink                 $link        The address.
	 * @param array<string, mixed>|null $recommended What the guided start recommends, or null where not asked.
	 * @param array<string, mixed>|null $settings    The kit's settings document, or null for none.
	 * @return array<string, mixed>
	 */
	private function guide( BuildLink $link, ?array $recommended = null, ?array $settings = null ): array {
		if ( null !== $settings ) {
			$slots            = KitDocuments::slots();
			$slots['slots'][] = array(
				'key'      => 'stickers',
				'label'    => 'Stickers',
				'required' => false,
				'units'    => 1,
			);
			$kit              = Kit::fromDocuments( $slots, KitDocuments::rules(), KitDocuments::presets(), KitDocuments::assembly(), null, null, array( 'schema_version' => 1 ) + $settings );
			$this->kits->add( self::KIT, $kit, Shop::parts() + array( 'stickers' => array() ) );
		}
		$state = ( new BuildState( $this->kits, new InMemoryShopSettings(), new FakeLogger(), new FakeMoney(), new \CreativeBranding\SkateboardBuilder\Service\ShopFit() ) )->of( self::KIT, $link->picks, null, $link->step );
		self::assertNotNull( $state );
		return GuideView::guide( $state, array( 'currency' => array( 'symbol' => '$' ) ), $link, self::BASE, $recommended );
	}

	/**
	 * A choice of the guided start's questions.
	 *
	 * @return array{value: string, label: string, checked: bool}
	 */
	private static function choice( string $value, string $label, bool $checked ): array {
		return compact( 'value', 'label', 'checked' );
	}

	// #134: Help me choose's questions at the builder's start, as a GET form under cbuild[_guide], each answer the
	// shopper gave checked, "Not sure" checked where they gave none, the budget as typed, and Skip to the page itself.
	public function test_the_guided_starts_questions_are_a_form_with_each_answer_given_checked(): void {
		$link = BuildLink::read(
			array(
				'_guide' => array(
					'shoe'   => '1',
					'style'  => 'park',
					'budget' => '150',
				),
			)
		);
		self::assertSame(
			array(
				'offered' => true,
				'shown'   => true,
				'asked'   => false,
				'summary' => 'Help me choose',
				'intro'   => 'Answer what you know and leave the rest. Each answer is optional.',
				'shoe'    => array(
					'shown'   => true,
					'legend'  => 'Your shoe size (US)',
					'name'    => 'cbuild[_guide][shoe]',
					'choices' => array(
						self::choice( '', 'Not sure', false ),
						self::choice( '0', '6.5 or smaller', false ),
						self::choice( '1', '7 to 8', true ),
						self::choice( '2', '8.5 to 9', false ),
						self::choice( '3', '9.5 and larger', false ),
					),
				),
				'style'   => array(
					'legend'  => 'Where do you skate?',
					'name'    => 'cbuild[_guide][style]',
					'choices' => array(
						self::choice( '', 'Not sure', false ),
						self::choice( 'street', 'Street', false ),
						self::choice( 'park', 'Skatepark', true ),
						self::choice( 'bowl', 'Bowl and transition', false ),
						self::choice( 'cruising', 'Cruising', false ),
					),
				),
				'budget'  => array(
					'label' => 'Your budget ($)',
					'hint'  => 'A whole amount. Leave it empty for any.',
					'name'  => 'cbuild[_guide][budget]',
					'value' => '150',
				),
				'asks'    => array(
					'name'  => 'cbuild[_guide][asked]',
					'value' => '1',
				),
				'submit'  => 'Show builds',
				'skip'    => array(
					'url'  => self::BASE,
					'text' => 'Skip to the builder',
				),
				'heading' => 'Builds for you',
				'reasons' => array(),
				'tiles'   => array(),
				'hasNone' => false,
				'none'    => 'The shop cannot make a build from these answers right now. Leave one blank, or skip to the builder.',
				'width'   => array(
					'shown' => false,
					'url'   => '',
					'text'  => '',
				),
			),
			$this->guide( $link )
		);

		$blank = $this->guide( new BuildLink() );
		self::assertSame( array( true, false, false, false, false ), array_column( $blank['shoe']['choices'], 'checked' ), 'nothing answered is Not sure' );
		self::assertSame( array( true, false, false, false, false ), array_column( $blank['style']['choices'], 'checked' ) );
		self::assertSame( '', $blank['budget']['value'] );
	}

	// #134, D-404: the questions show at the start alone, until a width is pressed, which is the shopper's own answer;
	// builds asked for stay with the width they bring. A kit's Help me choose off, or a plugin's answer, draws none.
	public function test_the_guided_start_shows_at_the_start_until_a_width_is_pressed_and_only_where_it_is_offered(): void {
		$asked = array( 'builds' => array() );
		$width = ( new BuildLink() )->shelved( new \CreativeBranding\SkateboardBuilder\Service\ShelfQuery( '8in' ) );
		$shown = fn( BuildLink $link, ?array $recommended ): array => array_intersect_key( $this->guide( $link, $recommended ), array_flip( array( 'offered', 'shown', 'asked', 'summary' ) ) );

		self::assertSame( array( 'offered' => true, 'shown' => true, 'asked' => false, 'summary' => 'Help me choose' ), $shown( new BuildLink(), null ) );
		self::assertSame( array( 'offered' => true, 'shown' => true, 'asked' => true, 'summary' => 'Change your answers' ), $shown( new BuildLink(), $asked ) );
		self::assertSame( array( 'offered' => true, 'shown' => false, 'asked' => false, 'summary' => 'Help me choose' ), $shown( $width, null ), 'a width pressed' );
		self::assertSame( array( 'offered' => true, 'shown' => true, 'asked' => true, 'summary' => 'Change your answers' ), $shown( $width, $asked ), 'builds asked for, with their width' );
		self::assertFalse( $this->guide( new BuildLink( array( SlotKey::DECK => 101 ), null, SlotKey::DECK ) )['shown'], 'a build begun' );
		self::assertFalse( $this->guide( new BuildLink( array(), null, SlotKey::TRUCKS ) )['shown'], 'another step' );

		$GLOBALS['cbuild_test_filters']['cbuild_help_me_choose'] = static fn( bool $guided, int $kit ): bool => ! ( $guided && self::KIT === $kit );
		self::assertSame( array( 'offered' => false, 'shown' => false, 'asked' => false, 'summary' => 'Change your answers' ), $shown( new BuildLink(), $asked ), 'off' );
	}

	// #134: the builder is at its start on the kit's first step with nothing picked and no ready build.
	public function test_the_builder_is_at_its_start_on_the_first_step_with_nothing_picked_and_no_ready_build(): void {
		$at = function ( BuildLink $link ): bool {
			$state = ( new BuildState( $this->kits, new InMemoryShopSettings(), new FakeLogger(), new FakeMoney(), new \CreativeBranding\SkateboardBuilder\Service\ShopFit() ) )->of( self::KIT, $link->picks, null, $link->step );
			self::assertNotNull( $state );
			return BuildStart::is( $state, $link );
		};
		self::assertTrue( $at( new BuildLink() ) );
		self::assertTrue( $at( new BuildLink( array(), null, SlotKey::DECK ) ) );
		self::assertFalse( $at( new BuildLink( array(), null, SlotKey::TRUCKS ) ), 'another step' );
		self::assertFalse( $at( new BuildLink( array(), null, State::REVIEW ) ), 'the review' );
		self::assertFalse( $at( new BuildLink( array( SlotKey::DECK => 101 ), null, SlotKey::DECK ) ), 'a pick' );
		self::assertFalse( $at( new BuildLink( array(), null, SlotKey::DECK, null, 0 ) ), 'a ready build' );
	}

	// #114, #134: a kit's own width guide asks for a shoe size in its own words, not as US sizes; a kit that hides the
	// guide asks no shoe size.
	public function test_the_shoe_question_follows_the_kits_width_guide(): void {
		$own = $this->guide(
			new BuildLink(),
			null,
			array(
				'width_guide' => array(
					'rows' => array(
						array( 'shoe' => 'EU 38 to 40', 'from' => '7.75', 'to' => '8' ),
						array( 'shoe' => 'EU 41 and up', 'from' => '8.25' ),
					),
				),
			)
		);
		self::assertTrue( $own['shoe']['shown'] );
		self::assertSame( 'Your shoe size', $own['shoe']['legend'] );
		self::assertSame( array( 'Not sure', 'EU 38 to 40', 'EU 41 and up' ), array_column( $own['shoe']['choices'], 'label' ) );

		$hidden = $this->guide( new BuildLink(), null, array( 'width_guide' => array( 'shown' => false ) ) );
		self::assertFalse( $hidden['shoe']['shown'] );
		self::assertSame( array( self::choice( '', 'Not sure', true ) ), $hidden['shoe']['choices'] );
	}

	/**
	 * A build the guided start recommends.
	 *
	 * @param array<string, int> $picks Its picks.
	 * @return array<string, mixed>
	 */
	private static function recommendedBuild( Tier $tier, array $picks, string $total, string $over = '' ): array {
		return array(
			'tier'  => $tier,
			'picks' => $picks,
			'total' => $total,
			'over'  => $over,
			'image' => null,
			'drawn' => false,
		);
	}

	// #134: the builds recommended, each a tile that starts it at the review, and why, a sentence each: the width and
	// the shoe size it is for, the wheels and where they suit, the budget, and how many builds. A width found is a link
	// to build one's own at it.
	public function test_the_builds_recommended_are_tiles_with_why_in_a_sentence_each(): void {
		$guide = $this->guide(
			BuildLink::read( array( '_guide' => array( 'shoe' => '1', 'style' => 'park', 'budget' => '150', 'asked' => '1' ) ) ),
			array(
				'shoe'   => '7 to 8',
				'width'  => Measure::inches( 80000 ),
				'noDeck' => false,
				'wheels' => new Span( Measure::millimetres( 530000 ), Measure::millimetres( 560000 ) ),
				'budget' => 150,
				'over'   => false,
				'builds' => array(
					self::recommendedBuild( Tier::Budget, array( SlotKey::DECK => 101, SlotKey::WHEELS => 301 ), '$140.00' ),
					array( 'tier' => 'mid' ) + self::recommendedBuild( Tier::Mid, array( SlotKey::DECK => 102 ), '$145.00' ),
					self::recommendedBuild( Tier::Premium, array( SlotKey::DECK => 102 ), '$150.00' ),
				),
			)
		);
		self::assertSame(
			array(
				array( 'text' => 'Deck width 8″, for shoe size 7 to 8.' ),
				array( 'text' => "Wheels of 53\u{00A0}mm to 56\u{00A0}mm suit a skatepark." ),
				array( 'text' => 'Every build here is within your budget.' ),
				array( 'text' => '3 builds fit and are in stock.' ),
			),
			$guide['reasons']
		);
		self::assertSame( array( 'Budget build', 'High-end build' ), array_column( $guide['tiles'], 'name' ), 'a build with no tier has no tile' );
		self::assertSame( array( 'The lowest-priced part that fits in each slot.', 'The highest-priced part that fits in each slot.' ), array_column( $guide['tiles'], 'description' ) );
		self::assertSame( array( '$140.00', '$150.00' ), array_column( $guide['tiles'], 'total' ) );
		self::assertSame( array( array(), array() ), array_column( $guide['tiles'], 'notes' ), 'within the budget' );
		self::assertSame(
			array(
				array( 'name' => 'cbuild[deck]', 'value' => '101' ),
				array( 'name' => 'cbuild[wheels]', 'value' => '301' ),
				array( 'name' => 'cbuild[step]', 'value' => 'review' ),
			),
			$guide['tiles'][0]['fields']
		);
		self::assertFalse( $guide['hasNone'] );
		self::assertSame(
			array(
				'shown' => true,
				'url'   => self::BASE . '?' . http_build_query( array( 'cbuild' => array( '_width' => '8in' ) ) ),
				'text'  => 'Build your own at 8″',
			),
			$guide['width']
		);
	}

	// #134: no deck for the shoe size takes any width, said; wheels for no style asked are said as sizes; no build within
	// the budget names the closest, and each build over it says by how much.
	public function test_builds_over_the_budget_say_by_how_much_and_no_deck_for_the_shoe_size_is_said(): void {
		$guide = $this->guide(
			BuildLink::read( array( '_guide' => array( 'shoe' => '3', 'budget' => '100', 'asked' => '1' ) ) ),
			array(
				'shoe'   => '9.5 and larger',
				'width'  => null,
				'noDeck' => true,
				'wheels' => new Span( Measure::millimetres( 530000 ), Measure::millimetres( 560000 ) ),
				'budget' => 100,
				'over'   => true,
				'fit'    => 3,
				'builds' => array( self::recommendedBuild( Tier::Only, array( SlotKey::DECK => 101 ), '$140.00', '$40.00' ) ),
			)
		);
		// F40 (#163): over the budget the closest is shown alone, and the count is of the builds that fit, not of it.
		self::assertSame(
			array(
				array( 'text' => 'No deck for shoe size 9.5 and larger is in stock right now, so the builds take any width.' ),
				array( 'text' => "Wheels of 53\u{00A0}mm to 56\u{00A0}mm." ),
				array( 'text' => 'No build comes within your budget. The closest is $140.00.' ),
				array( 'text' => '3 builds fit and are in stock.' ),
			),
			$guide['reasons']
		);
		self::assertSame( array( 'Suggested build' ), array_column( $guide['tiles'], 'name' ) );
		self::assertSame( array( array( 'text' => 'Over your budget by $40.00.' ) ), $guide['tiles'][0]['notes'] );
		self::assertSame(
			array(
				'shown' => false,
				'url'   => '',
				'text'  => '',
			),
			$guide['width'],
			'no width to build one\'s own at'
		);
	}

	// #134, D-433: answers no build can be made from say so, and a budget that was no amount says it was left out; with
	// no builds there is no budget or count to say, and no width or wheels where none were found.
	public function test_answers_no_build_is_made_from_say_so_and_a_budget_left_out_is_said(): void {
		$guide = $this->guide(
			BuildLink::read( array( '_guide' => array( 'budget' => 'ten', 'asked' => '1' ) ) ),
			array(
				'shoe'   => '',
				'width'  => null,
				'noDeck' => false,
				'wheels' => null,
				'budget' => 100,
				'over'   => false,
				'builds' => array(),
			)
		);
		self::assertSame( array( array( 'text' => 'Your budget was left out: type an amount, such as 150.' ) ), $guide['reasons'] );
		self::assertSame( array(), $guide['tiles'] );
		self::assertTrue( $guide['hasNone'] );
		self::assertFalse( $this->guide( new BuildLink() )['hasNone'], 'nothing asked, nothing to say' );

		// Builds with no budget asked: the count alone.
		$any = $this->guide(
			BuildLink::read( array( '_guide' => array( 'asked' => '1' ) ) ),
			array(
				'shoe'   => '',
				'width'  => null,
				'noDeck' => false,
				'wheels' => null,
				'budget' => null,
				'over'   => false,
				'builds' => array( self::recommendedBuild( Tier::Only, array( SlotKey::DECK => 101 ), '$140.00' ) ),
			)
		);
		self::assertSame( array( array( 'text' => '1 build fits and is in stock.' ) ), $any['reasons'] );

		// Builds with a budget left out: said first, then the count.
		$left = $this->guide(
			BuildLink::read( array( '_guide' => array( 'budget' => 'ten', 'asked' => '1' ) ) ),
			array(
				'shoe'   => '',
				'width'  => null,
				'noDeck' => false,
				'wheels' => null,
				'budget' => null,
				'over'   => false,
				'builds' => array( self::recommendedBuild( Tier::Only, array( SlotKey::DECK => 101 ), '$140.00' ) ),
			)
		);
		self::assertSame( array( array( 'text' => 'Your budget was left out: type an amount, such as 150.' ), array( 'text' => '1 build fits and is in stock.' ) ), $left['reasons'] );
	}

	// #137, D-392, D-409: a card names the ready builds that pick it, by the answer's names for their places, and its
	// rating, short beside its stars and in full for a reader; each where the kit shows it.
	public function test_a_card_names_the_ready_builds_that_pick_it_and_its_rating_where_the_kit_shows_them(): void {
		$rated  = array(
			'presets' => array( 1, 0, 7 ),
			'card'    => array(
				'name'   => 'Part 301',
				'rating' => array(
					'text'    => '4.5 out of 5, 12 reviews',
					'average' => 4.5,
					'count'   => 12,
				),
			),
		) + self::option( 301, 'fits' );
		$answer = array(
			'options' => array( $rated, self::option( 302, 'fits' ) ),
			'presets' => array(
				array( 'at' => 0, 'name' => 'Street' ),
				array( 'at' => 1, 'name' => 'Park' ),
			),
			'steps'   => self::steps(),
		);
		$said   = fn(): array => array_map(
			static fn( array $card ): array => array_intersect_key( $card, array_flip( array( 'pickedFor', 'hasPickedFor', 'rated', 'score', 'hasRating' ) ) ),
			array_column( $this->step( $answer, SlotKey::WHEELS )['options'], null, 'id' )
		);
		$none   = array(
			'pickedFor'    => '',
			'hasPickedFor' => false,
			'rated'        => '',
			'score'        => '',
			'hasRating'    => false,
		);
		self::assertSame(
			array(
				301 => array(
					'pickedFor'    => 'Picked for Park and Street',
					'hasPickedFor' => true,
					'rated'        => '4.5 out of 5, 12 reviews',
					'score'        => '4.5 (12)',
					'hasRating'    => true,
				),
				302 => $none,
			),
			$said(),
			'a place no ready build has is no name'
		);

		$GLOBALS['cbuild_test_filters']['cbuild_card_picks']   = static fn(): bool => false;
		$GLOBALS['cbuild_test_filters']['cbuild_card_ratings'] = static fn(): bool => false;
		self::assertSame( array( 301 => $none, 302 => $none ), $said(), 'the kit shows neither' );
	}

	// #135, D-397: the change panel shows no swap's notice, though the address still holds the swap's Undo.
	public function test_the_change_panel_shows_no_swaps_notice(): void {
		$answer = array(
			'changes' => array(
				'kept'     => array(),
				'changes'  => array(
					array(
						'slot'     => 'wheels',
						'label'    => 'Wheels',
						'name'     => 'Retna',
						'messages' => array(),
						'closest'  => array(),
					),
				),
				'proposed' => array(),
			),
		);
		$link   = new BuildLink( array( SlotKey::DECK => 101, SlotKey::WHEELS => 301 ), null, SlotKey::TRUCKS, undo: array( SlotKey::WHEELS => 302 ) );
		self::assertTrue( $this->view( array(), SlotKey::TRUCKS, $link )['swapped']['shown'], 'a step says the swap' );
		$panel = $this->view( $answer, SlotKey::TRUCKS, $link )['swapped'];
		self::assertFalse( $panel['shown'] );
		self::assertSame( 'Swapped: wheels.', $panel['text'], 'the rest as the step has it' );
	}

	// #136, D-254: what changed in a saved build, in words My builds' compare and the reopened build both say: each new
	// price by its slot, then and now; the reopened build's panel lists the prices' words alone.
	public function test_a_saved_builds_new_prices_are_said_by_slot_then_and_now(): void {
		$reopened = array(
			'changes' => array(),
			'prices'  => array(
				array(
					'slot'  => 'trucks',
					'label' => 'Truck set',
					'part'  => 149,
					'name'  => 'Indy 149',
					'then'  => '$54.00',
					'now'   => '$59.00',
				),
			),
			'then'    => '$184.00',
			'now'     => '$189.00',
		);
		self::assertSame(
			array(
				'changes' => array(),
				'prices'  => array(
					array(
						'slot' => 'trucks',
						'text' => 'Indy 149: $54.00 when you saved, $59.00 now',
					),
				),
				'totals'  => 'Total: $184.00 when you saved, $189.00 now',
			),
			ChangedWords::of( $reopened )
		);
		$state = ( new BuildState( $this->kits, new InMemoryShopSettings(), new FakeLogger(), new FakeMoney(), new \CreativeBranding\SkateboardBuilder\Service\ShopFit() ) )->of( self::KIT, array(), null, State::REVIEW );
		self::assertNotNull( $state );
		$view = ChangesView::reopened(
			array(),
			$reopened + array(
				'picks' => array( SlotKey::DECK => 101 ),
				'first' => SlotKey::TRUCKS,
			),
			$state,
			null
		);
		self::assertSame( array( array( 'text' => 'Indy 149: $54.00 when you saved, $59.00 now' ) ), $view['changes']['prices'] );
		self::assertTrue( $view['changes']['hasPrices'] );
	}

	// Milestone 16 (D-1039, D-1044): Quick Look's Add to cart banner, where the kit offers See it at real size and the
	// build can go to the cart: the add's own words, the kit's name and the total, each plain text for a URL's fragment.
	public function test_quick_looks_banner_is_the_adds_words_the_kits_name_and_the_total_where_the_build_can_go_to_the_cart(): void {
		$banner = function ( ?array $settings, array $answer, ?BuildLink $link = null ): mixed {
			$kit = Kit::fromDocuments( KitDocuments::slots(), KitDocuments::rules(), KitDocuments::presets(), KitDocuments::assembly(), null, null, null === $settings ? null : array( 'schema_version' => 1 ) + $settings );
			$this->kits->add( self::KIT, $kit, Shop::parts() );
			$link ??= new BuildLink( array( SlotKey::DECK => 101 ), null, State::REVIEW );
			$state  = ( new BuildState( $this->kits, new InMemoryShopSettings(), new FakeLogger(), new FakeMoney(), new \CreativeBranding\SkateboardBuilder\Service\ShopFit() ) )->of( self::KIT, $link->picks, null, State::REVIEW );
			self::assertNotNull( $state );
			$view = ( new BuilderView() )->of( $state->at( State::REVIEW ), $answer + array( 'steps' => self::steps() ), $link, self::BASE, $state->kit->slots->keys(), null );
			self::assertIsArray( $view['review'] );
			return $view['review']['banner'];
		};
		// The title as WordPress gives it: entities, a quote among them, and tags.
		$GLOBALS['cbuild_test_titles'] = array( self::KIT => 'Kim&#039;s rock &amp; roll <em>complete</em>' );
		$ready                         = array(
			'ready' => true,
			'total' => array( 'total' => array( 'text' => '$184.00' ) ),
		);
		self::assertSame(
			array(
				'action' => 'Add to cart',
				'title'  => "Kim's rock & roll complete",
				'price'  => '$184.00',
			),
			$banner( array( 'view_3d' => true ), $ready )
		);
		// From Edit build the add saves the cart's build, and says so.
		self::assertSame( 'Save changes', $banner( array( 'view_3d' => true ), $ready, new BuildLink( array( SlotKey::DECK => 101 ), null, State::REVIEW, replace: 'abc123' ) )['action'] ?? null );
		self::assertNull( $banner( array( 'view_3d' => true ), array( 'ready' => false ) + $ready ), 'a build that can not go to the cart has none' );
		self::assertNull(
			$banner(
				array(
					'view_3d' => true,
					'ar'      => false,
				),
				$ready
			),
			'none where the kit offers no AR'
		);
		self::assertNull( $banner( array( 'view_3d' => false ), $ready ), 'none without the 3D view' );
		unset( $GLOBALS['cbuild_test_titles'] );
	}

	// Walkthrough D-4 (D-2771, D-2825): a deck sold from a kit with the deck required and the rest optional is a deck
	// until a part besides it is picked: the picture is "Your deck", the 3D view offers no tricks, and the summary
	// neither offers nor names assembly. With wheels on it, it is a board again.
	public function test_a_deck_alone_is_a_deck_with_no_tricks_and_no_assembly(): void {
		$slots = KitDocuments::slots();
		foreach ( $slots['slots'] as $at => $slot ) {
			$slots['slots'][ $at ]['required'] = 'deck' === $slot['key'];
		}
		$kit = Kit::fromDocuments( $slots, KitDocuments::rules(), KitDocuments::presets(), KitDocuments::assembly(), null, null, array( 'schema_version' => 1, 'view_3d' => true ) );
		$this->kits->add( self::KIT, $kit, Shop::parts() );
		$seen = function ( array $picks ): array {
			$link  = new BuildLink( $picks, null, SlotKey::DECK );
			$state = ( new BuildState( $this->kits, new InMemoryShopSettings(), new FakeLogger(), new FakeMoney(), new \CreativeBranding\SkateboardBuilder\Service\ShopFit() ) )->of( self::KIT, $link->picks, null, SlotKey::DECK );
			self::assertNotNull( $state );
			$lines = array();
			foreach ( $picks as $slot => $part ) {
				$lines[] = array(
					'slot' => $slot,
					'part' => $part,
				);
			}
			$view = ( new BuilderView() )->of( $state, array( 'total' => array( 'lines' => $lines, 'assembly' => true, 'fee' => array( 'amount' => 1500, 'text' => '$15.00' ) ) ), $link, self::BASE, $state->kit->slots->keys(), null );
			$three   = Cast::map( $view['three'] ?? null );
			$summary = Cast::map( $view['summary'] ?? null );
			return array( Cast::map( $view['picture'] ?? null )['heading'] ?? null, $three['tricks'] ?? null, Cast::map( $three['controls'] ?? null )['tricks'] ?? null, Cast::map( $summary['toggle'] ?? null )['shown'] ?? null, $summary['hasAssembly'] ?? null );
		};
		self::assertSame( array( 'Your deck', false, array(), false, false ), $seen( array( 'deck' => 103 ) ), 'the deck alone' );
		self::assertSame( array( 'Your board', true, array( 'ollie', 'kickflip', 'heelflip', 'pop-shove-it', '360-flip' ), true, true ), $seen( array( 'deck' => 103, 'wheels' => 301 ) ), 'with wheels on it' );
	}

	// Milestone 14 (#139, D-497): the view says whether the kit offers the 3D view, the trick buttons only with it, and
	// the canvas's classes, with what a plugin gives the deck picked, as the board's layers have them.
	public function test_the_3d_view_is_offered_by_the_kits_switches_and_its_canvas_takes_the_decks_classes(): void {
		$three = function ( ?array $settings, BuildLink $link ): array {
			$slots = KitDocuments::slots();
			$kit   = Kit::fromDocuments( $slots, KitDocuments::rules(), KitDocuments::presets(), KitDocuments::assembly(), null, null, null === $settings ? null : array( 'schema_version' => 1 ) + $settings );
			$this->kits->add( self::KIT, $kit, Shop::parts() );
			$state = ( new BuildState( $this->kits, new InMemoryShopSettings(), new FakeLogger(), new FakeMoney(), new \CreativeBranding\SkateboardBuilder\Service\ShopFit() ) )->of( self::KIT, $link->picks, null, (string) $link->step );
			self::assertNotNull( $state );
			// The answer's total counts the deck picked, as the route's does.
			$lines = array();
			foreach ( $link->picks as $slot => $part ) {
				$lines[] = array(
					'slot' => $slot,
					'part' => $part,
				);
			}
			$view = ( new BuilderView() )->of( $state, array( 'total' => array( 'lines' => $lines ) ), $link, self::BASE, $state->kit->slots->keys(), null );
			self::assertIsArray( $view['three'] );
			return $view['three'];
		};
		$start = new BuildLink( array(), null, SlotKey::DECK );
		foreach ( array(
			'no settings'    => array( null, false, false ),
			'off'            => array( array( 'view_3d' => false ), false, false ),
			'off, tricks on' => array(
				array(
					'view_3d' => false,
					'tricks'  => true,
				),
				false,
				false,
			),
			'on'             => array( array( 'view_3d' => true ), true, true ),
			'on, tricks off' => array(
				array(
					'view_3d' => true,
					'tricks'  => false,
				),
				true,
				false,
			),
			// From 1.5.0 the place it opens on, as its buttons name it (D-660).
			'on the graphic' => array(
				array(
					'view_3d'       => true,
					'view_3d_opens' => 'graphic',
				),
				true,
				true,
				'graphic',
			),
			// From 1.5.0 the board's view (D-690): the 3D view opens first; both offers View in 3D; the 2D picture none.
			'the 3D view'    => array(
				array(
					'view_3d'    => true,
					'board_view' => '3d',
				),
				true,
				true,
				'reset',
				true,
			),
			'both'           => array(
				array(
					'view_3d'    => true,
					'board_view' => 'both',
				),
				true,
				true,
			),
			'the 2D picture' => array(
				array(
					'view_3d'    => false,
					'board_view' => '2d',
				),
				false,
				false,
			),
			// From 1.6.0 See it at real size (D-909, D-910): offered with the 3D view unless the kit turns it off, and never
			// with the 2D picture, whatever the kit says.
			'3D, AR off'     => array(
				array(
					'view_3d'    => true,
					'board_view' => '3d',
					'ar'         => false,
				),
				true,
				true,
				'reset',
				true,
				false,
			),
			'both, AR off'   => array(
				array(
					'view_3d' => true,
					'ar'      => false,
				),
				true,
				true,
				'reset',
				false,
				false,
			),
			'2D, AR on'      => array(
				array(
					'view_3d'    => false,
					'board_view' => '2d',
					'ar'         => true,
				),
				false,
				false,
			),
		) as $case => $expected ) {
			[ $settings, $shown, $tricks ] = $expected;
			self::assertSame(
				array(
					'shown'  => $shown,
					'first'  => $expected[4] ?? false,
					'tricks' => $tricks,
					'ar'     => $expected[5] ?? $shown,
					'canvas' => 'cbuild-3d__canvas',
					'opens'    => $expected[3] ?? 'reset',
					'veiled'   => false,
					'controls' => array(
						'tricks' => false === ( $settings['tricks'] ?? true ) ? array() : array( 'ollie', 'kickflip', 'heelflip', 'pop-shove-it', '360-flip' ),
						'views'  => array( 'top', 'under', 'side', 'graphic' ),
						'zoom'   => true,
						'pan'    => true,
					),
					'buttons'  => ThreeButtons::of(
						array( 'top', 'under', 'side', 'graphic' ),
						false === ( $settings['tricks'] ?? true ) ? array() : array( 'ollie', 'kickflip', 'heelflip', 'pop-shove-it', '360-flip' )
					),
				),
				$three( $settings, $start ),
				$case
			);
		}
		// 1.8.0 (D-1951): the kit's controls, each its own switch; with every trick off the group is off too.
		$none = $three( array( 'view_3d' => true ) + array_fill_keys( array( 'trick_ollie', 'trick_kickflip', 'trick_heelflip', 'trick_shove_it', 'trick_360_flip' ), false ), $start );
		self::assertFalse( $none['tricks'], 'every trick off' );
		self::assertSame( array(), $none['controls']['tricks'] );
		$some = $three(
			array(
				'view_3d'      => true,
				'trick_ollie'  => false,
				'view_zoom'    => false,
				'view_graphic' => false,
			),
			$start
		);
		self::assertTrue( $some['tricks'], 'some tricks on' );
		self::assertSame(
			array(
				'tricks' => array( 'kickflip', 'heelflip', 'pop-shove-it', '360-flip' ),
				'views'  => array( 'top', 'under', 'side' ),
				'zoom'   => false,
				'pan'    => true,
			),
			$some['controls'],
			'each switch off leaves its control out'
		);
		self::assertSame( array( 'Top', 'Underside', 'Side' ), array_column( $some['buttons']['views'], 'text' ), 'and its button, with words (D-2351)' );
		self::assertSame( array( 'kickflip', 'heelflip', 'pop-shove-it', '360-flip' ), array_column( $some['buttons']['tricks'], 'value' ) );
		$GLOBALS['cbuild_test_filters']['cbuild_part_classes'] = static fn( array $classes, int $part, string $slot ): array => 102 === $part && SlotKey::DECK === $slot ? array( 'is-flagged' ) : $classes;
		self::assertSame( 'cbuild-3d__canvas is-flagged', $three( array( 'view_3d' => true ), new BuildLink( array( SlotKey::DECK => 102 ), null, SlotKey::TRUCKS ) )['canvas'] );
		// The options audit's N2 (M16): a canvas a plugin veils is not shown sharp at real size, so the view says so.
		self::assertTrue( $three( array( 'view_3d' => true ), new BuildLink( array( SlotKey::DECK => 102 ), null, SlotKey::TRUCKS ) )['veiled'] );
		self::assertFalse( $three( array( 'view_3d' => true ), new BuildLink( array( SlotKey::DECK => 101 ), null, SlotKey::TRUCKS ) )['veiled'] );
		self::assertSame( 'cbuild-3d__canvas', $three( array( 'view_3d' => true ), new BuildLink( array( SlotKey::DECK => 101 ), null, SlotKey::TRUCKS ) )['canvas'] );
		// Each part the canvas draws gives its classes, the deck's first, the grip's and the wheels' after (D-584).
		$GLOBALS['cbuild_test_filters']['cbuild_part_classes'] = static fn( array $classes, int $part ): array => array( 102 => array( 'is-flagged' ), 701 => array( 'is-grip' ), 301 => array( 'is-wheel' ) )[ $part ] ?? $classes;
		self::assertSame(
			'cbuild-3d__canvas is-flagged is-grip is-wheel',
			$three(
				array( 'view_3d' => true ),
				new BuildLink(
					array(
						SlotKey::DECK   => 102,
						SlotKey::WHEELS => 301,
						SlotKey::GRIP   => 701,
					),
					null,
					SlotKey::TRUCKS
				)
			)['canvas']
		);
	}

	// TEST-1 (D-2140): the members BuilderView keeps for the previous release's container (D-208) answer as the pieces
	// they moved to.
	public function test_the_members_kept_for_the_previous_release_answer_as_their_pieces(): void {
		$state = ( new BuildState( $this->kits, new InMemoryShopSettings(), new FakeLogger(), new FakeMoney(), new \CreativeBranding\SkateboardBuilder\Service\ShopFit() ) )->of( self::KIT, array(), null, State::REVIEW );
		self::assertNotNull( $state );
		$link     = new BuildLink();
		$answer   = array( 'currency' => array( 'symbol' => '$' ) );
		$reopened = array(
			'changes' => array(
				array(
					'slot'    => 'wheels',
					'label'   => 'Wheels',
					'was'     => 1,
					'name'    => 'Red wheels',
					'reason'  => 'gone',
					'closest' => null,
				),
			),
			'prices'  => array(),
			'then'    => null,
			'now'     => '$100.00',
			'picks'   => array( SlotKey::DECK => 101 ),
			'first'   => SlotKey::WHEELS,
		);
		$view     = array(
			'isStep'    => true,
			'isReview'  => true,
			'isChanges' => false,
		);
		self::assertSame( GuideView::guide( $state, $answer, $link, self::BASE, null ), BuilderView::guide( $state, $answer, $link, self::BASE, null ) );
		self::assertTrue( BuilderView::atStart( $state->at( SlotKey::DECK ), $link ) );
		self::assertFalse( BuilderView::atStart( $state, new BuildLink( array(), null, State::REVIEW ) ) );
		self::assertSame( ChangedWords::of( $reopened ), BuilderView::changedWords( $reopened ) );
		self::assertNotSame( array(), BuilderView::changedWords( $reopened )['changes'] );
		self::assertSame( ChangesView::reopened( $view, $reopened, $state, true ), ( new BuilderView() )->reopened( $view, $reopened, $state, true ) );
		self::assertTrue( ( new BuilderView() )->reopened( $view, $reopened, $state, true )['isChanges'] );
	}

	// The 1.11.0 audit's ALL-D-6 (D-3408): the review, which has no step, gives the step's part every field a step's has,
	// at every depth, so the template binds the same paths.
	public function test_the_reviews_empty_step_has_every_field_a_step_has(): void {
		self::assertSame( self::shape( $this->view( array(), SlotKey::DECK )['step'] ), self::shape( $this->view( array(), 'review' )['step'] ) );
	}

	/**
	 * A view's fields, by key at every depth, a list counted as one: what a template binds.
	 *
	 * @param mixed $view The view, or a value of it.
	 * @return mixed
	 */
	private static function shape( mixed $view ): mixed {
		if ( ! is_array( $view ) ) {
			return 'leaf';
		}
		return array_is_list( $view ) ? array() : array_map( self::shape( ... ), $view );
	}
}
