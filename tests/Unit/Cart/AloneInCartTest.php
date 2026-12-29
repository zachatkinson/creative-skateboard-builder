<?php
/**
 * The cart's decks bought alone with a graphic, read in one place.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Cart;

use CreativeBranding\SkateboardBuilder\Cart\AloneInCart;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicLine;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Placement;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 whole read's SRV-6: what the builder announces as the add is done (`AloneInCart::of()`) and what the cart
 * takes over (`DeckAloneTakeOver`) read the cart's lines through one loop, so the two cannot drift apart. The cart is
 * WooCommerce's: ArtRequiredCartTest proves both in wp-env.
 */
final class AloneInCartTest extends TestCase {

	public function test_one_loop_reads_the_lines_bought_alone_with_a_graphic(): void {
		self::assertSame( array( 'Cart/AloneInCart.php' ), SourceCode::matching( '/AloneLine::graphic\(\s*\$line\s*\)\?->token\s*===\s*\$token/' ) );
	}

	// The 1.14.0 whole read's SRV-86: the builder asked the cart itself, so the shop's cart learned to answer where
	// WooCommerce is not loaded, for the unit tests alone. The container gives the builder this check now.
	public function test_the_builder_is_given_the_check_and_the_cart_needs_no_guard_for_the_tests(): void {
		self::assertStringNotContainsString( 'AloneInCart', SourceCode::code( 'src/Front/BuilderExtras.php' ) );
		self::assertStringContainsString( '->withAlone( Cart\\AloneInCart::of( ... ) )', SourceCode::code( 'src/Wiring/Additions.php' ) );
		self::assertStringNotContainsString( "function_exists( 'WC' )", SourceCode::code( 'src/Support/ShopCart.php' ) );
	}

	// SRV-65: the deck-alone hook decided itself whether the add says the takeover.
	public function test_an_add_that_took_lines_over_says_so_unless_it_is_a_deck_bought_alone_again(): void {
		$line = new GraphicLine( 'tok', 1, 2, new Placement( 0, 0, 1000, 0 ), 300, 1000, 1000 );
		self::assertTrue( AloneInCart::told( array( 'a' ), null ) );
		self::assertFalse( AloneInCart::told( array( 'a' ), $line ) );
		self::assertFalse( AloneInCart::told( array(), null ) );
		self::assertStringNotContainsString( 'array() !== $over', SourceCode::code( 'src/Cart/DeckAloneHooks.php' ) );
	}
}
