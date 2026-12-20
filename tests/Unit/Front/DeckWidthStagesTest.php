<?php
/**
 * The deck step's two stages: the width first, alone, then that width's decks (#381).
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Tests\Support\Answers;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\ShelvedKit;
use PHPUnit\Framework\TestCase;

/**
 * #381: stage 1 asks "What width?" alone, a button a width with its count in stock, None in stock disabled, All
 * widths, and a link to search every width; stage 2 lists that width's decks under "Width: 8″ · Change", with the
 * search and the brand chips above them.
 */
final class DeckWidthStagesTest extends TestCase {

	private const int KIT = 77;

	private const string BASE = 'https://shop.test/kit/';

	use ShelvedKit;

	/**
	 * Decks enough for a search and the chips: 45, of three brands, in the three widths.
	 */
	private function manyDecks(): void {
		$parts = Shop::parts();
		$decks = array();
		for ( $at = 0; $at < 45; $at++ ) {
			$model   = $parts[ SlotKey::DECK ][ $at % 3 ];
			$decks[] = new Part( 1000 + $at, array( 'harbour', 'rascals', 'tidal' )[ intdiv( $at, 3 ) % 3 ], $model->specs, 6000, true );
		}
		$parts[ SlotKey::DECK ] = $decks;
		$this->stock( $parts );
	}

	/**
	 * The view's step for a link.
	 *
	 * @param array<string, string> $sent The link's parameters.
	 * @return array<string, mixed>
	 */
	private function step( array $sent ): array {
		$shown = Answers::shelvedBuilder( $this->kits, $this->looks )->show( self::KIT, BuildLink::read( $sent ), self::BASE );
		self::assertNotNull( $shown );
		$step = $shown['view']['step'];
		self::assertIsArray( $step );
		return $step;
	}

	public function test_stage_one_asks_the_width_alone_with_no_search_brand_chips_or_sort(): void {
		$this->manyDecks();
		$shelf = $this->step( array() )['shelf'];
		self::assertTrue( $shelf['width']['asking'] );
		self::assertFalse( $shelf['search']['shown'], 'a search narrows a list, and stage 1 has none' );
		self::assertFalse( $shelf['chips']['shown'], 'nor the brand chips' );
		self::assertFalse( $shelf['sort']['shown'] );

		$cards = $this->step( array( '_width' => '8in' ) )['shelf'];
		self::assertTrue( $cards['search']['shown'], 'stage 2 has them, above its cards' );
		self::assertTrue( $cards['chips']['shown'] );
		self::assertTrue( $cards['sort']['shown'] );
	}

	public function test_all_widths_comes_last_named_as_it_reads_and_every_width_in_stock_is_offered(): void {
		$width = $this->step( array() )['shelf']['width'];
		self::assertSame( array( '8″, 1 deck', 'All widths' ), array( $width['options'][0]['said'], $width['options'][3]['said'] ) );
		self::assertSame( array( false, false, false, false ), array_column( $width['options'], 'disabled' ) );
	}

	public function test_a_width_with_none_in_stock_is_disabled_and_says_so(): void {
		$parts                  = Shop::parts();
		$parts[ SlotKey::DECK ] = array_map( static fn( Part $part ): Part => 102 === $part->id ? Shop::priced( $part, $part->price, false, 0 ) : $part, $parts[ SlotKey::DECK ] );
		$this->stock( $parts );
		$width = $this->step( array() )['shelf']['width'];
		self::assertSame( array( false, true, false, false ), array_column( $width['options'], 'disabled' ) );
		self::assertSame( 'None in stock', $width['options'][1]['count'] );
		self::assertSame( '8.25″, none in stock', $width['options'][1]['said'] );
	}

	public function test_all_widths_lists_every_deck_with_the_widths_above_them(): void {
		$step  = $this->step( array( '_width' => 'all' ) );
		$width = $step['shelf']['width'];
		self::assertFalse( $width['asking'] );
		self::assertSame( 'All widths', $width['chosen'] );
		self::assertSame( array( 'false', 'false', 'false', 'true' ), array_column( $width['options'], 'pressed' ) );
		self::assertSame( array( 101, 102, 103 ), array_column( $step['options'], 'id' ), 'every width\'s decks' );
		self::assertSame( 'all', array_column( $step['tail'], 'value', 'name' )['cbuild[_width]'] ?? null, 'kept as the step moves on' );
		self::assertFalse( $step['hasLead'], 'the width is chosen, so the lead goes' );
	}

	public function test_a_deck_picked_from_all_widths_brings_its_own_width(): void {
		$step  = $this->step(
			array(
				'deck'   => '102',
				'step'   => 'deck',
				'_width' => 'all',
			)
		);
		$width = $step['shelf']['width'];
		self::assertFalse( $width['asking'] );
		self::assertSame( '8.25″', $width['chosen'], 'stage 2\'s summary names the deck\'s width' );
		self::assertSame( array( 102 ), array_column( $step['options'], 'id' ) );
	}

	public function test_stage_one_links_to_a_search_of_every_widths_decks_where_the_step_has_one(): void {
		self::assertFalse( $this->step( array() )['shelf']['width']['search']['shown'], 'a short step has no search to link to' );

		$this->manyDecks();
		$search = $this->step( array() )['shelf']['width']['search'];
		self::assertTrue( $search['shown'] );
		self::assertSame( array( 'Know the deck you want?', 'Search decks' ), array( $search['text'], $search['link'] ) );
		self::assertStringContainsString( 'cbuild%5B_width%5D=all', $search['url'] );
		self::assertStringEndsWith( '#cbuild-search', $search['url'] );
		self::assertFalse( $this->step( array( '_width' => 'all' ) )['shelf']['width']['search']['shown'], 'stage 2 has the field itself' );
		self::assertTrue( $this->step( array( '_width' => 'all' ) )['shelf']['search']['shown'] );
	}

	public function test_a_deck_link_opens_at_the_cards_of_its_width(): void {
		$width = $this->step(
			array(
				'deck' => '103',
				'step' => 'deck',
			)
		)['shelf']['width'];
		self::assertFalse( $width['asking'] );
		self::assertSame( '8.5″', $width['chosen'] );
	}
}
