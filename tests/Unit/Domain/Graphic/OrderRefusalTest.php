<?php
/**
 * OrderRefusal.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\ArtSize;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\DeckSize;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\OrderRefusal;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PlacedArt;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Placement;
use PHPUnit\Framework\TestCase;

/**
 * Spec: Proof, rights, approval and the print file (A3): a build with the shopper's own graphic goes to the cart only on
 * a deck that takes it, sharp enough to print, with the proof and the rights both confirmed (D-2204).
 */
final class OrderRefusalTest extends TestCase {

	public function test_a_graphic_goes_to_the_cart_placed_sharp_enough_and_confirmed_twice(): void {
		$deck  = new DeckSize( 215900, 812800, array() );
		$sharp = PlacedArt::check( $deck, new ArtSize( 2550, 9600 ), new Placement( 0, 0, 215900, 0 ) );
		$soft  = PlacedArt::check( $deck, new ArtSize( 255, 960 ), new Placement( 0, 0, 215900, 0 ) );
		self::assertNull( OrderRefusal::of( $sharp, true, true ) );
		self::assertSame( OrderRefusal::Unconfirmed, OrderRefusal::of( $sharp, false, true ) );
		self::assertSame( OrderRefusal::Unconfirmed, OrderRefusal::of( $sharp, true, false ) );
		self::assertSame( OrderRefusal::Unconfirmed, OrderRefusal::of( $sharp, false, false ) );
		self::assertSame( OrderRefusal::TooSoft, OrderRefusal::of( $soft, true, true ), 'under 150 DPI, confirmed or not' );
		self::assertSame( OrderRefusal::TooSoft, OrderRefusal::of( $soft, false, false ) );
		self::assertSame( OrderRefusal::NotOnDeck, OrderRefusal::of( null, true, true ) );
		self::assertSame( array( 'cbuild_graphic_not_on_deck', 'cbuild_graphic_too_soft', 'cbuild_graphic_unconfirmed' ), array_column( OrderRefusal::cases(), 'value' ) );
	}

	public function test_the_least_resolution_that_may_be_ordered_is_taken(): void {
		$deck = new DeckSize( 215900, 812800, array() );
		// 150 DPI across 8.5 in.
		self::assertNull( OrderRefusal::of( PlacedArt::check( $deck, new ArtSize( 1275, 4800 ), new Placement( 0, 0, 215900, 0 ) ), true, true ) );
		self::assertSame( OrderRefusal::TooSoft, OrderRefusal::of( PlacedArt::check( $deck, new ArtSize( 1274, 4800 ), new Placement( 0, 0, 215900, 0 ) ), true, true ) );
	}
}
