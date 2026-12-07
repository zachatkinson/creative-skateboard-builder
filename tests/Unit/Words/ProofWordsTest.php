<?php
/**
 * What the shopper is told of the proof, the returns and the lead time.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Words;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\OrderRefusal;
use CreativeBranding\SkateboardBuilder\Words\ProofWords;
use PHPUnit\Framework\TestCase;

/**
 * Spec: Proof, rights, approval and the print file (A3): the returns notice before checkout, the lead time's added
 * days, how white prints, and why Add to cart is refused (D-2202 to D-2204).
 */
final class ProofWordsTest extends TestCase {

	public function test_the_returns_notice_and_the_cart_lines_words(): void {
		self::assertSame( 'A one-off deck can\'t be returned unless it arrives faulty.', ProofWords::returns() );
		self::assertSame( 'Printed once the shop approves it. A one-off deck can\'t be returned unless it arrives faulty.', ProofWords::line() );
	}

	public function test_the_days_added_and_none_where_none_are(): void {
		self::assertSame( 'Your own graphic adds 21 days, for the shop to check it and print the deck.', ProofWords::lead( 21 ) );
		self::assertSame( 'Your own graphic adds 1 day, for the shop to check it and print the deck.', ProofWords::lead( 1 ) );
		self::assertSame( '', ProofWords::lead( 0 ) );
		self::assertSame( '', ProofWords::lead( -1 ) );
	}

	public function test_how_white_prints(): void {
		self::assertSame( 'White in your graphic prints white.', ProofWords::white( true ) );
		self::assertSame( 'White in your graphic isn\'t printed, so the wood shows through, as the proof shows.', ProofWords::white( false ) );
	}

	public function test_each_refusal_says_what_to_do(): void {
		self::assertStringStartsWith( 'Your graphic isn\'t on this deck any more.', ProofWords::refused( OrderRefusal::NotOnDeck ) );
		self::assertStringStartsWith( 'Your graphic is too low in resolution', ProofWords::refused( OrderRefusal::TooSoft ) );
		self::assertStringContainsString( 'tick both boxes', ProofWords::refused( OrderRefusal::Unconfirmed ) );
	}
}
