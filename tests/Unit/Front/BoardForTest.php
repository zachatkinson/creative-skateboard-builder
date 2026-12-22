<?php
/**
 * "Who's this board for?" at the deck step's top (#380).
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SizeGuide;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Front\BoardFor;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\ShelfView;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\WidthQuestion;
use CreativeBranding\SkateboardBuilder\Tests\Support\Answers;
use CreativeBranding\SkateboardBuilder\Tests\Support\ShelvedKit;
use PHPUnit\Framework\TestCase;

/**
 * #380: an optional question that changes what is open, never what exists. Each answer is a button of the step's
 * GET form; a width or a deck pressed first is an answer of Skip. The answer travels with the build's link, opens the
 * width guide for a first board or a gift, and the bar says it with Change.
 */
final class BoardForTest extends TestCase {

	private const int KIT = 77;

	private const string BASE = 'https://shop.test/kit/';

	use ShelvedKit;

	/**
	 * The view for a link.
	 *
	 * @param array<string, string> $sent The link's parameters.
	 * @return array<string, mixed>
	 */
	private function view( array $sent ): array {
		$shown = Answers::shelvedBuilder( $this->kits, $this->looks )->show( self::KIT, BuildLink::read( $sent ), self::BASE );
		self::assertNotNull( $shown );
		$view = $shown['view'];
		self::assertIsArray( $view );
		return $view;
	}

	/**
	 * The step's carried field of a key, or null.
	 *
	 * @param array<string, mixed> $view The view.
	 * @param string               $key  The key under the build's parameter.
	 */
	private static function carried( array $view, string $key ): ?string {
		foreach ( $view['step']['tail'] as $field ) {
			if ( 'cbuild[' . $key . ']' === $field['name'] ) {
				return $field['value'];
			}
		}
		return null;
	}

	// #380 (D-3891): the build's lines keep an answer that says who the board is for, never Skip, Ask or anything else.
	public function test_the_lines_keep_only_an_answer_that_says_who_the_board_is_for(): void {
		self::assertSame( 'skate', BoardFor::kept( 'skate' ) );
		self::assertSame( 'first', BoardFor::kept( 'first' ) );
		self::assertSame( 'gift', BoardFor::kept( 'gift' ) );
		foreach ( array( 'skip', 'ask', '', 'Gift', 'someone', null, 1, array( 'gift' ) ) as $sent ) {
			self::assertSame( '', BoardFor::kept( $sent ), (string) wp_json_encode( $sent ) );
		}
	}

	public function test_the_blank_deck_step_asks_who_the_board_is_for_above_the_width_which_it_never_hides(): void {
		$view = $this->view( array() );
		$for  = $view['step']['for'];
		self::assertTrue( $for['shown'] );
		self::assertSame( 'Who\'s this board for?', $for['legend'] );
		self::assertSame( 'cbuild[_for]', $for['name'] );
		self::assertSame( array( 'skate', 'first', 'gift', 'skip' ), array_column( $for['options'], 'value' ) );
		self::assertSame( array( 'Me, I already skate', 'Me, it\'s my first board', 'Someone else, as a gift', 'Skip' ), array_column( $for['options'], 'text' ) );
		self::assertTrue( $view['step']['shelf']['width']['shown'], 'never a gate: the width is asked under it' );
	}

	// A width or a deck pressed passes the question by, with no answer in the address (D-3803).
	public function test_a_width_or_a_deck_pressed_passes_the_question_by_with_no_answer_in_the_address(): void {
		self::assertNull( self::carried( $this->view( array() ), '_for' ), 'the form carries no answer while it asks' );
		self::assertFalse( $this->view( array( '_width' => '8in' ) )['step']['for']['shown'], 'a width chosen' );
		self::assertFalse( $this->view( array( '_width' => 'all' ) )['step']['for']['shown'], 'all widths' );
		$picked = $this->view( array( SlotKey::DECK => '101', 'step' => SlotKey::DECK ) );
		self::assertFalse( $picked['step']['for']['shown'], 'a deck picked' );
		self::assertNull( self::carried( $picked, '_for' ) );
		self::assertStringNotContainsString( '_for', $picked['url'] );
		self::assertFalse( $this->view( array( '_for' => 'skip' ) )['step']['for']['shown'], 'Skip answers it' );
		$asked = $this->view( array( '_for' => 'ask', '_width' => '8in', SlotKey::DECK => '101', 'step' => SlotKey::DECK ) );
		self::assertTrue( $asked['step']['for']['shown'], 'Change asks again, a width and a deck picked' );
		self::assertNull( self::carried( $asked, '_for' ), 'and carries nothing' );
	}

	public function test_an_answer_is_kept_and_the_question_is_not_asked_again(): void {
		$view = $this->view( array( '_for' => 'gift' ) );
		self::assertFalse( $view['step']['for']['shown'] );
		self::assertSame( 'gift', self::carried( $view, '_for' ) );
		$rail = array_column( $view['progress'], 'url', 'key' );
		self::assertStringContainsString( 'cbuild%5B_for%5D=gift', $this->view( array( '_for' => 'gift', SlotKey::DECK => '101' ) )['bar']['back']['url'] . implode( ' ', $rail ), 'the links carry it' );
		self::assertTrue( $this->view( array( '_for' => 'nonsense' ) )['step']['for']['shown'], 'an answer the link cannot hold is none, so the question is asked' );
	}

	public function test_a_first_board_or_a_gift_opens_the_width_guide_and_a_skater_or_skip_leaves_it_closed(): void {
		self::assertFalse( $this->view( array() )['step']['shelf']['width']['guide']['open'] );
		self::assertTrue( $this->view( array( '_for' => 'first' ) )['step']['shelf']['width']['guide']['open'] );
		self::assertTrue( $this->view( array( '_for' => 'gift' ) )['step']['shelf']['width']['guide']['open'] );
		self::assertFalse( $this->view( array( '_for' => 'skate' ) )['step']['shelf']['width']['guide']['open'] );
		self::assertFalse( $this->view( array( '_for' => 'skip' ) )['step']['shelf']['width']['guide']['open'] );
	}

	public function test_the_bar_says_who_it_is_for_with_change_which_keeps_every_pick(): void {
		$bar = $this->view( array( '_for' => 'first', SlotKey::DECK => '101', '_width' => '8in' ) )['bar']['for'];
		self::assertTrue( $bar['shown'] );
		self::assertSame( 'For: first board', $bar['text'] );
		self::assertSame( 'Change', $bar['change'] );
		self::assertSame( 'Change who the board is for', $bar['label'], 'named for a list of links (F7-13)' );
		self::assertStringContainsString( 'cbuild%5Bdeck%5D=101', $bar['url'], 'Change keeps the picks' );
		self::assertStringContainsString( 'cbuild%5B_for%5D=ask', $bar['url'] );
		self::assertStringNotContainsString( '_choose', $bar['url'], 'and asks no deck\'s cards in place of its graphic' );

		parse_str( (string) parse_url( $bar['url'], PHP_URL_QUERY ), $followed );
		self::assertIsArray( $followed['cbuild'] );
		$asked = $this->view( $followed['cbuild'] );
		self::assertSame( SlotKey::DECK, $asked['step']['slot'], 'Change opens the deck step' );
		self::assertTrue( $asked['step']['for']['shown'], 'and asks again, with the deck picked' );

		self::assertSame( 'For: me', $this->view( array( '_for' => 'skate' ) )['bar']['for']['text'] );
		self::assertSame( 'For: a gift', $this->view( array( '_for' => 'gift' ) )['bar']['for']['text'] );
		self::assertFalse( $this->view( array( '_for' => 'skip' ) )['bar']['for']['shown'], 'Skip says nothing in the bar' );
		self::assertFalse( $this->view( array() )['bar']['for']['shown'] );
	}

	// The width guide is shut unless the answer asks it open, on a shelf with widths, where it can open: a default of
	// open would show the guide to every shopper (the release's Infection run, ShelfView.php:62 and WidthQuestion.php:48).
	public function test_the_width_guide_is_shut_by_default_on_a_shelf_it_could_open_on(): void {
		$shelf = array(
			'looks'  => array(),
			'widths' => array(
				array( 'value' => '8in', 'text' => '8″', 'in_stock' => 1, 'selected' => false ),
				array( 'value' => '8.25in', 'text' => '8.25″', 'in_stock' => 1, 'selected' => false ),
			),
		);
		self::assertTrue( WidthQuestion::question( $shelf, 1, SizeGuide::plugins(), '', '', true )[0]['guide']['open'], 'asked, it opens here' );
		self::assertFalse( WidthQuestion::question( $shelf, 1, SizeGuide::plugins() )[0]['guide']['open'], 'the question keeps it shut unless asked' );
		self::assertTrue( ShelfView::shelf( $shelf, SlotKey::DECK, array(), 1, SizeGuide::plugins(), '', '', '', true )['width']['guide']['open'], 'asked, the shelf opens it' );
		self::assertFalse( ShelfView::shelf( $shelf, SlotKey::DECK, array(), 1, SizeGuide::plugins() )['width']['guide']['open'], 'the shelf keeps it shut unless asked' );
	}

	// #380: Help me choose is everyone's, drawn by the answer: a button for a first board or a gift, a text link for a
	// skater, for Skip, for no answer yet and while Change asks again.
	public function test_help_me_choose_is_a_button_for_a_first_board_or_a_gift_and_a_link_for_the_rest(): void {
		self::assertTrue( $this->view( array( '_for' => 'first' ) )['guide']['button'], 'a first board' );
		self::assertTrue( $this->view( array( '_for' => 'gift' ) )['guide']['button'], 'a gift' );
		self::assertFalse( $this->view( array( '_for' => 'skate' ) )['guide']['button'], 'a skater' );
		self::assertFalse( $this->view( array( '_for' => 'skip' ) )['guide']['button'], 'Skip' );
		self::assertFalse( $this->view( array( '_for' => 'ask' ) )['guide']['button'], 'asked again' );
		self::assertFalse( $this->view( array() )['guide']['button'], 'no answer yet' );
		self::assertTrue( $this->view( array( '_for' => 'gift' ) )['guide']['shown'], 'shown for every answer' );
		self::assertTrue( $this->view( array( '_for' => 'skate' ) )['guide']['shown'] );
	}
}
