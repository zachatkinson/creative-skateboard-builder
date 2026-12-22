<?php
/**
 * A deck that takes the shopper's graphic goes to the cart only with it (#373).
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Service\ArtRequired;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphics;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use PHPUnit\Framework\TestCase;

/**
 * #373 (Zach, 20 Dec; D-3808): a deck that takes the shopper's graphic, in a kit that offers one, is sold only with its
 * artwork. A deck without the tick, or one no kit offering a graphic lists as a deck, is a plain blank.
 */
final class ArtRequiredTest extends TestCase {

	/**
	 * The rule over a shop of two kits, 7 offering a graphic and 8 not; decks 101 and 102, 101 taking a graphic, and
	 * 301, ticked but listed as wheels.
	 *
	 * @param list<int> $offering The kits whose switch is on.
	 */
	private static function rule( array $offering = array( 7 ) ): ArtRequired {
		$kits = new InMemoryKits();
		$kits->add( 7, Shop::kit(), Shop::parts() );
		$kits->add( 8, Shop::kit(), Shop::parts() );
		$kits->slotsOf   = array(
			101 => array( SlotKey::DECK ),
			102 => array( SlotKey::DECK ),
			301 => array( SlotKey::WHEELS ),
		);
		$decks           = new InMemoryGraphics();
		$decks->offering = $offering;
		$decks->takers   = array( 101, 301 );
		return new ArtRequired( $kits, $decks );
	}

	public function test_a_deck_that_takes_a_graphic_in_a_kit_that_offers_one_is_refused_bare(): void {
		self::assertTrue( self::rule()->bare( 101 ) );
		self::assertTrue( self::rule( array( 8 ) )->bare( 101 ), 'any kit that offers one' );
		self::assertSame( array( 7, 8 ), self::rule( array( 7, 8 ) )->kits( 101 ), 'each kit that sells it so' );
		self::assertSame( array(), self::rule()->kits( 102 ) );
	}

	public function test_a_plain_blank_a_part_that_is_no_deck_and_a_kit_with_the_switch_off_are_not(): void {
		self::assertFalse( self::rule()->bare( 102 ), 'no tick: a plain blank' );
		self::assertFalse( self::rule()->bare( 301 ), 'ticked, but listed as no deck' );
		self::assertFalse( self::rule( array() )->bare( 101 ), 'no kit offers a graphic' );
		self::assertFalse( self::rule()->bare( 0 ), 'no product' );
	}

	public function test_a_complete_asks_for_artwork_on_a_deck_that_takes_it_in_a_kit_that_offers_it(): void {
		self::assertTrue( self::rule()->asked( 7, 101 ) );
		self::assertFalse( self::rule()->asked( 8, 101 ), 'the kit offers none' );
		self::assertFalse( self::rule()->asked( 7, 102 ), 'a plain blank' );
		self::assertFalse( self::rule()->asked( 7, 0 ), 'no deck picked' );
	}
}
