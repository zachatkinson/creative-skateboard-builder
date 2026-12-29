<?php
/**
 * The takeover's words.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Words;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use CreativeBranding\SkateboardBuilder\Words\ListWords;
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
		self::assertSame( 'The build is in your cart. The deck already in your cart is now part of this build.', TakeOverWords::added( 'The build is in your cart.' ) );
	}

	// The 1.14.0 whole read's SRV-74: the builder's words were the review's sentence and the notice in one msgid.
	public function test_the_builder_says_the_reviews_words_then_the_notice_each_its_own_string(): void {
		self::assertSame( ListWords::sentences( 'Your cart has it.', TakeOverWords::notice() ), TakeOverWords::added( 'Your cart has it.' ) );
		self::assertSame( array(), SourceCode::holding( 'in your cart. The deck already' ) );
	}
}
