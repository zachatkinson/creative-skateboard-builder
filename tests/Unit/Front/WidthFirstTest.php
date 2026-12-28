<?php
/**
 * The deck step starts on the width alone, and "I don't know" opens the sizing chart (#420).
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SizeGuide;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Front\BoardFor;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\ForQuestion;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\ShelfView;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\WidthAsked;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\WidthQuestion;
use CreativeBranding\SkateboardBuilder\Tests\Support\Answers;
use CreativeBranding\SkateboardBuilder\Tests\Support\ShelvedKit;
use PHPUnit\Framework\TestCase;

/**
 * #420 (D-4124): "Who's this board for?" is gone. The deck step opens on "What width do you ride?", its widths, All
 * widths and "I don't know", which opens the sizing chart: its table and help, a heading and a Close. A link that still
 * says who the board is for (`cbuild[_for]`, 1.13.0's) is read as one that says nothing.
 */
final class WidthFirstTest extends TestCase {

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

	public function test_the_blank_deck_step_asks_the_width_alone_with_i_dont_know_and_the_chart_closed(): void {
		$view = $this->view( array() );
		self::assertArrayNotHasKey( 'for', $view['step'], 'no "Who\'s this board for?"' );
		self::assertArrayNotHasKey( 'for', $view['bar'], 'and no line in the bar' );
		$width = $view['step']['shelf']['width'];
		self::assertTrue( $width['asking'] );
		self::assertSame( 'What width do you ride?', $width['legend'] );
		$guide = $width['guide'];
		self::assertFalse( $guide['open'], 'no table, no shoe or height buttons' );
		self::assertSame( array(), $guide['rows'] );
		self::assertSame( array(), $guide['help']['charts'] );
		self::assertTrue( $guide['ask']['shown'] );
		self::assertSame( 'I don\'t know', $guide['summary'] );
		self::assertStringContainsString( 'cbuild[_fit]=open', $guide['ask']['url'], 'a link to the chart open, which works with no script (D-4000)' );
		self::assertSame( '', $guide['heading'] );
		self::assertSame(
			array(
				'text' => '',
				'url'  => '',
			),
			$guide['close']
		);
	}

	public function test_i_dont_know_opens_the_chart_with_its_heading_close_table_and_help(): void {
		$guide = $this->view( array( '_fit' => 'open' ) )['step']['shelf']['width']['guide'];
		self::assertTrue( $guide['open'] );
		self::assertSame( 'Help me pick a width', $guide['heading'] );
		self::assertSame( 'Close', $guide['close']['text'] );
		self::assertStringNotContainsString( '_fit', $guide['close']['url'], 'Close goes to the step with the chart closed' );
		self::assertStringContainsString( 'cbuild%5Bstep%5D=deck', $guide['close']['url'] );
		self::assertTrue( $guide['ask']['shown'], 'I don\'t know stays, for focus to come back to' );
		self::assertNotSame( array(), $guide['rows'] );
		self::assertSame( array( 'shoe', 'height' ), array_column( $guide['help']['charts'], 'key' ) );

		$asked = $this->view( array( '_fit' => 'shoe-1' ) )['step']['shelf']['width']['guide'];
		self::assertTrue( $asked['open'], 'a shoe size asked keeps it open, for its answer' );
		self::assertStringNotContainsString( '_fit', $asked['close']['url'] );
	}

	public function test_a_width_chosen_closes_the_chart(): void {
		$guide = $this->view( array( '_fit' => 'open', '_width' => '8in' ) )['step']['shelf']['width']['guide'];
		self::assertFalse( $guide['open'] );
		self::assertSame( '', $guide['close']['url'] );
	}

	// A link from 1.13.0 that says who the board is for is read as one that says nothing: no question, the chart shut,
	// and no link made from it carries the answer on.
	public function test_a_link_that_says_who_the_board_is_for_is_read_as_one_that_says_nothing(): void {
		foreach ( array( 'skate', 'first', 'gift', 'skip', 'ask' ) as $answer ) {
			$view = $this->view( array( '_for' => $answer ) );
			self::assertArrayNotHasKey( 'for', $view['step'], $answer );
			self::assertFalse( $view['step']['shelf']['width']['guide']['open'], $answer . ' opens no chart' );
			self::assertSame( 'What width do you ride?', $view['step']['shelf']['width']['legend'], $answer );
			self::assertFalse( $view['guide']['button'] ?? false, $answer . ': Help me choose is drawn one way' );
			self::assertStringNotContainsString( '_for', (string) wp_json_encode( $view ), $answer . ': no link carries it' );
		}
		self::assertSame( '', BuildLink::read( array( '_for' => 'gift' ) )->boardFor );
		$picked = $this->view( array( '_for' => 'gift', SlotKey::DECK => '101', 'step' => SlotKey::DECK ) );
		self::assertStringNotContainsString( '_for', $picked['url'] );
	}

	// The width guide is shut by default on a shelf with widths, where it could open: a default of open would show the
	// chart to every shopper (the 1.13.0 release's Infection run, ShelfView.php:62 and WidthQuestion.php:48).
	public function test_the_width_guide_is_shut_by_default_on_a_shelf_it_could_open_on(): void {
		$shelf = array(
			'looks'  => array(),
			'widths' => array(
				array( 'value' => '8in', 'text' => '8″', 'in_stock' => 1, 'selected' => false ),
				array( 'value' => '8.25in', 'text' => '8.25″', 'in_stock' => 1, 'selected' => false ),
			),
		);
		self::assertTrue( WidthQuestion::question( $shelf, 1, SizeGuide::plugins(), '', '', true )[0]['guide']['open'], '1.13.0\'s caller, asking it open' );
		self::assertFalse( WidthQuestion::question( $shelf, 1, SizeGuide::plugins() )[0]['guide']['open'] );
		self::assertFalse( ShelfView::shelf( $shelf, SlotKey::DECK, array(), 1, SizeGuide::plugins() )['width']['guide']['open'] );
	}

	// What 1.13.0's code reaches in the request that replaces the files (D-208) answers as for a link that says nothing.
	public function test_what_the_previous_release_reaches_asks_nothing_and_says_nothing(): void {
		$link = BuildLink::read( array( '_for' => 'gift' ) );
		self::assertFalse( ForQuestion::asks( SlotKey::DECK, $link, false ) );
		self::assertFalse( ForQuestion::question( true )['shown'] );
		self::assertSame( array(), ForQuestion::carried( $link ) );
		self::assertFalse( ForQuestion::said( $link, static fn(): string => self::BASE )['shown'] );
		$shelf = array( 'width' => array( 'legend' => 'What width do you ride?' ) );
		self::assertSame( $shelf, WidthAsked::onto( $shelf, 'gift' ) );
		// An order placed on 1.13.0 still says its answer, for the export (D-3958).
		self::assertSame( 'gift', BoardFor::kept( 'gift' ) );
		self::assertSame( '', BoardFor::kept( 'skip' ) );
	}
}
