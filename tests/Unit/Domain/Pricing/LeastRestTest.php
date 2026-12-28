<?php
/**
 * LeastRest.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Pricing;

use CreativeBranding\SkateboardBuilder\Domain\Fit\Option;
use CreativeBranding\SkateboardBuilder\Domain\Fit\SlotOptions;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Pricing\LeastRest;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Builds;
use PHPUnit\Framework\TestCase;

/**
 * Deck-alone mode's "Parts from" (#374, D-3815; the 1.13.0 whole read's F5-6 and F5-21): each slot's cheapest part in
 * stock among those that fit the deck, as the build charges it, summed.
 */
final class LeastRestTest extends TestCase {

	/**
	 * A grip sheet at a price, one to a build, in stock or not.
	 *
	 * @param int  $id      Its ID.
	 * @param int  $price   Its price, in minor units.
	 * @param bool $inStock Whether it is in stock.
	 */
	private static function grip( int $id, int $price, bool $inStock = true ): Option {
		$grip = Builds::grip( '9', $id );
		return new Option( new Part( $id, $grip->brand, $grip->specs, $price, $inStock ), array(), 1 );
	}

	public function test_each_slot_at_its_cheapest_part_in_stock_is_summed_as_the_build_charges_it(): void {
		$grip   = new SlotOptions( SlotKey::GRIP, array( self::grip( 701, 900 ), self::grip( 702, 700 ) ), array() );
		$wheels = new SlotOptions( SlotKey::WHEELS, array( new Option( Builds::wheel( '52' ), array(), 4 ) ), array() );
		self::assertSame( 700 + 4 * Builds::wheel( '52' )->price, LeastRest::of( array( $grip, $wheels ), 0 ) );
		self::assertSame( 0, LeastRest::of( array(), 0 ), 'no slot, nothing to add' );
	}

	public function test_the_build_discount_is_taken_off_each_part(): void {
		$grip = new SlotOptions( SlotKey::GRIP, array( self::grip( 701, 1000 ) ), array() );
		self::assertSame( 900, LeastRest::of( array( $grip ), 1000 ), '10 % off' );
	}

	public function test_a_part_out_of_stock_or_blocked_against_the_deck_is_no_least(): void {
		$sold    = new SlotOptions( SlotKey::GRIP, array( self::grip( 701, 100, false ), self::grip( 702, 900 ) ), array() );
		$blocked = new SlotOptions( SlotKey::GRIP, array( self::grip( 702, 900 ) ), array( self::grip( 703, 100 ) ) );
		self::assertSame( 900, LeastRest::of( array( $sold ), 0 ), 'out of stock' );
		self::assertSame( 900, LeastRest::of( array( $blocked ), 0 ), 'blocked against the deck' );
	}

	public function test_a_slot_with_no_part_in_stock_that_has_a_price_leaves_no_least(): void {
		$sold     = new SlotOptions( SlotKey::GRIP, array( self::grip( 701, 900, false ) ), array() );
		$unsized  = new SlotOptions( SlotKey::GRIP, array( new Option( Builds::grip( '9', 701 ), array(), null ) ), array() );
		$priced   = new SlotOptions( SlotKey::GRIP, array( self::grip( 702, 900 ) ), array() );
		$hidden   = new SlotOptions( SlotKey::GRIP, array(), array( self::grip( 703, 100 ) ) );
		$mixed    = new SlotOptions( SlotKey::GRIP, array( new Option( Builds::grip( '9', 704 ), array(), null ), self::grip( 705, 800 ) ), array() );
		self::assertNull( LeastRest::of( array( $priced, $sold ), 0 ), 'none in stock' );
		self::assertNull( LeastRest::of( array( $unsized ), 0 ), 'none with a price in a build' );
		self::assertNull( LeastRest::of( array( $hidden ), 0 ), 'every part blocked' );
		self::assertSame( 800, LeastRest::of( array( $mixed ), 0 ), 'one with no price beside one with a price' );
	}

	/**
	 * A part in stock but short of what a build takes, one truck where a build takes two, is no least: `Option::
	 * available()` is the one stock rule (D-3876), where `inStock` alone took the short pair's cost (the 1.14.0 audit's
	 * DOM-4). It covers a counted stock; a part with no stock counted is the tests above.
	 */
	public function test_a_part_short_of_the_quantity_a_build_takes_is_no_least(): void {
		$truck  = Builds::truck( '149' );
		$short  = new Option( new Part( 201, $truck->brand, $truck->specs, 1000, true, 1 ), array(), 2 );
		$dearer = new Option( new Part( 202, $truck->brand, $truck->specs, 3000, true, 10 ), array(), 2 );
		self::assertSame( 6000, LeastRest::of( array( new SlotOptions( SlotKey::TRUCKS, array( $short, $dearer ), array() ) ), 0 ) );
	}
}
