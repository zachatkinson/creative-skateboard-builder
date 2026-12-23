<?php
/**
 * The takeover's words.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Words;

use CreativeBranding\SkateboardBuilder\Words\TakeOverWords;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * #415 (D-4077): a complete that takes over the deck bought alone says so, in the cart's notice and the builder's
 * status, in plain words.
 */
#[CoversClass( TakeOverWords::class )]
final class TakeOverWordsTest extends TestCase {

	public function test_the_cart_and_the_builder_say_the_deck_is_now_part_of_the_build(): void {
		self::assertSame( 'The deck already in your cart is now part of this build.', TakeOverWords::notice() );
		self::assertSame( 'The build is in your cart. The deck already in your cart is now part of this build.', TakeOverWords::added() );
	}
}
