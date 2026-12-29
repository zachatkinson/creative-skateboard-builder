<?php
/**
 * The state route's answer: how many options a step lists at a time, and the filters over them.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Builds;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPartCards;
use CreativeBranding\SkateboardBuilder\Tests\Support\StateAnswerFixture;
use PHPUnit\Framework\TestCase;

/**
 * Spec, Performance: a slot shows 24 options at a time, and card data is loaded only for the options a step shows.
 */
final class StateAnswerListingTest extends TestCase {

	use StateAnswerFixture;

	public function test_a_step_lists_24_parts_and_asks_for_no_more_cards_than_it_lists(): void {
		$this->decks( 30 );
		$answer = $this->answer();

		self::assertSame( range( 1001, 1024 ), self::ids( $answer['options'] ) );
		self::assertSame( 30, $answer['steps'][0]['offered'], 'The step still says how many there are.' );
		self::assertSame( array( range( 1001, 1024 ) ), $this->cards->asked );
	}

	public function test_exactly_24_are_all_listed(): void {
		$this->decks( 24 );
		self::assertSame( range( 1001, 1024 ), self::ids( $this->answer()['options'] ) );
	}

	public function test_parts_the_shop_cannot_supply_come_after_those_it_can_each_in_their_own_order(): void {
		$this->decks( 30, array( 1001, 1003, 1030 ) );
		$answer = $this->answer();

		self::assertSame( array_merge( array( 1002 ), range( 1004, 1026 ) ), self::ids( $answer['options'] ) );

		$this->decks( 6, array( 1001, 1003 ) );
		$few = $this->answer();
		self::assertSame( array( 1002, 1004, 1005, 1006, 1001, 1003 ), self::ids( $few['options'] ) );
		self::assertSame( array( true, true, true, true, false, false ), array_column( $few['options'], 'in_stock' ) );
		self::assertSame( array( true, true, true, true, false, false ), array_column( $few['options'], 'available' ) );
	}

	public function test_the_pick_is_listed_wherever_it_stands_and_once(): void {
		$this->decks( 30 );
		$late = $this->answer( array( SlotKey::DECK => 1029 ), SlotKey::DECK );
		self::assertSame( array_merge( range( 1001, 1024 ), array( 1029 ) ), self::ids( $late['options'] ) );
		self::assertTrue( $late['options'][24]['picked'] );

		$early = $this->answer( array( SlotKey::DECK => 1003 ), SlotKey::DECK );
		self::assertSame( range( 1001, 1024 ), self::ids( $early['options'] ) );

		$edge = $this->answer( array( SlotKey::DECK => 1025 ), SlotKey::DECK );
		self::assertSame( range( 1001, 1025 ), self::ids( $edge['options'] ) );
	}

	public function test_the_hidden_list_stops_at_24_too_and_keeps_a_pick_that_is_hidden(): void {
		$parts  = Shop::parts();
		$trucks = array( Shop::priced( Builds::truck( '149' ), 5400 ) );
		for ( $id = 2001; $id <= 2030; $id++ ) {
			$narrow   = Builds::truck( '139' );
			$trucks[] = Shop::priced( new Part( $id, $narrow->brand, $narrow->specs, 0, true ), 2030 === $id ? 9900 : 5000 );
		}
		$parts[ SlotKey::TRUCKS ] = $trucks;
		$this->kits->add( self::KIT, Shop::kit(), $parts );

		$answer = $this->answer( array( SlotKey::DECK => 103 ), SlotKey::TRUCKS );
		self::assertSame( range( 2001, 2024 ), self::ids( $answer['hidden'] ) );
		// The step's dearest part bounds the room its cards keep, though it is hidden and past the page (D-2781).
		self::assertSame( '$99.00', $answer['dearest'] );
		self::assertSame( 31, $answer['step_parts'], 'every part the step holds, offered and hidden' );
		self::assertSame( 30, self::step( $answer, SlotKey::TRUCKS )['hidden'] );

		$picked = $this->answer(
			array(
				SlotKey::DECK   => 103,
				SlotKey::TRUCKS => 2030,
			),
			SlotKey::TRUCKS
		);
		self::assertSame( array_merge( range( 2001, 2024 ), array( 2030 ) ), self::ids( $picked['hidden'] ) );
	}

	public function test_a_part_whose_product_has_gone_keeps_its_place_with_no_card_and_no_name(): void {
		$this->cards->missing = array( 103, 149 );
		$now                  = Shop::COMPLETE;
		$answer               = $this->answer( $now, SlotKey::DECK );

		self::assertNull( $answer['options'][2]['card'] );
		self::assertSame( 103, $answer['options'][2]['id'] );
		self::assertSame( '', $answer['total']['lines'][0]['name'] );
		self::assertSame( 'Part 302', $answer['total']['lines'][2]['name'] );

		$this->cards->missing = array( 139 );
		$changed              = $this->answer( array( SlotKey::TRUCKS => 139 ) + $now, null, array( SlotKey::DECK => 101 ) + array( SlotKey::TRUCKS => 139 ) + $now );
		self::assertSame( '', $changed['changes']['changes'][0]['name'] );
	}

	/**
	 * A shop whose decks are of two brands, with one of no brand and one whose brand the shop has since deleted.
	 */
	private function branded(): void {
		$parts                  = Shop::parts();
		$deck                   = static fn( string $width, int $id, string $brand ): Part => new Part( $id, $brand, Builds::deck( $width )->specs, 6000, true );
		$parts[ SlotKey::DECK ] = array(
			$deck( '8.5', 111, 'zero' ),
			$deck( '8.0', 112, 'baker' ),
			$deck( '8.25', 113, 'baker' ),
			$deck( '8.25', 114, '' ),
			$deck( '8.0', 115, 'gone' ),
		);
		$this->kits->add( self::KIT, Shop::kit(), $parts );
	}

	// The 1.14.0 rotation's ROT-F-204: a brand the shop has deleted, which has no name, is left out, not shown by its slug.
	public function test_the_filters_list_the_brands_by_name_and_the_sizes_in_order_each_with_its_count(): void {
		$this->branded();
		$answer = $this->answer();

		self::assertSame(
			array(
				array(
					'value'    => 'baker',
					'label'    => 'Baker',
					'count'    => 2,
					'selected' => false,
				),
				array(
					'value'    => 'zero',
					'label'    => 'Zero',
					'count'    => 1,
					'selected' => false,
				),
			),
			$answer['filters']['brands']
		);
		self::assertSame( array( '8in', '8.25in', '8.5in' ), array_column( $answer['filters']['sizes'], 'value' ) );
		self::assertSame( array( array( 'zero', 'baker', 'gone' ) ), $this->cards->brandsAsked, 'Each brand once, and the part with none asks for none.' );
		self::assertSame( array( 0, 1 ), array_keys( $answer['filters']['brands'] ) );
		self::assertSame( array( 0, 1, 2 ), array_keys( $answer['filters']['sizes'] ) );
		self::assertSame( array( '8″', '8.25″', '8.5″' ), array_column( $answer['filters']['sizes'], 'label' ) );
		self::assertSame( array( 2, 2, 1 ), array_column( $answer['filters']['sizes'], 'count' ) );
		self::assertSame( 5, $answer['matching'] );
		self::assertNull( $answer['more'] );
	}

	public function test_a_filter_lists_the_parts_that_match_and_the_filters_still_offer_the_rest(): void {
		$this->branded();

		$baker = $this->answer( array(), null, null, null, new BuildLink( brand: 'baker' ) );
		self::assertSame( array( 112, 113 ), self::ids( $baker['options'] ) );
		self::assertSame( 2, $baker['matching'] );
		self::assertSame( array( true, false ), array_column( $baker['filters']['brands'], 'selected' ) );
		self::assertSame( array( 2, 1 ), array_column( $baker['filters']['brands'], 'count' ), 'The counts are of every part the step offers that a named brand holds.' );
		self::assertSame( 5, $baker['steps'][0]['offered'] );

		$wide = $this->answer( array(), null, null, null, new BuildLink( size: '8.25in' ) );
		self::assertSame( array( 113, 114 ), self::ids( $wide['options'] ) );
		self::assertSame( array( false, true, false ), array_column( $wide['filters']['sizes'], 'selected' ) );

		$both = $this->answer( array(), null, null, null, new BuildLink( brand: 'baker', size: '8.25in' ) );
		self::assertSame( array( 113 ), self::ids( $both['options'] ) );

		$none = $this->answer( array(), null, null, null, new BuildLink( brand: 'zero', size: '8in' ) );
		self::assertSame( array(), $none['options'] );
		self::assertSame( 0, $none['matching'] );
	}

	public function test_the_part_the_step_counts_is_listed_though_a_filter_leaves_it_out(): void {
		$this->branded();
		$answer = $this->answer( array( SlotKey::DECK => 111 ), SlotKey::DECK, null, null, new BuildLink( brand: 'baker' ) );
		self::assertSame( array( 112, 113, 111 ), self::ids( $answer['options'] ) );
		self::assertSame( 2, $answer['matching'] );
	}

	public function test_a_list_of_one_brand_or_one_size_is_no_filter(): void {
		$answer = $this->answer( array( SlotKey::DECK => 103 ), SlotKey::TRUCKS );
		self::assertSame(
			array(
				'brands' => array(),
				'sizes'  => array(),
			),
			$answer['filters'],
			'One truck fits, so there is one brand and one size.'
		);
		self::assertSame( array( array( 'independent' ) ), $this->cards->brandsAsked );
		$wheels = $this->answer( array( SlotKey::DECK => 103, SlotKey::TRUCKS => 149 ), SlotKey::WHEELS );
		self::assertSame( array(), $wheels['filters']['brands'] );
		self::assertNotSame( array(), $wheels['filters']['sizes'] );

		$bearings = $this->answer( self::STREET, SlotKey::BEARINGS );
		self::assertSame(
			array(
				'brands' => array(),
				'sizes'  => array(),
			),
			$bearings['filters']
		);
		$this->cards = new InMemoryPartCards();
		$this->answer();
		self::assertSame( array(), $this->cards->brandsAsked, 'No brand, no question.' );
	}

	public function test_show_more_lists_24_more_each_time_and_says_whether_more_remain(): void {
		$this->decks( 60 );

		$first = $this->answer();
		self::assertCount( 24, $first['options'] );
		self::assertSame( 60, $first['matching'] );
		self::assertSame( 48, $first['more'], 'The number the address carries for the next page.' );

		$second = $this->answer( array(), null, null, null, new BuildLink( shown: 48 ) );
		self::assertSame( range( 1001, 1048 ), self::ids( $second['options'] ) );
		self::assertSame( 72, $second['more'] );

		$last = $this->answer( array(), null, null, null, new BuildLink( shown: 72 ) );
		self::assertCount( 60, $last['options'] );
		self::assertNull( $last['more'] );

		$this->decks( 48 );
		self::assertNull( $this->answer( array(), null, null, null, new BuildLink( shown: 48 ) )['more'], 'Exactly a page leaves none.' );
		self::assertSame( 48, $this->answer()['more'] );
	}

	public function test_the_most_an_address_may_ask_for_is_the_last_page(): void {
		$this->decks( BuildLink::MOST + 30 );
		$near = $this->answer( array(), null, null, null, new BuildLink( shown: BuildLink::MOST - 10 ) );
		self::assertSame( BuildLink::MOST, $near['more'] );
		$most = $this->answer( array(), null, null, null, new BuildLink( shown: BuildLink::MOST ) );
		self::assertCount( BuildLink::MOST, $most['options'] );
		self::assertNull( $most['more'] );
	}
}
