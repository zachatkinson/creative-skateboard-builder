<?php
/**
 * Shelf.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Look;

use CreativeBranding\SkateboardBuilder\Domain\Fit\FitEngine;
use CreativeBranding\SkateboardBuilder\Domain\Fit\JudgedSize;
use CreativeBranding\SkateboardBuilder\Domain\Fit\Option;
use CreativeBranding\SkateboardBuilder\Domain\Fit\SizePicker;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Picks;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Look\Chip;
use CreativeBranding\SkateboardBuilder\Domain\Look\ChipGroup;
use CreativeBranding\SkateboardBuilder\Domain\Look\Listing;
use CreativeBranding\SkateboardBuilder\Domain\Look\Shelf;
use CreativeBranding\SkateboardBuilder\Domain\Look\ShelfAsk;
use CreativeBranding\SkateboardBuilder\Domain\Look\ShelfLook;
use CreativeBranding\SkateboardBuilder\Domain\Look\ShelfStep;
use CreativeBranding\SkateboardBuilder\Domain\Look\Shelved;
use CreativeBranding\SkateboardBuilder\Domain\Look\Width;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;
use CreativeBranding\SkateboardBuilder\Domain\Measure\SizeName;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Builds;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\CountingRule;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Parts;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * A step's shelf: its parts as looks, searched, chipped, ordered and paged (SPEC-CONFIGURATOR, Finding a part).
 */
final class ShelfTest extends TestCase {

	/**
	 * A deck of the usual kind at 60.00, by its width (the 1.11.0 release audit's ALL-K3-11: six tests wrote it).
	 *
	 * @param string $width   Its width.
	 * @param int    $id      Its id.
	 * @param string $brand   Its brand.
	 * @param bool   $inStock Whether it is in stock.
	 */
	private static function deck( string $width, int $id, string $brand = 'baker', bool $inStock = true ): Part {
		return new Part( $id, $brand, Builds::deck( $width, $id )->specs, 6000, $inStock, null );
	}

	/**
	 * A wheel.
	 *
	 * @param int    $id       Its ID.
	 * @param string $diameter Its diameter, mm.
	 * @param int    $price    Its price.
	 * @param string $brand    Its brand.
	 * @param bool   $inStock  Whether it is in stock.
	 */
	private static function wheel( int $id, string $diameter, int $price = 5000, string $brand = 'spitfire', bool $inStock = true ): Part {
		return Parts::of( array( 'wheel_diameter' => $diameter, 'set_size' => 4 ), $id, $price, $brand, $inStock );
	}

	/**
	 * What the shelf knows of a part.
	 *
	 * @param int                   $product  Its product.
	 * @param int                   $photo    Its photo.
	 * @param list<string>          $words    Its folded words.
	 * @param array<string, string> $choices  Its choices you can't see.
	 * @param array<string, mixed>  $more     Featured, sales, created, name or menu order.
	 */
	private static function shelved( int $product, int $photo, array $words = array(), array $choices = array(), array $more = array() ): Shelved {
		$facets = array();
		foreach ( $choices as $name => $value ) {
			$facets[ $name ] = array( $value );
		}
		return new Shelved(
			$product,
			$photo,
			0,
			$choices,
			$facets,
			$words,
			array_values( $choices ),
			(bool) ( $more['featured'] ?? false ),
			(int) ( $more['sales'] ?? 0 ),
			(int) ( $more['created'] ?? 0 ),
			(string) ( $more['name'] ?? 'Product ' . $product ),
			(int) ( $more['menu'] ?? 0 )
		);
	}

	/**
	 * The wheels shelf.
	 *
	 * - Retna, product 10: Mint in 52 (99A) and 54 (101A) on photo 1, Black in 54 on photo 2.
	 * - Formula Four, product 20, in 56, $60 (photo 3), Bones.
	 * - Mini Cubes, product 30, in 53 and sold out (photo 4).
	 *
	 * @return array{list<Part>, array<int, Shelved>}
	 */
	private static function wheels(): array {
		$parts   = array(
			self::wheel( 301, '52' ),
			self::wheel( 302, '54' ),
			self::wheel( 303, '54' ),
			self::wheel( 304, '56', 6000, 'bones' ),
			self::wheel( 305, '53', 4000, 'bones', false ),
		);
		$shelved = array(
			301 => self::shelved( 10, 1, array( 'spitfire', 'retna', 'cruiser', '52' ), array( 'pa_colour' => 'mint', 'pa_hardness' => '99a' ) ),
			302 => self::shelved( 10, 1, array( 'spitfire', 'retna', 'cruiser', '54' ), array( 'pa_colour' => 'mint', 'pa_hardness' => '101a' ) ),
			303 => self::shelved( 10, 2, array( 'spitfire', 'retna', 'cruiser', '54' ), array( 'pa_colour' => 'black' ) ),
			304 => self::shelved( 20, 3, array( 'bones', 'formula', 'four', '56' ), array(), array( 'featured' => true ) ),
			305 => self::shelved( 30, 4, array( 'bones', 'mini', 'cubes', '53' ) ),
		);
		return array( $parts, $shelved );
	}

	/**
	 * A step's listing.
	 *
	 * @param string              $slot        The slot.
	 * @param list<Part>          $parts       Its parts.
	 * @param array<int, Shelved> $shelved     What the shelf knows of them.
	 * @param ShelfAsk            $ask         What the shopper asks.
	 * @param Picks|null          $build       The build so far.
	 * @param int|null            $picked      The part picked, if any.
	 * @param int|null            $recommended The part recommended, if any.
	 */
	private static function list( string $slot, array $parts, array $shelved, ShelfAsk $ask = new ShelfAsk(), ?Picks $build = null, ?int $picked = null, ?int $recommended = null, string $order = \CreativeBranding\SkateboardBuilder\Domain\Kit\RecommendedOrder::BestSelling->value ): Listing {
		$engine  = FitEngine::standard();
		$build ??= Parts::picks( array( SlotKey::DECK => Builds::deck( '8.25' ), SlotKey::TRUCKS => Builds::truck( '144' ) ) );
		$offered = $engine->options( KitDocuments::kit(), $slot, $build, $parts )->offered;
		$find    = static function ( ?int $id ) use ( $offered ): ?Option {
			foreach ( $offered as $option ) {
				if ( $option->part->id === $id ) {
					return $option;
				}
			}
			return null;
		};
		return ( new Shelf( new SizePicker( $engine ), $order, new JudgedSize( $engine ) ) )->of( KitDocuments::kit(), $slot, $build, $offered, $find( $picked ), $find( $recommended ), $shelved, $ask );
	}

	/**
	 * The tool step's listing, a slot with no size, which two tests wrote out in full (the 1.14.0 audit's TDOM-F6).
	 *
	 * @param list<Option>        $tools   The tools offered.
	 * @param array<int, Shelved> $shelved What the shelf knows of them.
	 */
	private static function tools( array $tools, array $shelved ): Listing {
		return ( new Shelf( new SizePicker( FitEngine::standard() ), \CreativeBranding\SkateboardBuilder\Domain\Kit\RecommendedOrder::BestSelling->value ) )->of( KitDocuments::kit( KitDocuments::withTool() ), 'tool', Picks::none(), $tools, null, null, $shelved, new ShelfAsk() );
	}

	/**
	 * The cards as look key => the part each shows.
	 *
	 * @param list<ShelfLook> $looks The cards.
	 * @return array<string, int>
	 */
	private static function cards( array $looks ): array {
		$cards = array();
		foreach ( $looks as $look ) {
			$cards[ $look->look->key ] = $look->option->part->id;
		}
		return $cards;
	}

	public function test_variations_that_share_a_photo_are_one_card_and_a_sold_out_look_folds_at_the_end(): void {
		[ $parts, $shelved ] = self::wheels();
		$listing             = self::list( SlotKey::WHEELS, $parts, $shelved );
		self::assertSame( array( '20:3:0' => 304, '10:1:0' => 301, '10:2:0' => 303 ), self::cards( $listing->looks ), 'the featured product first, then by name; Mint in its smallest size' );
		self::assertSame( array( '30:4:0' => 305 ), self::cards( $listing->soldOut ) );
		$parts[]      = self::wheel( 306, '55', 4000, 'bones', false );
		$shelved[306] = self::shelved( 35, 5, array(), array(), array( 'featured' => true ) );
		self::assertSame( array( '35:5:0', '30:4:0' ), array_keys( self::cards( self::list( SlotKey::WHEELS, $parts, $shelved )->soldOut ) ), 'the fold in the same order: featured first' );
		self::assertSame( array( '52mm', '54mm' ), array_map( SizeName::of( ... ), $listing->looks[1]->sizes ) );
		self::assertSame( 4, $listing->offered, 'four looks, the sold out among them' );
		self::assertSame( 3, $listing->matching );
		self::assertNull( $listing->more );
		self::assertSame( array(), $listing->widths, 'no question but on decks' );
	}

	public function test_a_card_shows_the_pick_then_the_chip_then_the_recommendation_size_where_the_shopper_chooses(): void {
		[ $parts, $shelved ] = self::wheels();
		self::assertSame( 302, self::cards( self::list( SlotKey::WHEELS, $parts, $shelved, new ShelfAsk(), null, 302 )->looks )['10:1:0'], 'the pick' );
		self::assertSame( 302, self::cards( self::list( SlotKey::WHEELS, $parts, $shelved, new ShelfAsk( null, array( 'wheel_diameter' => array( '54mm' ) ) ) )->looks )['10:1:0'], 'one size chip' );
		self::assertSame( 301, self::cards( self::list( SlotKey::WHEELS, $parts, $shelved, new ShelfAsk( null, array( 'wheel_diameter' => array( '52mm', '54mm' ) ) ) )->looks )['10:1:0'], 'two size chips want no one size' );
		self::assertSame( 302, self::cards( self::list( SlotKey::WHEELS, $parts, $shelved, new ShelfAsk(), null, null, 303 )->looks )['10:1:0'], 'the recommendation\'s 54' );
		self::assertSame( array( '20:3:0' => 304 ), self::cards( self::list( SlotKey::WHEELS, $parts, $shelved, new ShelfAsk( null, array( 'wheel_diameter' => array( '56mm' ) ) ) )->looks ), 'a size only a later look comes in' );
		self::assertSame( array(), self::list( SlotKey::WHEELS, $parts, $shelved, new ShelfAsk( null, array( 'wheel_diameter' => array( '60mm' ) ) ), null, null, 303 )->looks, 'a size no look comes in leaves none' );
	}

	public function test_the_recommendation_comes_first_then_featured_then_sales_then_name(): void {
		[ $parts, $shelved ] = self::wheels();
		$shelved[303]        = self::shelved( 10, 2, array(), array( 'pa_colour' => 'black' ), array( 'sales' => 9 ) );
		self::assertSame( array( '10:1:0', '20:3:0', '10:2:0' ), array_keys( self::cards( self::list( SlotKey::WHEELS, $parts, $shelved, new ShelfAsk(), null, null, 301 )->looks ) ) );
		self::assertSame( array( '20:3:0', '10:2:0', '10:1:0' ), array_keys( self::cards( self::list( SlotKey::WHEELS, $parts, $shelved )->looks ) ), 'Black\'s sales put it before Mint' );

		$named = array(
			311 => self::shelved( 51, 1, array(), array(), array( 'name' => 'Wheel 10' ) ),
			312 => self::shelved( 52, 2, array(), array(), array( 'name' => 'wheel 9' ) ),
		);
		self::assertSame( array( 312, 311 ), array_values( self::cards( self::list( SlotKey::WHEELS, array( self::wheel( 311, '54' ), self::wheel( 312, '54' ) ), $named )->looks ) ), 'by name, 9 before 10, whatever the case' );
	}

	// The options audit's B1 (D-661): in the shop's own order the step's recommendation still comes first, then the menu
	// order the Products screen's Sorting sets, then the name; the star and the sales count for nothing. The sorts a
	// shopper picks are as they were.
	public function test_in_the_shops_own_order_the_recommendation_comes_first_then_the_menu_order_then_name(): void {
		[ $parts, $shelved ] = self::wheels();
		$shelved[301]        = self::shelved( 10, 1, array(), array( 'pa_colour' => 'mint' ), array( 'menu' => 3 ) );
		$shelved[302]        = self::shelved( 10, 1, array(), array( 'pa_colour' => 'mint' ), array( 'menu' => 3 ) );
		$shelved[303]        = self::shelved( 10, 2, array(), array( 'pa_colour' => 'black' ), array( 'menu' => 3, 'sales' => 90 ) );
		$shelved[304]        = self::shelved( 20, 3, array(), array(), array( 'menu' => 1, 'featured' => true ) );
		$own                 = static function ( ?int $recommended = null, ShelfAsk $ask = new ShelfAsk() ) use ( $parts, &$shelved ): array {
			return array_keys( self::cards( self::list( SlotKey::WHEELS, $parts, $shelved, $ask, null, null, $recommended, 'menu_order' )->looks ) );
		};
		self::assertSame( array( '20:3:0', '10:1:0', '10:2:0' ), $own(), 'the menu order, then a tie by name and then the parts' );
		self::assertSame( array( '20:3:0', '10:2:0', '10:1:0' ), array_keys( self::cards( self::list( SlotKey::WHEELS, $parts, $shelved )->looks ) ), 'best-selling first: the star, then the sales' );
		self::assertSame( array( '10:2:0', '20:3:0', '10:1:0' ), $own( 303 ), 'the recommendation first' );
		$shelved[304] = self::shelved( 20, 3, array(), array(), array( 'menu' => 5, 'featured' => true ) );
		self::assertSame( array( '10:1:0', '10:2:0', '20:3:0' ), $own(), 'a star is not the shop\'s order' );
		foreach ( array( 'price-asc', 'price-desc', 'newest' ) as $sort ) {
			self::assertSame( array_keys( self::cards( self::list( SlotKey::WHEELS, $parts, $shelved, new ShelfAsk( sort: $sort ) )->looks ) ), $own( null, new ShelfAsk( sort: $sort ) ), $sort . ' is as it was' );
		}

		$named = array(
			311 => self::shelved( 51, 1, array(), array(), array( 'name' => 'Wheel 10' ) ),
			312 => self::shelved( 52, 2, array(), array(), array( 'name' => 'wheel 9' ) ),
		);
		self::assertSame( array( 312, 311 ), array_values( self::cards( self::list( SlotKey::WHEELS, array( self::wheel( 311, '54' ), self::wheel( 312, '54' ) ), $named, new ShelfAsk(), null, null, null, 'menu_order' )->looks ) ), 'by name where the menu order ties' );
		self::assertSame( self::cards( self::list( SlotKey::WHEELS, $parts, $shelved )->looks ), self::cards( self::list( SlotKey::WHEELS, $parts, $shelved, new ShelfAsk(), null, null, null, 'anything else' )->looks ), 'anything else is best-selling first' );
	}

	// D-340: the step's cards came back in another order after a pick. A tie the order's keys leave is broken by the
	// parts' IDs, not by the order they were handed in, so the page and the route list a step alike.
	public function test_a_tie_is_broken_by_the_part_ids_whatever_order_the_parts_come_in(): void {
		[ $parts, $shelved ] = self::wheels();
		$order               = static fn( array $given, string $sort ): array => array_keys( self::cards( self::list( SlotKey::WHEELS, $given, $shelved, new ShelfAsk( sort: $sort ) )->looks ) );
		// Mint and Black are one product: the same name, sales and date, and here the same price.
		foreach ( array( 'recommended', 'price-asc', 'newest' ) as $sort ) {
			self::assertSame( $order( $parts, $sort ), $order( array_reverse( $parts ), $sort ), $sort );
		}
		self::assertSame( array( '20:3:0', '10:1:0', '10:2:0' ), $order( array_reverse( $parts ), 'recommended' ), 'Mint, whose parts are 301 and 302, before Black, 303' );
	}

	/**
	 * D-340's tie under every sort and both recommended orders, the parts handed in any order (the 1.14.0 audit's
	 * TDOM-F3, where one reversal under three sorts held it): a seeded walk (Mt19937, seed 61) of shuffles, every part
	 * at one price, so each sort ties wherever its keys can. In the group `invariant`, which the domain's path coverage and
	 * Infection leave out (D-059); the test above pins the order.
	 */
	#[Group( 'invariant' )]
	public function test_a_tie_is_broken_by_the_part_ids_under_every_sort_and_order_whatever_order_the_parts_come_in(): void {
		[ $parts, $shelved ] = self::wheels();
		$parts               = array_map( static fn( Part $part ): Part => new Part( $part->id, $part->brand, $part->specs, 5000, $part->inStock ), $parts );
		$random              = new Randomizer( new Mt19937( 61 ) );
		foreach ( \CreativeBranding\SkateboardBuilder\Domain\Kit\RecommendedOrder::cases() as $recommended ) {
			foreach ( \CreativeBranding\SkateboardBuilder\Domain\Look\ShelfSort::values() as $sort ) {
				$order = static fn( array $given ): array => self::cards( self::list( SlotKey::WHEELS, $given, $shelved, new ShelfAsk( sort: $sort ), null, null, null, $recommended->value )->looks );
				$cards = $order( $parts );
				for ( $run = 0; $run < 30; ++$run ) {
					self::assertSame( $cards, $order( $random->shuffleArray( $parts ) ), "seed 61, run {$run}: {$sort}, {$recommended->value}" );
				}
			}
		}
	}

	public function test_sort_by_the_price_of_the_part_each_card_shows_or_by_newest(): void {
		[ $parts, $shelved ] = self::wheels();
		$parts[2]            = self::wheel( 303, '54', 4500 );
		$shelved[304]        = self::shelved( 20, 3, array(), array(), array( 'created' => 200 ) );
		$shelved[301]        = self::shelved( 10, 1, array(), array( 'pa_colour' => 'mint' ), array( 'created' => 100 ) );
		$order               = static fn( string $sort ): array => array_keys( self::cards( self::list( SlotKey::WHEELS, $parts, $shelved, new ShelfAsk( sort: $sort ) )->looks ) );
		self::assertSame( array( '10:2:0', '10:1:0', '20:3:0' ), $order( 'price-asc' ) );
		self::assertSame( array( '20:3:0', '10:1:0', '10:2:0' ), $order( 'price-desc' ) );
		self::assertSame( array( '20:3:0', '10:1:0', '10:2:0' ), $order( 'newest' ), 'a product made later first; the same product by its look' );
		self::assertSame( $order( 'recommended' ), $order( 'cheapest' ), 'anything else is the default' );
	}

	public function test_every_sort_the_enum_names_has_an_order_of_its_own_and_the_default_ask_is_the_recommended_one(): void {
		[ $parts, $shelved ] = self::wheels();
		$parts[2]            = self::wheel( 303, '54', 4500 );
		$shelved[304]        = self::shelved( 20, 3, array(), array(), array( 'created' => 150 ) );
		$shelved[301]        = self::shelved( 10, 1, array(), array( 'pa_colour' => 'mint' ), array( 'created' => 300 ) );
		$shelved[303]        = self::shelved( 10, 2, array(), array( 'pa_colour' => 'black' ), array( 'created' => 100 ) );
		$orders              = array();
		foreach ( \CreativeBranding\SkateboardBuilder\Domain\Look\ShelfSort::cases() as $sort ) {
			$orders[ $sort->value ] = implode( ' ', array_keys( self::cards( self::list( SlotKey::WHEELS, $parts, $shelved, new ShelfAsk( sort: $sort->value ) )->looks ) ) );
		}
		self::assertSame( $orders, array_unique( $orders ), 'a case the shelf does not know would fall to the default and repeat its order' );
		self::assertSame( \CreativeBranding\SkateboardBuilder\Domain\Look\ShelfSort::Recommended->value, ( new ShelfAsk() )->sort );
	}

	public function test_chips_narrow_and_count_and_the_size_is_a_group_only_where_the_shopper_chooses_it(): void {
		[ $parts, $shelved ] = self::wheels();
		$listing             = self::list( SlotKey::WHEELS, $parts, $shelved, new ShelfAsk( null, array( 'brand' => array( 'spitfire' ) ) ) );
		self::assertSame( array( 'brand', 'wheel_diameter' ), array_map( static fn( ChipGroup $group ): string => $group->name, $listing->groups ) );
		self::assertSame( array( '10:1:0', '10:2:0' ), array_keys( self::cards( $listing->looks ) ) );
		self::assertSame( 2, $listing->matching );
		self::assertSame( 4, $listing->offered, 'the tools count every look, so they do not vanish as the shopper narrows' );
		$sizes = $listing->groups[1]->chips;
		self::assertSame( array( '52mm', '53mm', '54mm', '56mm' ), array_column( $sizes, 'value' ), 'sizes named as the route\'s size filter names them' );
		self::assertSame( array( 1, 0, 2, 0 ), array_column( $sizes, 'count' ) );
		self::assertSame( array( '20:3:0' ), array_keys( self::cards( self::list( SlotKey::WHEELS, $parts, $shelved, new ShelfAsk( null, array( 'brand' => array( 'bones' ) ) ) )->looks ) ), 'Retna\'s looks come first and are left off' );

		$decks = array( self::deck( '8.25', 101 ), self::deck( '8.25', 102, 'girl' ) );
		$names = array_map( static fn( ChipGroup $group ): string => $group->name, self::list( SlotKey::DECK, $decks, array( 101 => self::shelved( 1, 1 ), 102 => self::shelved( 2, 2 ) ), new ShelfAsk( Measure::inches( 82500 ) ), Picks::none() )->groups );
		self::assertSame( array( 'brand' ), $names, 'the build decides a deck\'s width' );
		$few   = array( ...$decks, ...array_map( static fn( int $id ): Part => Builds::deck( '8.25', $id ), array( 103, 104, 105 ) ) );
		$known = array();
		foreach ( array( 101, 102, 103, 104, 105 ) as $id ) {
			$known[ $id ] = self::shelved( $id, $id );
		}
		$names = array_map( static fn( ChipGroup $group ): string => $group->name, self::list( SlotKey::DECK, $few, $known, new ShelfAsk( Measure::inches( 82500 ) ), Picks::none() )->groups );
		self::assertSame( array( 'brand' ), $names, 'brand is always offered, though two looks in five carry one' );
	}

	public function test_search_matches_word_starts_or_keeps_creative_searchs_order_narrowed_to_looks(): void {
		[ $parts, $shelved ] = self::wheels();
		self::assertSame( array( '10:1:0' ), array_keys( self::cards( self::list( SlotKey::WHEELS, $parts, $shelved, new ShelfAsk( query: 'retna mi' ) )->looks ) ) );
		self::assertSame( array(), self::list( SlotKey::WHEELS, $parts, $shelved, new ShelfAsk( query: 'rtena' ) )->looks, 'no typos without Creative Search' );
		self::assertSame( array( '10:1:0' ), array_keys( self::cards( self::list( SlotKey::WHEELS, $parts, $shelved, new ShelfAsk( query: '52' ) )->looks ) ), 'a word of any of the look\'s parts' );
		self::assertSame( array( '10:1:0' ), array_keys( self::cards( self::list( SlotKey::WHEELS, $parts, $shelved, new ShelfAsk( query: '99', ranked: array( 10 ) ) )->looks ) ), 'its own words, of any of its parts' );
		self::assertSame( array( '20:3:0', '10:1:0', '10:2:0' ), array_keys( self::cards( self::list( SlotKey::WHEELS, $parts, $shelved, new ShelfAsk( query: 'x', ranked: array( 20, 10 ) ) )->looks ) ), 'Creative Search\'s order, not the step\'s' );

		$ranked = self::list( SlotKey::WHEELS, $parts, $shelved, new ShelfAsk( query: 'rtena blak', ranked: array( 10, 20 ), corrected: 'retna black' ) );
		self::assertSame( array( '10:2:0', '20:3:0' ), array_keys( self::cards( $ranked->looks ) ), 'its order; Retna narrowed to Black by the corrected query, and all of Formula Four' );
		self::assertSame( 2, $ranked->matching );
		$sorted = self::list( SlotKey::WHEELS, $parts, $shelved, new ShelfAsk( query: 'x', ranked: array( 10, 20 ), sort: 'price-desc' ) );
		self::assertSame( array( '20:3:0', '10:1:0', '10:2:0' ), array_keys( self::cards( $sorted->looks ) ), 'a sort chosen still sorts' );
	}

	public function test_a_page_of_looks_and_where_the_next_starts(): void {
		$parts   = array();
		$shelved = array();
		for ( $i = 0; $i < 5; $i++ ) {
			$parts[]            = self::wheel( 310 + $i, '54' );
			$shelved[ 310 + $i ] = self::shelved( 40 + $i, 10 + $i, array(), array(), array( 'name' => 'Wheel ' . $i ) );
		}
		$page = self::list( SlotKey::WHEELS, $parts, $shelved, new ShelfAsk( from: 2, shown: 2 ) );
		self::assertSame( array( 312, 313 ), array_values( self::cards( $page->looks ) ) );
		self::assertSame( 4, $page->more );
		self::assertSame( 5, $page->matching );
		self::assertNull( self::list( SlotKey::WHEELS, $parts, $shelved, new ShelfAsk( from: 3, shown: 2 ) )->more, 'the last page' );
		self::assertSame( array(), self::list( SlotKey::WHEELS, $parts, $shelved, new ShelfAsk( from: 9 ) )->looks, 'past the end' );
	}

	/**
	 * Spec (configurator): 30 at a time, "The cap stays at 500 looks a step: search and filters narrow past it." The
	 * route's `from` reaches 2,000 (D-265), but no page goes past the 500th look, so a reload shows what was paged.
	 *
	 * Its 2,600 picks take a quarter second, but over a minute under Xdebug's path coverage, so the domain's coverage
	 * run leaves it out (D-295); the unit run beside it and Infection run it.
	 */
	#[Group( 'cap' )]
	public function test_no_page_goes_past_the_five_hundredth_look(): void {
		$parts   = array();
		$shelved = array();
		for ( $i = 0; $i < 520; $i++ ) {
			$parts[]               = self::wheel( 10000 + $i, '54' );
			$shelved[ 10000 + $i ] = self::shelved( 20000 + $i, 30000 + $i, array(), array(), array( 'name' => sprintf( 'Wheel %04d', $i ) ) );
		}
		$last = self::list( SlotKey::WHEELS, $parts, $shelved, new ShelfAsk( from: 480, shown: 30 ) );
		self::assertCount( 20, $last->looks, 'the page stops at the 500th' );
		self::assertNull( $last->more, 'and offers no more' );
		self::assertSame( 520, $last->matching, 'the count says how many match, for search and filters to narrow' );
		self::assertSame( 480, self::list( SlotKey::WHEELS, $parts, $shelved, new ShelfAsk( from: 450, shown: 30 ) )->more );
		self::assertNull( self::list( SlotKey::WHEELS, $parts, $shelved, new ShelfAsk( from: 470, shown: 30 ) )->more, 'a page ending on the 500th' );
		self::assertSame( array(), self::list( SlotKey::WHEELS, $parts, $shelved, new ShelfAsk( from: 500 ) )->looks, 'past the cap' );
	}

	// The 1.9.0 audit's ALL-A4-2: the sold-out fold stops at the same 500, so a step of thousands sold out draws no
	// more cards than one in stock (D-264).
	public function test_the_sold_out_fold_stops_at_the_five_hundredth_look_too(): void {
		$parts   = array();
		$shelved = array();
		for ( $i = 0; $i < 520; $i++ ) {
			$parts[]               = self::wheel( 10000 + $i, '54', inStock: false );
			$shelved[ 10000 + $i ] = self::shelved( 20000 + $i, 30000 + $i, array(), array(), array( 'name' => sprintf( 'Wheel %04d', $i ) ) );
		}
		$listing = self::list( SlotKey::WHEELS, $parts, $shelved );
		self::assertCount( Shelf::MOST, $listing->soldOut );
		self::assertSame( array_slice( array_keys( self::cards( $listing->soldOut ) ), 0, 1 ), array( '20000:30000:0' ), 'the first in the order kept' );
	}

	public function test_the_deck_step_asks_the_width_first_then_lists_the_decks_in_it(): void {
		$parts   = array( self::deck( '9', 105, 'baker', false ), self::deck( '8', 101 ), self::deck( '8.25', 102 ), self::deck( '8.25', 103, 'baker', false ), self::deck( '8.5', 104 ) );
		// A deck with no width is hidden by the engine, so it is in no width.
		$parts[] = Parts::of( array( 'deck_length' => '32', 'hole_pattern' => 'new_school', 'set_size' => 1 ), 106 );
		$shelved = array(
			101 => self::shelved( 1, 1 ),
			102 => self::shelved( 1, 1 ),
			103 => self::shelved( 2, 2 ),
			104 => self::shelved( 2, 2 ),
			105 => self::shelved( 3, 3 ),
			106 => self::shelved( 1, 1 ),
		);
		$asking  = self::list( SlotKey::DECK, $parts, $shelved, new ShelfAsk(), Picks::none() );
		self::assertSame( array(), $asking->looks, 'no deck before the width' );
		self::assertSame(
			array( array( '8in', 1 ), array( '8.25in', 1 ), array( '8.5in', 1 ), array( '9in', 0 ) ),
			array_map( static fn( Width $width ): array => array( SizeName::of( $width->width ), $width->inStock ), $asking->widths ),
			'each width, with the looks in stock in it'
		);
		$listed = self::list( SlotKey::DECK, $parts, $shelved, new ShelfAsk( Measure::inches( 82500 ) ), Picks::none() );
		self::assertSame( array( '1:1:0' => 102 ), self::cards( $listed->looks ) );
		self::assertSame( array( '2:2:0' => 103 ), self::cards( $listed->soldOut ), 'sold out in the width asked' );
		self::assertCount( 4, $listed->widths, 'the question stays, for Change' );
	}

	public function test_the_width_question_lists_its_widths_narrowest_first_whatever_the_shop_s_order(): void {
		$parts   = array( self::deck( '9', 201 ), self::deck( '8.5', 202 ), self::deck( '8', 203 ) );
		$shelved = array(
			201 => self::shelved( 1, 1 ),
			202 => self::shelved( 2, 2 ),
			203 => self::shelved( 3, 3 ),
		);
		$asking  = self::list( SlotKey::DECK, $parts, $shelved, new ShelfAsk(), Picks::none() );
		self::assertSame(
			array( '8in', '8.5in', '9in' ),
			array_map( static fn( Width $width ): string => SizeName::of( $width->width ), $asking->widths ),
			'the widest deck first in the shop, the narrowest first in the question'
		);
	}

	/**
	 * #81: a deck picked in one width, with another width asked. Its look's card shows the deck in the width asked,
	 * which the builder then moves the pick to; a look not made in that width keeps the pick, so the card shows what
	 * the build holds.
	 */
	public function test_a_deck_picked_in_another_width_shows_its_look_in_the_width_asked_or_the_pick_where_the_look_is_not_made_in_it(): void {
		$parts   = array( self::deck( '8', 101 ), self::deck( '8.5', 102 ), self::deck( '8', 103 ), self::deck( '8.5', 104 ) );
		$shelved = array(
			101 => self::shelved( 1, 1 ),
			102 => self::shelved( 1, 1 ),
			103 => self::shelved( 2, 2 ),
			104 => self::shelved( 3, 3 ),
		);
		$wide    = new ShelfAsk( Measure::inches( 85000 ) );
		self::assertSame( array( '1:1:0' => 102, '3:3:0' => 104 ), self::cards( self::list( SlotKey::DECK, $parts, $shelved, $wide, Picks::none(), 101 )->looks ), 'the look in 8.5″, not the 8″ picked' );
		self::assertSame( array( '1:1:0' => 102, '2:2:0' => 103, '3:3:0' => 104 ), self::cards( self::list( SlotKey::DECK, $parts, $shelved, $wide, Picks::none(), 103 )->looks ), 'a look not made in 8.5″ keeps its 8″ pick' );
		self::assertSame( array( '1:1:0' => 101, '2:2:0' => 103 ), self::cards( self::list( SlotKey::DECK, $parts, $shelved, new ShelfAsk( Measure::inches( 80000 ) ), Picks::none(), 101 )->looks ), 'in its own width, the pick' );
	}

	/**
	 * #381: All widths lists every look, each in its narrowest width in stock, or its narrowest where none is; the width
	 * question, no width and not every one, lists none (D-3800).
	 */
	public function test_all_widths_lists_each_look_in_its_narrowest_width_in_stock(): void {
		$parts   = array( self::deck( '8', 101, 'baker', false ), self::deck( '8.5', 102 ), self::deck( '8.25', 105 ), self::deck( '8', 103 ), self::deck( '8.5', 104, 'baker', false ), self::deck( '9', 106, 'baker', false ) );
		$shelved = array(
			101 => self::shelved( 1, 1 ),
			102 => self::shelved( 1, 1 ),
			105 => self::shelved( 1, 1 ),
			103 => self::shelved( 2, 2 ),
			104 => self::shelved( 3, 3 ),
			106 => self::shelved( 3, 3 ),
		);
		$every   = self::list( SlotKey::DECK, $parts, $shelved, new ShelfAsk( every: true ), Picks::none() );
		self::assertSame( array( '1:1:0' => 105, '2:2:0' => 103 ), self::cards( $every->looks ), 'the 8.25″, the narrowest in stock, not the sold-out 8″' );
		self::assertSame( array( '3:3:0' => 104 ), self::cards( $every->soldOut ), 'none in stock: its narrowest' );
		self::assertSame( array(), self::list( SlotKey::DECK, $parts, $shelved, new ShelfAsk(), Picks::none() )->looks, 'asking lists none' );
		self::assertSame( array( '1:1:0' => 102, '2:2:0' => 103 ), self::cards( self::list( SlotKey::DECK, $parts, $shelved, new ShelfAsk( every: true ), Picks::none(), 102 )->looks ), 'the pick, in any width' );
	}

	/**
	 * Spec (configurator): "Each chip says how many looks it leaves." On the deck step that is in the width asked: a
	 * deck in another width is not on the step, so a brand's chip does not count it (found on the long step's page).
	 */
	public function test_a_deck_chip_counts_only_the_decks_in_the_width_asked(): void {
		$parts   = array( self::deck( '8.25', 101, 'baker' ), self::deck( '8.25', 102, 'baker', false ), self::deck( '8', 103, 'baker' ), self::deck( '8.25', 104, 'zero' ), self::deck( '8', 105, 'alien' ) );
		$shelved = array();
		foreach ( array( 101, 102, 103, 104, 105 ) as $id ) {
			$shelved[ $id ] = self::shelved( $id, $id );
		}
		$listing = self::list( SlotKey::DECK, $parts, $shelved, new ShelfAsk( Measure::inches( 82500 ) ), Picks::none() );
		self::assertSame(
			array( 'baker' => 2, 'zero' => 1 ),
			array_column( array_map( static fn( Chip $chip ): array => array( $chip->value, $chip->count ), $listing->groups[0]->chips ), 1, 0 ),
			'the sold-out 8.25″ deck is left, under its fold; the 8″ decks are not, and a brand only in 8″ has no chip'
		);
		// The build link keeps the width on every step, and a later step's chips are not the deck's.
		$wheels = array( Parts::of( array( 'wheel_diameter' => '54', 'set_size' => 4 ), 201, 3000, 'bones' ), Parts::of( array( 'wheel_diameter' => '54', 'set_size' => 4 ), 202, 3000, 'spitfire' ) );
		$later  = self::list( SlotKey::WHEELS, $wheels, array( 201 => self::shelved( 201, 201 ), 202 => self::shelved( 202, 202 ) ), new ShelfAsk( Measure::inches( 82500 ) ) );
		self::assertSame( array( 'bones', 'spitfire' ), array_map( static fn( Chip $chip ): string => $chip->value, $later->groups[0]->chips ) );
	}

	// Spec (configurator): Search, "When nothing is found": "No 8.25″ decks match Rascals. Rascals comes in 8.5″."
	public function test_a_deck_search_with_nothing_in_the_width_asked_names_the_widths_it_comes_in(): void {
		$parts   = array( self::deck( '7.75', 100, 'baker', false ), self::deck( '8', 101 ), self::deck( '8.25', 102 ), self::deck( '8.5', 104 ), self::deck( '9', 105, 'baker', false ) );
		$shelved = array(
			100 => self::shelved( 0, 0, array( 'rascals' ) ),
			101 => self::shelved( 1, 1, array( 'rascals' ) ),
			102 => self::shelved( 2, 2, array( 'other' ) ),
			104 => self::shelved( 3, 3, array( 'rascals' ) ),
			105 => self::shelved( 4, 4, array( 'rascals' ) ),
		);
		$named   = static fn( Listing $listing ): array => array_map( static fn( Width $width ): string => SizeName::of( $width->width ), $listing->elsewhere );
		$none    = self::list( SlotKey::DECK, $parts, $shelved, new ShelfAsk( Measure::inches( 82500 ), query: 'rascals' ), Picks::none() );
		self::assertSame( array(), $none->looks );
		self::assertSame( array( '8in', '8.5in' ), $named( $none ), 'the widths it is in stock in, narrowest first' );
		self::assertSame( array(), $named( self::list( SlotKey::DECK, $parts, $shelved, new ShelfAsk( Measure::inches( 82500 ), query: 'other' ), Picks::none() ) ), 'none where the width asked has it' );
		self::assertSame( array(), $named( self::list( SlotKey::DECK, $parts, $shelved, new ShelfAsk( Measure::inches( 82500 ) ), Picks::none() ) ), 'none without a search' );
		self::assertSame( array(), $named( self::list( SlotKey::DECK, $parts, $shelved, new ShelfAsk( Measure::inches( 82500 ), query: 'nothing' ), Picks::none() ) ), 'none where it is in no width' );
		self::assertSame( array(), $named( self::list( SlotKey::DECK, $parts, $shelved, new ShelfAsk( Measure::inches( 87500 ) ), Picks::none() ) ), 'none without a search, even in a width with nothing in stock' );
	}

	public function test_trucks_show_the_size_that_fits_the_deck(): void {
		$trucks  = array( Builds::truck( '139' ), Builds::truck( '149' ) );
		$shelved = array(
			139 => self::shelved( 5, 5 ),
			149 => self::shelved( 5, 5 ),
		);
		$listing = self::list( SlotKey::TRUCKS, $trucks, $shelved, new ShelfAsk(), Parts::picks( array( SlotKey::DECK => Builds::deck( '8.5' ) ) ) );
		self::assertSame( array( '5:5:0' => 149 ), self::cards( $listing->looks ) );
		self::assertSame( array( '8.5in' ), array_map( SizeName::of( ... ), $listing->looks[0]->sizes ), 'the 139 does not fit the deck, so it is hidden and no size of the card' );
	}

	// The 1.14.0 re-read's RR-D-1: the build link carries `width=all` to every step, but All widths is the deck's. On the
	// risers step a look's card shows the size the build asks, not its thinnest (D-4128, amended).
	public function test_all_widths_is_the_decks_alone_so_a_later_step_shows_the_size_the_build_asks(): void {
		$build   = Parts::picks( array( SlotKey::DECK => Builds::deck( '8.25' ), SlotKey::TRUCKS => Builds::truck( '144' ), SlotKey::WHEELS => Builds::wheel( '58' ) ) );
		$risers  = array();
		$shelved = array();
		foreach ( array( 1001 => '0.125', 1002 => '0.25', 1003 => '0.5' ) as $id => $thickness ) {
			$risers[]       = Parts::of( array( 'riser_thickness' => $thickness, 'set_size' => 2 ), $id, 1000 );
			$shelved[ $id ] = self::shelved( 1000, 1000 );
		}
		$one   = self::list( SlotKey::RISERS, $risers, $shelved, new ShelfAsk(), $build );
		$every = self::list( SlotKey::RISERS, $risers, $shelved, new ShelfAsk( every: true ), $build );
		self::assertSame( self::cards( $one->looks ), self::cards( $every->looks ), 'the same card either way' );
		self::assertSame( array( '1000:1000:0' => 1002 ), self::cards( $every->looks ), 'the 0.25″ the build asks, not the thinnest' );
	}

	public function test_a_slot_with_no_size_has_brand_chips_alone_and_cards_with_no_sizes(): void {
		$tools   = array( new Option( Parts::of( array(), 801, 900, 'shorty' ), array(), 1 ), new Option( Parts::of( array(), 802, 900, 'mob' ), array(), 1 ) );
		$shelved = array(
			801 => self::shelved( 81, 1 ),
			802 => self::shelved( 82, 2 ),
		);
		$listing = self::tools( $tools, $shelved );
		self::assertSame( array( 'brand' ), array_map( static fn( ChipGroup $group ): string => $group->name, $listing->groups ) );
		self::assertSame( array( array(), array() ), array_map( static fn( ShelfLook $look ): array => $look->sizes, $listing->looks ) );
	}

	/**
	 * The brand chips in one row with "N more" (#98): the brands with the most looks come first, so those a desktop
	 * shows before "N more" are the step's biggest.
	 */
	public function test_the_brands_with_the_most_looks_come_first(): void {
		$tools   = array(
			new Option( Parts::of( array(), 801, 900, 'mob' ), array(), 1 ),
			new Option( Parts::of( array(), 802, 900, 'shorty' ), array(), 1 ),
			new Option( Parts::of( array(), 803, 900, 'shorty' ), array(), 1 ),
		);
		$shelved = array(
			801 => self::shelved( 81, 1 ),
			802 => self::shelved( 82, 2 ),
			803 => self::shelved( 83, 3 ),
		);
		$listing = self::tools( $tools, $shelved );
		self::assertSame( array( 'shorty', 'mob' ), array_map( static fn( Chip $chip ): string => $chip->value, $listing->groups[0]->chips ) );
	}

	// S1-15 (D-1122): a facet's values are ordered by their names folded, gathered from every part shelved.
	public function test_a_facets_values_are_ordered_by_the_names_folded_from_every_part(): void {
		[ $parts, $shelved ] = self::wheels();
		$with                = static fn( Shelved $one, array $folded ): Shelved => new Shelved( $one->product, $one->photo, $one->layer, $one->choices, $one->facets, $one->words, $one->own, $one->featured, $one->sales, $one->created, $one->name, $one->menuOrder, $folded );
		$shelved[301]        = $with( $shelved[301], array( 'pa_colour' => array( 'mint' => 'mint' ), Shelf::BRAND => array( 'spitfire' => 'aardvark' ) ) );
		$shelved[304]        = $with( $shelved[304], array( Shelf::BRAND => array( 'bones' => 'bones' ) ) );
		$listing             = self::list( SlotKey::WHEELS, $parts, $shelved );
		self::assertSame( Shelf::BRAND, $listing->groups[0]->name );
		self::assertSame( array( 'spitfire', 'bones' ), array_map( static fn( Chip $chip ): string => $chip->value, $listing->groups[0]->chips ), 'two looks each, so Spitfire, named Aardvark by the first part, comes before Bones, named by the fourth' );
	}

	public function test_a_part_the_shelf_knows_nothing_of_is_left_off(): void {
		[ $parts, $shelved ] = self::wheels();
		unset( $shelved[304] );
		// The rest are listed as before, only Formula Four's card gone (the 1.14.0 audit's TDOM-F5).
		self::assertSame(
			array(
				'10:1:0' => 301,
				'10:2:0' => 303,
			),
			self::cards( self::list( SlotKey::WHEELS, $parts, $shelved )->looks )
		);
	}

	// The previous release builds a step with six arguments (PreviousContainerTest): that step asks one width (#381).
	public function test_a_step_built_as_the_previous_release_builds_it_asks_one_width(): void {
		self::assertFalse( ( new ShelfStep( KitDocuments::kit(), SlotKey::DECK, Picks::none(), null, null, null ) )->every );
	}

	// The 1.14.0 rotation's ROT-D-2: each card's size was picked by the engine judging the look's parts again, and on
	// the risers step by the build's findings asked again a look, on parts the step's own pass had judged. Once that
	// pass is made, the shelf runs the rules the same number of times at 500 looks as at 5: on the risers step, the
	// findings once a step; on the wheels step, none.
	public function test_after_the_steps_own_pass_the_shelf_judges_no_part_again(): void {
		$runs  = static function ( string $slot, int $looks ): int {
			[ $engine, $counter ] = CountingRule::engine();
			$build                = Parts::picks( array( SlotKey::DECK => Builds::deck( '8.25' ), SlotKey::TRUCKS => Builds::truck( '144' ), SlotKey::WHEELS => Builds::wheel( '58' ) ) );
			$parts                = array();
			$shelved              = array();
			for ( $n = 0; $n < $looks; ++$n ) {
				$parts[]               = SlotKey::RISERS === $slot ? Parts::of( array( 'riser_thickness' => 0 === $n % 2 ? '0.125' : '0.25', 'set_size' => 2 ), 1000 + $n, 1000 + $n ) : self::wheel( 1000 + $n, '54', 1000 + $n );
				$shelved[ 1000 + $n ] = self::shelved( 1000 + $n, 1000 + $n );
			}
			$offered       = $engine->options( KitDocuments::kit(), $slot, $build, $parts )->offered;
			$counter->runs = 0;
			$listing       = ( new Shelf( new SizePicker( $engine ), 'best_selling', new JudgedSize( $engine ) ) )->of( KitDocuments::kit(), $slot, $build, $offered, null, null, $shelved, new ShelfAsk() );
			self::assertSame( $looks, $listing->offered, 'every look on the shelf' );
			return $counter->runs;
		};
		self::assertSame( $runs( SlotKey::RISERS, 5 ), $runs( SlotKey::RISERS, 500 ), 'risers: the findings once a step' );
		self::assertSame( 0, $runs( SlotKey::WHEELS, 500 ), 'wheels: no rule run' );
	}
}
