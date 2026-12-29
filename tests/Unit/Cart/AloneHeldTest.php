<?php
/**
 * The cart's decks bought alone with a graphic, read in one place.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Cart;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 whole read's SRV-6: what the builder announces as the add is done (`AloneHeld::of()`) and what the cart
 * takes over (`DeckAloneTakeOver`) read the cart's lines through one loop, so the two cannot drift apart. The cart is
 * WooCommerce's: ArtRequiredCartTest proves both in wp-env.
 */
final class AloneHeldTest extends TestCase {

	public function test_one_loop_reads_the_lines_bought_alone_with_a_graphic(): void {
		self::assertSame( array( 'Cart/AloneHeld.php' ), SourceCode::matching( '/AloneLine::graphic\(\s*\$line\s*\)\?->token\s*===\s*\$token/' ) );
	}
}
