<?php
/**
 * NotRefundedWords.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Words;

use CreativeBranding\SkateboardBuilder\Words\NotRefundedWords;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The 1.13.0 audit's W5-1 (D-3871): the note where WooCommerce didn't refund a refused deck says what it said, or the
 * sentence alone where it said nothing, as the paid-back note does (D-3551).
 */
#[CoversClass( NotRefundedWords::class )]
final class NotRefundedWordsTest extends TestCase {

	public function test_the_note_says_what_woocommerce_said_or_the_sentence_alone(): void {
		self::assertSame( 'WooCommerce couldn\'t refund the deck, so the graphic is still waiting. It said: The amount is too much.', NotRefundedWords::note( 'The amount is too much.' ) );
		self::assertSame( 'WooCommerce couldn\'t refund the deck, so the graphic is still waiting.', NotRefundedWords::note( '' ) );
	}
}
