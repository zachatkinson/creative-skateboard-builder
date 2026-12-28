<?php
/**
 * "Help me pick a width".
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\LinkAdded;
use CreativeBranding\SkateboardBuilder\Front\WidthHelp;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\ShelvedKit;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\WidthHelpView;
use PHPUnit\Framework\TestCase;

/**
 * #381 part 2 (D-3885 to D-3888): under the width question, "Not sure? Help me pick a width" asks by shoe size, by
 * height or "I don't know the size", each a button of the step's GET form, and the server answers with one line why
 * and the width suggested, or the nearest widths in stock where none of it is. The kit's decks come in 8″, 8.25″ and
 * 8.5″, one of each in stock.
 */
final class WidthHelpTest extends TestCase {

	private const int KIT = 77;

	use ShelvedKit;

	/**
	 * The width guide of the view for a link's fields.
	 *
	 * @param array<string, mixed> $sent The fields.
	 * @return array<string, mixed>
	 */
	private function guide( array $sent ): array {
		$guide = $this->shownAt( $sent )['step']['shelf']['width']['guide'] ?? null;
		self::assertIsArray( $guide );
		return $guide;
	}

	/**
	 * A kit with its own settings.
	 *
	 * @param array<string, mixed> $settings The settings, past the version.
	 */
	private function kit( array $settings ): void {
		$this->kits->add( self::KIT, KitDocuments::kit( settings: array( 'schema_version' => 1 ) + $settings ), Shop::parts() );
	}

	public function test_offers_each_shoe_size_each_height_and_i_dont_know_closed_till_asked(): void {
		$closed = $this->guide( array() );
		self::assertSame( 'I don\'t know', $closed['summary'] );
		self::assertFalse( $closed['open'], 'closed at the start (#420)' );
		// Closed, none of it is drawn: its summary is a link to it open (D-4000).
		self::assertSame( WidthHelpView::none(), $closed['help'] );
		self::assertTrue( $closed['ask']['shown'] );
		$guide = $this->guide( array( '_fit' => 'open' ) );
		self::assertTrue( $guide['open'], 'open by its link' );
		self::assertTrue( $guide['ask']['shown'], 'from 1.14.0 "I don\'t know" stays, for focus to come back to (#420)' );
		$help = $guide['help'];
		self::assertSame( 'cbuild[_fit]', $help['name'] );
		self::assertSame( array( 'shoe', 'height' ), array_column( $help['charts'], 'key' ), 'the shoe sizes, then the heights' );
		self::assertSame( 'By shoe size (US)', $help['charts'][0]['legend'] );
		self::assertSame( array( 'shoe-0', 'shoe-1', 'shoe-2', 'shoe-3' ), array_column( $help['charts'][0]['options'], 'value' ) );
		self::assertSame( array( '6.5 or smaller', '7 to 8', '8.5 to 9', '9.5 and larger' ), array_column( $help['charts'][0]['options'], 'text' ) );
		self::assertSame( 'By height', $help['charts'][1]['legend'] );
		self::assertSame( array( 'height-0', 'height-1', 'height-2', 'height-3' ), array_column( $help['charts'][1]['options'], 'value' ) );
		self::assertSame(
			array( "5′3″ (160\u{a0}cm) and under", "5′3″ to 5′8″ (160\u{a0}cm to 173\u{a0}cm)", "5′8″ to 6′ (173\u{a0}cm to 183\u{a0}cm)", "6′ (183\u{a0}cm) and over" ),
			array_column( $help['charts'][1]['options'], 'text' )
		);
		self::assertSame(
			array(
				'value'   => 'common',
				'text'    => 'I don\'t know the size',
				'pressed' => 'false',
			),
			$help['common']
		);
		self::assertSame( array( 'false' ), array_values( array_unique( array_column( array( ...$help['charts'][0]['options'], ...$help['charts'][1]['options'] ), 'pressed' ) ) ) );
		self::assertFalse( $help['said']['shown'] );
		self::assertFalse( $this->guide( array( '_for' => 'gift' ) )['open'], 'from 1.14.0 not opened for a gift (#420)' );
	}

	public function test_a_shoe_size_suggests_its_width_in_stock_with_one_line_why_and_says_it_in_the_status(): void {
		$view  = $this->shownAt( array( '_fit' => 'shoe-2' ) );
		$guide = $view['step']['shelf']['width']['guide'];
		self::assertTrue( $guide['open'], 'open with its answer' );
		self::assertTrue( $view['step']['shelf']['width']['asking'], 'still the width\'s stage' );
		self::assertSame( 'true', $guide['help']['charts'][0]['options'][2]['pressed'] );
		$said = $guide['help']['said'];
		self::assertTrue( $said['shown'] );
		self::assertSame( 'Try 8″: riders with shoe size 8.5 to 9 usually ride 8″ to 8.25″.', $said['text'], 'of 8″ and 8.25″, as near the middle, the narrower' );
		self::assertSame( '', $said['nearest'] );
		self::assertSame( array( '8in' ), array_column( $said['widths'], 'value' ) );
		self::assertSame( array( '1 deck' ), array_column( $said['widths'], 'count' ), 'with its count, as the width\'s own button' );
		self::assertSame( $said['text'], $said['status'] );
		self::assertSame( $said['text'], $view['status'], 'heard in the status region' );
		self::assertStringNotContainsString( '_fit', $view['url'], 'the address shown leaves it behind' );
	}

	public function test_a_height_with_none_in_stock_says_so_and_names_the_nearest_with_their_counts(): void {
		$said = $this->guide( array( '_fit' => 'height-0' ) )['help']['said'];
		self::assertSame( "Riders of 5′3″ (160\u{a0}cm) and under usually ride 7″ to 7.75″, and none is in stock right now.", $said['text'] );
		self::assertSame( 'The nearest widths in stock:', $said['nearest'] );
		self::assertSame( array( '8in' ), array_column( $said['widths'], 'value' ), 'none narrower, so the wider alone' );
		self::assertSame( array( '8″, 1 deck' ), array_column( $said['widths'], 'said' ) );
		self::assertSame( $said['text'] . ' ' . $said['nearest'], $said['status'] );
		self::assertSame( 'Try 8.25″: riders of 6′ (183' . "\u{a0}" . 'cm) and over usually ride 8.25″ and wider.', $this->guide( array( '_fit' => 'height-3' ) )['help']['said']['text'] );
	}

	public function test_i_dont_know_their_size_names_the_kits_common_width(): void {
		self::assertSame( 'Try 8.25″: the shop\'s most common width for adults.', $this->guide( array( '_fit' => 'common' ) )['help']['said']['text'], 'by default, 8.25″' );
		$this->kit( array( 'common_width' => '8.5' ) );
		self::assertSame( array( '8.5in' ), array_column( $this->guide( array( '_fit' => 'common' ) )['help']['said']['widths'], 'value' ), 'the kit\'s own' );
		$this->kit( array( 'common_width' => '9' ) );
		$said = $this->guide( array( '_fit' => 'common' ) )['help']['said'];
		self::assertSame( 'The shop\'s most common width for adults is 9″, and none is in stock right now.', $said['text'] );
		self::assertSame( array( '8.5in' ), array_column( $said['widths'], 'value' ) );
	}

	public function test_with_no_deck_in_stock_each_way_of_asking_says_so_and_offers_no_width(): void {
		$parts                  = Shop::parts();
		$parts[ SlotKey::DECK ] = array_map( static fn( Part $part ): Part => Shop::priced( $part, $part->price, false, 0 ), $parts[ SlotKey::DECK ] );
		$this->stock( $parts );
		$none = 'No deck is in stock in any width right now.';
		foreach (
			array(
				'shoe-2'   => 'Riders with shoe size 8.5 to 9 usually ride 8″ to 8.25″, and none is in stock right now.',
				'height-3' => "Riders of 6′ (183\u{a0}cm) and over usually ride 8.25″ and wider, and none is in stock right now.",
				'common'   => 'The shop\'s most common width for adults is 8.25″, and none is in stock right now.',
			) as $fit => $text
		) {
			$said = $this->guide( array( '_fit' => $fit ) )['help']['said'];
			self::assertSame( array( $text, $none, array() ), array( $said['text'], $said['nearest'], $said['widths'] ), $fit );
		}
	}

	public function test_a_kits_own_shoe_sizes_are_its_rows_and_a_hidden_guide_has_no_help(): void {
		$this->kit( array( 'width_guide' => array( 'rows' => array( array( 'shoe' => 'EU 40 to 42', 'from' => '8.25', 'to' => '8.5' ) ) ) ) );
		$help = $this->guide( array( '_fit' => 'shoe-0' ) )['help'];
		self::assertSame( 'By shoe size', $help['charts'][0]['legend'] );
		self::assertSame( array( 'EU 40 to 42' ), array_column( $help['charts'][0]['options'], 'text' ) );
		self::assertSame( 'Try 8.25″: riders with shoe size EU 40 to 42 usually ride 8.25″ to 8.5″.', $help['said']['text'] );
		self::assertFalse( $this->guide( array( '_fit' => 'shoe-1' ) )['help']['said']['shown'], 'a row the kit has not' );
		$this->kit( array( 'width_guide' => array( 'shown' => false ) ) );
		self::assertSame(
			array(
				'name'   => '',
				'intro'  => '',
				'charts' => array(),
				'common' => array(
					'value'   => '',
					'text'    => '',
					'pressed' => 'false',
				),
				'said'   => array(
					'shown'   => false,
					'text'    => '',
					'nearest' => '',
					'status'  => '',
					'widths'  => array(),
				),
			),
			$this->guide( array( '_fit' => 'shoe-0' ) )['help'],
			'nothing of the help to draw or to read'
		);
	}

	public function test_only_the_helps_own_values_are_read_and_no_link_made_from_it_carries_one(): void {
		foreach ( array( 'common', 'shoe-0', 'shoe-11', 'height-3', 'height-99' ) as $kept ) {
			self::assertSame( $kept, WidthHelp::read( $kept ) );
		}
		foreach ( array( 'shoe-01', 'shoe-100', 'height-', 'Common', 'shoe', ' common', 'common ', 'fit-1', 7, null ) as $refused ) {
			self::assertSame( '', WidthHelp::read( $refused ), (string) var_export( $refused, true ) );
		}
		self::assertFalse( $this->guide( array( '_fit' => 'height-9' ) )['help']['said']['shown'], 'a height past the chart' );
		$link = BuildLink::read( array( '_fit' => 'height-1' ) );
		self::assertSame( 'height-1', LinkAdded::fit( $link ) );
		self::assertSame( 'height-1', $link->query( Shop::kit()->slots )['_fit'] ?? null );
		self::assertSame( '', LinkAdded::fit( $link->at( 'deck' ) ), 'a link made from it' );
		self::assertSame( '', LinkAdded::fit( new \stdClass() ), 'a link of 1.12.0' );
	}
}
