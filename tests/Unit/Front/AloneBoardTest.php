<?php
/**
 * Deck-alone mode for one variable deck, opened from its page with no width chosen.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Front\AloneBoard;
use CreativeBranding\SkateboardBuilder\Front\BuilderView;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\DeckStepLink;
use CreativeBranding\SkateboardBuilder\Front\Builder;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Port\LookFact;
use CreativeBranding\SkateboardBuilder\Tests\Support\Answers;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Builds;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPartCards;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryShopSettings;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\VanishingKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\ShelvedKit;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The M25 walkthrough's W1 (D-4247): the link a variable deck's page gives with no width chosen names the product,
 * `cbuild[_board]`; in deck-alone mode the deck step asks that product's widths alone, and a width chosen picks its deck
 * at that width. Decks 101 (8.0) and 103 (8.5) are one product, 900; 102 (8.25) is another.
 */
final class AloneBoardTest extends TestCase {

	private const int KIT = 77;

	private const string BASE = 'https://shop.test/kit/';

	use ShelvedKit;

	/**
	 * Decks 101 and 103 as one product's look, 900.
	 */
	private function board(): void {
		foreach ( array( 101, 103 ) as $part ) {
			$this->looks->facts[ $part ] = new LookFact( 900, 5, 0, 'Blank', array(), array(), false, 0, 0 );
		}
	}

	/**
	 * The view at the deck step in the mode for product 900, with the fields given.
	 *
	 * @param array<string, string> $sent More fields.
	 * @return array<string, mixed>
	 */
	private function at( array $sent = array() ): array {
		return $this->shownAt(
			$sent + array(
				'step'   => 'deck',
				'_alone' => '1',
				'_board' => '900',
			)
		);
	}

	/**
	 * The hidden fields of the step's form, by name.
	 *
	 * @param array<string, mixed> $view The view.
	 * @return array<string, string>
	 */
	private static function tail( array $view ): array {
		return array_column( $view['step']['tail'], 'value', 'name' );
	}

	public function test_the_deck_step_asks_the_products_own_widths_in_the_mode(): void {
		$this->board();
		$view  = $this->at();
		$width = $view['step']['shelf']['width'];
		self::assertTrue( $width['asking'] );
		self::assertSame( array( '8in', '8.5in' ), array_column( $width['options'], 'value' ), 'not the kit\'s 8.25, nor All widths' );
		self::assertSame( array( '8″', '8.5″' ), array_column( $width['options'], 'text' ) );
		self::assertSame( array( '', '' ), array_column( $width['options'], 'count' ), 'one deck, so no count' );
		self::assertSame( array( '8″', '8.5″' ), array_column( $width['options'], 'said' ) );
		self::assertSame( array( false, false ), array_column( $width['options'], 'disabled' ) );
		self::assertSame( array( 'false', 'false' ), array_column( $width['options'], 'pressed' ), 'none asked yet' );
		self::assertSame(
			array(
				'shown' => false,
				'text'  => '',
				'link'  => '',
				'url'   => '',
			),
			$width['search'],
			'no way to every deck'
		);
		self::assertSame( '900', self::tail( $view )['cbuild[_board]'] ?? null, 'the step\'s form keeps the product' );
		self::assertSame( '1', self::tail( $view )['cbuild[_alone]'] ?? null );
		self::assertSame( array( 'deck' ), array_column( $view['progress'], 'key' ), 'the deck step alone' );
		self::assertTrue( $view['alone']['on'] );
		self::assertSame( 'Add artwork to this board', $view['bar']['next']['text'], 'no Next to the trucks' );
		self::assertStringContainsString( 'cbuild%5B_board%5D=900', $view['url'], 'the link shown keeps it' );
		// #446 (D-4292): the step names the deck, by the shelf's name for the product, and asks its width alone.
		self::assertSame( 'Choose a width for Blank', $view['heading'] );
		self::assertSame( 'Choose a width for Blank', $view['title'] );
		self::assertSame( '', $view['count'], 'no step count' );
		self::assertSame( '', $view['step']['lead'], 'no lead of later steps' );
		self::assertFalse( $view['step']['hasLead'] );
		self::assertSame( 'Your deck', $view['picture']['heading'] );
		self::assertSame( 'Blank', $view['picture']['empty'], 'the board\'s place names the deck' );
	}

	public function test_a_width_chosen_picks_the_products_deck_at_it(): void {
		$this->board();
		$view = $this->at( array( '_width' => '8.5in' ) );
		self::assertStringContainsString( 'cbuild%5Bdeck%5D=103', $view['url'] );
		self::assertSame( '8.5in', $view['step']['shelf']['width']['options'][2]['value'] ?? null, 'a deck picked: the kit\'s question, its Change' );
		$view = $this->at( array( '_width' => '8in' ) );
		self::assertStringContainsString( 'cbuild%5Bdeck%5D=101', $view['url'] );
	}

	public function test_a_width_the_product_is_not_made_in_is_asked_again(): void {
		$this->board();
		$view = $this->at( array( '_width' => '8.25in' ) );
		self::assertStringNotContainsString( 'cbuild%5Bdeck%5D', $view['url'], 'not the other product\'s 8.25' );
		self::assertStringNotContainsString( '_width', $view['url'] );
		self::assertTrue( $view['step']['shelf']['width']['asking'] );
		self::assertSame( array( '8in', '8.5in' ), array_column( $view['step']['shelf']['width']['options'], 'value' ) );
	}

	public function test_a_width_the_product_has_none_in_stock_at_is_not_pressable_nor_picked(): void {
		$options = $this->soldOut( array( 2 => 7000 ) );
		self::assertSame( array( '8in', '8.5in' ), array_column( $options, 'value' ) );
		self::assertSame( array( '', 'None in stock' ), array_column( $options, 'count' ) );
		self::assertSame( array( '8″', '8.5″, none in stock' ), array_column( $options, 'said' ) );
		self::assertSame( array( false, true ), array_column( $options, 'disabled' ) );
		self::assertStringNotContainsString( 'cbuild%5Bdeck%5D', $this->at( array( '_width' => '8.5in' ) )['url'] );
	}

	public function test_a_product_sold_out_in_every_width_is_asked_with_each_not_pressable(): void {
		$options = $this->soldOut( array( 0 => 6000, 2 => 7000 ) );
		self::assertSame( array( '8in', '8.5in' ), array_column( $options, 'value' ), 'its look folded with the sold out, its widths still its own' );
		self::assertSame( array( true, true ), array_column( $options, 'disabled' ) );
	}

	public function test_a_width_is_pressable_where_any_of_the_products_decks_in_it_is_in_stock(): void {
		$parts                     = Shop::parts();
		$parts[ SlotKey::DECK ][]  = Shop::priced( Builds::deck( '8.5', 104 ), 7000, false );
		$this->stock( $parts );
		$this->board();
		$this->looks->facts[104] = $this->looks->facts[103];
		self::assertSame( array( false, false ), array_column( $this->at()['step']['shelf']['width']['options'], 'disabled' ), '103 in stock, 104 not' );
	}

	public function test_out_of_the_mode_or_at_another_step_the_product_changes_nothing(): void {
		$this->board();
		$view = $this->shownAt(
			array(
				'step'   => 'deck',
				'_board' => '900',
			)
		);
		self::assertSame( array( '8in', '8.25in', '8.5in', 'all' ), array_column( $view['step']['shelf']['width']['options'], 'value' ) );
		self::assertArrayNotHasKey( 'cbuild[_board]', self::tail( $view ) );
		$view = $this->shownAt(
			array(
				'step'   => 'deck',
				'_alone' => '1',
				'_board' => '900',
				'_width' => '8.25in',
				'deck'   => '102',
			)
		);
		self::assertStringContainsString( 'cbuild%5Bdeck%5D=102', $view['url'], 'a deck picked stays' );
		self::assertSame( '900', self::tail( $view )['cbuild[_board]'] ?? null );
		self::assertArrayNotHasKey( 'cbuild[_board]', self::tail( $this->at( array_map( 'strval', Shop::STREET ) + array( 'step' => 'review' ) ) ), 'the review has no step\'s form' );
	}

	// The 1.15.0 audit's X-3 (D-4256): a product with no deck on the kit's shelf, removed since or a crafted link, left
	// the question with no width and search hidden, and a width chosen was cleared: no way on. It is no product.
	public function test_a_product_with_no_deck_on_the_kits_shelf_is_as_none(): void {
		$view = $this->at();
		self::assertSame( array( '8in', '8.25in', '8.5in', 'all' ), array_column( $view['step']['shelf']['width']['options'], 'value' ), 'the kit\'s widths' );
		self::assertArrayNotHasKey( 'cbuild[_board]', self::tail( $view ), 'the form leaves it behind' );
		self::assertStringNotContainsString( '_board', $view['url'] );
		$view = $this->at( array( '_width' => '8.5in' ) );
		self::assertFalse( $view['step']['shelf']['width']['asking'], 'the width chosen kept, its decks listed' );
		self::assertStringContainsString( 'cbuild%5B_width%5D=8.5in', $view['url'] );
	}

	public function test_a_builder_with_no_shelf_asks_as_before(): void {
		$this->board();
		$settings = new InMemoryShopSettings();
		$cards    = new InMemoryPartCards();
		$builder  = new Builder( Answers::buildState( $this->kits, $settings ), Answers::state( $this->kits, $cards )->withShelf( Answers::shelf( $this->looks, $cards, $settings ) ), new BuilderView() );
		$link     = BuildLink::read(
			array(
				'step'   => 'deck',
				'_alone' => '1',
				'_board' => '900',
				'_width' => '8.5in',
			)
		);
		$shown    = $builder->show( self::KIT, $link, self::BASE );
		self::assertNotNull( $shown );
		self::assertStringNotContainsString( 'cbuild%5Bdeck%5D', $shown['view']['url'] );
		self::assertSame( array( '8in', '8.25in', '8.5in', 'all' ), array_column( $shown['view']['step']['shelf']['width']['options'], 'value' ) );
	}

	// TEST-1 (D-2140): a kit gone between the build's first reading and its reading with the product's deck picked shows
	// nothing, as a kit the shop does not have.
	public function test_a_kit_gone_while_the_products_deck_is_picked_shows_nothing(): void {
		$this->board();
		$link     = BuildLink::read(
			array(
				'step'   => 'deck',
				'_alone' => '1',
				'_board' => '900',
				'_width' => '8.5in',
			)
		);
		$builder  = function ( VanishingKits $kits ): Builder {
			$settings = new InMemoryShopSettings();
			$cards    = new InMemoryPartCards();
			$shelf    = Answers::shelf( $this->looks, $cards, $settings );
			return ( new Builder( Answers::buildState( $kits, $settings ), Answers::state( $this->kits, $cards )->withShelf( $shelf ), new BuilderView() ) )->withShelf( $shelf );
		};
		$count = new VanishingKits( $this->kits );
		Answers::buildState( $count )->of( self::KIT, $link->picks, $link->was, $link->step, $link->assembly, $link->none );
		self::assertNotNull( $builder( new VanishingKits( $this->kits, PHP_INT_MAX ) )->show( self::KIT, $link, self::BASE ), 'with the kit there, it is picked' );
		self::assertNull( $builder( new VanishingKits( $this->kits, $count->read ) )->show( self::KIT, $link, self::BASE ) );
	}

	public function test_the_link_carries_the_product_as_text_and_only_in_the_mode(): void {
		$link = new BuildLink( step: SlotKey::DECK, alone: true, board: 900 );
		self::assertSame( '900', $link->query( Shop::kit()->slots )['_board'] ?? null );
		self::assertSame( 900, AloneBoard::of( $link->at( SlotKey::DECK ) ), 'a link made from it keeps it' );
		self::assertSame( 900, AloneBoard::of( DeckStepLink::of( $link, '', 0 ) ), 'so does the deck step\'s' );
		self::assertArrayNotHasKey( '_board', $link->shared()->query( Shop::kit()->slots ), 'not the shared link' );
		self::assertArrayNotHasKey( '_board', ( new BuildLink() )->query( Shop::kit()->slots ) );
		self::assertSame( 0, AloneBoard::of( new BuildLink( board: 900 ) ), 'out of the mode, none' );
		self::assertSame( 0, AloneBoard::of( (object) array( 'alone' => true ) ), 'the previous release\'s link has none' );
		self::assertSame( 900, BuildLink::read( array( '_board' => '900' ) )->board );
	}

	// The 1.15.0 audit's P-1 (D-4260): the mode wrote each width's button again after the kit's question had, its words
	// and its rule, and read a deck in stock at a width twice; and P-2 (D-4259): it read a shelf's cards, in stock then
	// sold out, as `NamedParts::looks()` and `NewWidth` did too.
	public function test_a_widths_button_and_a_shelfs_cards_each_have_one_home(): void {
		$alone = SourceCode::code( 'src/Front/AloneBoard.php' );
		foreach ( array( 'None in stock', 'none in stock', "'disabled'", "'said'" ) as $own ) {
			self::assertStringNotContainsString( $own, $alone, 'WidthButton words it' );
		}
		foreach ( array( 'None in stock', 'none in stock', '0 === $stock' ) as $own ) {
			self::assertStringNotContainsString( $own, SourceCode::code( 'src/Front/BuilderView/WidthQuestion.php' ), 'WidthButton words it' );
		}
		self::assertSame( 1, substr_count( $alone, '->inStock' ), 'a deck in stock at a width, read once' );
		foreach ( array( 'src/Front/AloneBoard.php', 'src/Front/NewWidth.php' ) as $file ) {
			self::assertStringNotContainsString( '->listing->soldOut', SourceCode::code( $file ), $file . ' reads NamedParts::looks()' );
		}
	}

	/**
	 * The width question's options in the mode, with the shop's decks at the indexes given sold out at their prices.
	 *
	 * @param array<int, int> $sold Each deck's index in the shop's list, and its price in cents.
	 * @return list<array<string, mixed>>
	 */
	private function soldOut( array $sold ): array {
		$parts = Shop::parts();
		foreach ( $sold as $index => $price ) {
			$parts[ SlotKey::DECK ][ $index ] = Shop::priced( $parts[ SlotKey::DECK ][ $index ], $price, false );
		}
		$this->stock( $parts );
		$this->board();
		return $this->at()['step']['shelf']['width']['options'];
	}
}
