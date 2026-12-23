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
use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedBuild;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Tests\Support\Answers;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemorySavedBuilds;
use CreativeBranding\SkateboardBuilder\Tests\Support\ShelvedKit;
use DateTimeImmutable;
use DateTimeZone;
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

	// #381: Change on the width, with a deck picked, says the deck will be cleared and the later picks checked again
	// for fit, in the folded question it opens; with no deck picked, it says nothing.
	public function test_change_with_a_deck_picked_says_the_deck_is_cleared_and_the_later_picks_checked_again(): void {
		$picked = $this->step(
			array(
				'deck'   => '103',
				'trucks' => '149',
				'step'   => 'deck',
			)
		)['shelf']['width'];
		self::assertFalse( $picked['asking'] );
		self::assertSame( 'A new width clears a deck not made in it, and checks your other parts again.', $picked['clears'] );

		self::assertSame( '', $this->step( array( '_width' => '8in' ) )['shelf']['width']['clears'], 'a width with no deck picked' );
		self::assertSame( '', $this->step( array() )['shelf']['width']['clears'], 'the width still asked' );
	}

	// The M23 walkthrough's W7: a gift was asked "What width do you ride?". The question is the rider's, worded by who the
	// board is for, as "I don't know the size" is (F11, D-4036).
	public function test_the_width_question_asks_what_width_they_ride_for_a_gift(): void {
		self::assertSame( 'What width do they ride?', $this->step( array( '_for' => 'gift' ) )['shelf']['width']['legend'] );
		foreach ( array( 'skate', 'skip', '' ) as $for ) {
			self::assertSame( 'What width do you ride?', $this->step( array( '_for' => $for ) )['shelf']['width']['legend'], $for );
		}
		self::assertSame( 'Width', $this->step( array( '_for' => 'gift', '_width' => '8in' ) )['shelf']['width']['legend'], 'once chosen, the width\'s line' );
	}

	// #407, from Cowork's 1.13.0 review: "Me, it's my first board" was asked "What width do you ride?", of someone who does
	// not ride yet. A first board's question asks which width suits them, as shops' size guides ask (D-4091).
	public function test_the_width_question_asks_which_width_suits_a_first_board(): void {
		self::assertSame( 'Which width suits you?', $this->step( array( '_for' => 'first' ) )['shelf']['width']['legend'] );
		self::assertSame( 'Width', $this->step( array( '_for' => 'first', '_width' => '8in' ) )['shelf']['width']['legend'], 'once chosen, the width\'s line' );
	}

	// #381: "A deck link, a preset, a saved build and Edit build open at stage 2 with their deck's width" (spec review
	// minor 10): each way in that brings a deck lists that deck's width at its cards, the question folded.
	public function test_a_preset_a_saved_build_and_edit_build_open_at_the_cards_of_their_decks_width(): void {
		$this->kits->add(
			self::KIT,
			Shop::kit(
				presets: array(
					array(
						'name'  => 'Street',
						'picks' => array(
							SlotKey::DECK     => 103,
							SlotKey::TRUCKS   => 149,
							SlotKey::WHEELS   => 302,
							SlotKey::BEARINGS => 501,
							SlotKey::HARDWARE => 601,
							SlotKey::GRIP     => 701,
						),
					),
				)
			),
			Shop::parts()
		);
		$preset = $this->step(
			array(
				'deck'   => '103',
				'preset' => '0',
				'step'   => 'deck',
			)
		)['shelf']['width'];
		self::assertSame( array( false, '8.5″' ), array( $preset['asking'], $preset['chosen'] ), 'a preset' );

		$edit = $this->step(
			array(
				'deck'     => '102',
				'_replace' => '0b9c4f6e-58a1-4d0e-9d57-3c1f2a6b7e10',
				'_cart'    => '1',
				'step'     => 'deck',
			)
		)['shelf']['width'];
		self::assertSame( array( false, '8.25″' ), array( $edit['asking'], $edit['chosen'] ), 'Edit build' );

		$store = new InMemorySavedBuilds();
		$saved = Answers::savedBuilds( $store, $this->kits, null );
		$at    = new DateTimeImmutable( '2026-11-02', new DateTimeZone( 'UTC' ) );
		$store->put( new SavedBuild( 'b', 7, self::KIT, array( SlotKey::DECK => 101 ), true, 'Mine', $at, $at ) );
		try {
			$GLOBALS['cbuild_test_user'] = 7;
			$shown                       = Answers::shelvedBuilder( $this->kits, $this->looks )->withSaved( null, $saved )->show(
				self::KIT,
				BuildLink::read(
					array(
						'deck'  => '101',
						'saved' => 'b',
						'step'  => 'deck',
					)
				),
				self::BASE
			);
		} finally {
			unset( $GLOBALS['cbuild_test_user'] );
		}
		self::assertNotNull( $shown );
		$width = $shown['view']['step']['shelf']['width'];
		self::assertSame( array( false, '8″' ), array( $width['asking'], $width['chosen'] ), 'a saved build' );
	}
}
