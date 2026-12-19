<?php
/**
 * The state route's answer: the review step and the shelf of cards a step lists.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Port\LookFact;
use CreativeBranding\SkateboardBuilder\Service\ShelfQuery;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Builds;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\StateAnswerFixture;
use PHPUnit\Framework\TestCase;

/**
 * Spec, The shelf: a step's cards with their sizes and choices, and the pages that follow.
 */
final class StateAnswerShelfTest extends TestCase {

	use StateAnswerFixture;

	/**
	 * The wheels' shelf, the 8.5 deck and 149 trucks picked, with these looks, and its cards by key.
	 *
	 * @param array<int, LookFact> $looks Looks by part, beside the usual.
	 * @return array{array<string, mixed>, array<mixed>}
	 */
	private function wheelLooks( array $looks ): array {
		$shelf = $this->shelf( array( SlotKey::DECK => 103, SlotKey::TRUCKS => 149 ), SlotKey::WHEELS, null, $looks );
		self::assertNotNull( $shelf );
		return array( $shelf, array_column( $shelf['looks'], null, 'key' ) );
	}

	public function test_the_review_is_a_step_that_lists_no_options_and_keeps_the_build(): void {
		$answer = $this->answer( self::STREET, BuildLink::REVIEW );
		self::assertSame( 'review', $answer['step'] );
		self::assertSame( array(), $answer['options'] );
		self::assertSame( array(), $answer['hidden'] );
		self::assertSame( 0, $answer['matching'] );
		self::assertNull( $answer['more'] );
		self::assertSame(
			array(
				'brands' => array(),
				'sizes'  => array(),
			),
			$answer['filters']
		);
		self::assertTrue( $answer['ready'] );
		self::assertCount( 6, $answer['total']['lines'] );
		self::assertCount( 6, $answer['picture']['items'] );
	}

	public function test_an_answer_without_the_shelf_says_null_as_an_earlier_releases_container_builds_it(): void {
		self::assertNull( $this->answer( array(), SlotKey::WHEELS )['shelf'] );
	}

	public function test_the_shelf_lists_a_step_as_cards_with_their_part_sizes_and_choices(): void {
		$looks = array(
			301 => new LookFact( 30, 5, 0, 'Retna', array( 'pa_colour' => array( 'mint' ) ), array( 'pa_colour' => array( 'mint' => 'Mint' ) ), false, 0, 0 ),
			302 => new LookFact( 30, 5, 0, 'Retna', array( 'pa_colour' => array( 'black' ) ), array( 'pa_colour' => array( 'black' => 'Black' ) ), false, 0, 0 ),
		);
		list( $shelf, $cards ) = $this->wheelLooks( $looks );
		self::assertArrayHasKey( '30:5:0', $cards, 'two wheels on one photo, one card' );
		$card = $cards['30:5:0'];
		self::assertSame( 30, $card['product'] );
		self::assertContains( $card['part']['id'], array( 301, 302 ) );
		self::assertSame( array( 'id', 'brand', 'size', 'delta', 'fit', 'in_stock', 'available', 'quantity', 'picked', 'recommended', 'messages', 'card', 'board', 'presets' ), array_keys( $card['part'] ), 'the part as an option carries it' );
		self::assertSame(
			array(
				array(
					'value' => '52mm',
					'text'  => "52\u{a0}mm",
				),
				array(
					'value' => '54mm',
					'text'  => "54\u{a0}mm",
				),
			),
			$card['sizes']
		);
		self::assertSame(
			array(
				'pa_colour' => array(
					array(
						'value' => 'mint',
						'label' => 'Mint',
					),
					array(
						'value' => 'black',
						'label' => 'Black',
					),
				),
			),
			(array) $card['choices'],
			'an object, so that none is {} in JSON'
		);
		self::assertIsObject( $card['choices'] );
		self::assertSame( array( 'name' => 'wheel_diameter', 'label' => 'Diameter' ), array_intersect_key( $shelf['chips'][0], array_flip( array( 'name', 'label' ) ) ), 'the size where the shopper picks it; the shop\'s parts have no brand' );
		self::assertSame( array( 'value' => '52mm', 'label' => "52\u{a0}mm", 'count' => 1, 'selected' => false ), $shelf['chips'][0]['chips'][0] );
		self::assertSame( array(), $shelf['widths'] );
		self::assertSame( array( 2, 2, null, '', 'recommended' ), array( $shelf['offered'], $shelf['matching'], $shelf['more'], $shelf['query'], $shelf['sort'] ) );
		self::assertSame( array(), $shelf['sold_out'] );
	}

	// A card names its product, not the size-suffixed variation, and a look by what tells it from its product's
	// other looks (D-273).
	public function test_a_card_names_its_product_its_brand_and_what_tells_its_look_from_the_products_others(): void {
		$colour = static fn( string $slug, string $name ): array => array( 'pa_colour' => array( $slug => $name ) );
		$looks  = array(
			301 => new LookFact( 30, 5, 0, 'Conical', array( 'pa_colour' => array( 'mint' ) ), $colour( 'mint', 'Mint' ), false, 0, 0 ),
			302 => new LookFact( 30, 6, 0, 'Conical', array( 'pa_colour' => array( 'black' ) ), $colour( 'black', 'Black' ), false, 0, 0 ),
			303 => new LookFact( 40, 7, 0, 'Classic', array( 'pa_colour' => array( 'red' ) ), $colour( 'red', 'Red' ), false, 0, 0 ),
		);
		list( $shelf, $cards ) = $this->wheelLooks( $looks );
		ksort( $cards );
		self::assertSame(
			array(
				'30:5:0' => array( 'Conical', '', array( 'Mint' ) ),
				'30:6:0' => array( 'Conical', '', array( 'Black' ) ),
			),
			array_map( static fn( array $card ): array => array( $card['name'], $card['brand'], $card['look'] ), array_intersect_key( $cards, array_flip( array( '30:5:0', '30:6:0' ) ) ) ),
			'the shop\'s parts have no brand'
		);
		$all = array_column( array( ...$shelf['looks'], ...$shelf['sold_out'] ), null, 'key' );
		self::assertSame( array(), $all['40:7:0']['look'] ?? null, 'a product with one look needs no name' );
	}

	public function test_the_deck_step_asks_the_width_and_the_link_carries_the_shelf(): void {
		$asking = $this->shelf( array(), SlotKey::DECK );
		self::assertSame( array(), $asking['looks'] ?? null );
		self::assertSame(
			array(
				array(
					'value'    => '8in',
					'text'     => '8″',
					'in_stock' => 1,
					'selected' => false,
				),
				array(
					'value'    => '8.25in',
					'text'     => '8.25″',
					'in_stock' => 1,
					'selected' => true,
				),
				array(
					'value'    => '8.5in',
					'text'     => '8.5″',
					'in_stock' => 1,
					'selected' => false,
				),
			),
			$this->shelf( array(), SlotKey::DECK, BuildLink::read( array( '_width' => '8.25in' ) ) )['widths'] ?? null
		);
		$listed = $this->shelf( array(), SlotKey::DECK, BuildLink::read( array( '_width' => '8.25in', '_sort' => 'price-desc', '_q' => 'part' ) ) );
		self::assertSame( array( 102 ), array_column( array_column( $listed['looks'] ?? array(), 'part' ), 'id' ) );
		self::assertSame( array( 'part', 'price-desc' ), array( $listed['query'] ?? null, $listed['sort'] ?? null ) );
		$query = $this->shelf( array(), SlotKey::DECK, BuildLink::read( array( '_width' => '8.25in' ) ), array(), new ShelfQuery( '8.5in' ) );
		self::assertSame( array( 103 ), array_column( array_column( $query['looks'] ?? array(), 'part' ), 'id' ), 'arguments sent beside the link are the route\'s own, and come first' );
		self::assertNull( $this->shelf( Shop::COMPLETE, 'review' ) );
	}

	public function test_a_page_follows_the_links_count_and_a_page_from_the_route_starts_where_asked(): void {
		$looks = array();
		foreach ( array( 301, 302, 303 ) as $id ) {
			$looks[ $id ] = new LookFact( $id, $id, 0, 'Wheel ' . $id, array(), array(), false, 0, 0 );
		}
		$page = $this->shelf( array( SlotKey::DECK => 103, SlotKey::TRUCKS => 149 ), SlotKey::WHEELS, null, $looks, new ShelfQuery( from: 1, shown: 1 ) );
		self::assertCount( 1, $page['looks'] ?? array() );
		self::assertSame( 2, $page['more'] ?? null );
	}

	// The 1.6.0 audit's S3-2: a step's size chips are headed and worded by its slot's size spec, bearings and grip too.
	public function test_a_bearings_step_with_two_bores_heads_its_chips_with_the_bore(): void {
		$parts                      = Shop::parts();
		$parts[ SlotKey::BEARINGS ] = array( Shop::priced( Builds::bearings( '8', 501 ), 1500 ), Shop::priced( Builds::bearings( '10', 502 ), 1600 ) );
		$this->kits                 = new InMemoryKits();
		$this->kits->add( self::KIT, Shop::kit(), $parts );
		$shelf = $this->shelf( array(), SlotKey::BEARINGS, null, array( 502 => new LookFact( 502, 502, 0, 'Part 502', array(), array(), false, 0, 0 ) ) );
		self::assertNotNull( $shelf );
		$sizes = array_values( array_filter( $shelf['chips'], static fn( array $group ): bool => 'bearing_bore' === $group['name'] ) );
		self::assertCount( 1, $sizes );
		self::assertSame( 'Bore', $sizes[0]['label'], 'the spec\'s name, not its key' );
		self::assertSame( array( "8\u{a0}mm", "10\u{a0}mm" ), array_column( $sizes[0]['chips'], 'label' ), 'each in the unit pattern' );
	}
}
