<?php
/**
 * What the shopper is told of the proof, the returns and the lead time.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Words;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\OrderRefusal;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\ReviewState;
use CreativeBranding\SkateboardBuilder\Words\ProofWords;
use PHPUnit\Framework\TestCase;

/**
 * Spec: Proof, rights, approval and the print file (A3): the returns notice before checkout, the lead time's added
 * days, how white prints, and why Add to cart is refused (D-2202 to D-2204).
 */
final class ProofWordsTest extends TestCase {

	public function test_the_returns_notice_and_the_cart_lines_words(): void {
		self::assertSame( 'A one-off deck can\'t be returned unless it arrives faulty.', ProofWords::returns() );
		self::assertSame( 'Printed once the shop approves it. A one-off deck can\'t be returned unless it arrives faulty.', ProofWords::line( 0 ) );
		self::assertSame( 'Your own graphic', ProofWords::own(), 'the line\'s label, and its picture\'s alt text (D-2815)' );
	}

	// The release audit's ALL-S-1 (D-2904): the cart's deck line says the days too, as the order's line says them
	// while its review waits, and none where the shop's one-off decks add none.
	public function test_the_cart_line_says_the_days_as_the_orders_line_does(): void {
		$said = 'Printed once the shop approves it. A one-off deck can\'t be returned unless it arrives faulty. The graphic adds 21 days, for the shop to check it and print the deck.';
		self::assertSame( $said, ProofWords::line( 21 ) );
		self::assertSame( ProofWords::ordered( ReviewState::Pending, false, 21 ), ProofWords::line( 21 ), 'one sentence for both' );
		self::assertSame( ProofWords::line( 0 ), ProofWords::line( -1 ), 'no days said for fewer than one' );
		self::assertSame( 'The shop approved it, and it goes to print. A one-off deck can\'t be returned unless it arrives faulty.', ProofWords::ordered( ReviewState::Approved, true, 0 ) );
	}

	// The proof has no label, so its sentence keeps "Your own graphic" (#366, D-3711).
	public function test_the_days_added_and_none_where_none_are(): void {
		self::assertSame( 'Your own graphic adds 21 days, for the shop to check it and print the deck.', ProofWords::lead( 21 ) );
		self::assertSame( 'Your own graphic adds 1 day, for the shop to check it and print the deck.', ProofWords::lead( 1 ) );
		self::assertSame( '', ProofWords::lead( 0 ) );
		self::assertSame( '', ProofWords::lead( -1 ) );
		self::assertStringNotContainsString( 'Your own graphic', ProofWords::line( 21 ), 'the line\'s note, under its label' );
		self::assertStringEndsWith( 'The graphic adds 1 day, for the shop to check it and print the deck.', ProofWords::line( 1 ) );
		self::assertStringEndsWith( 'The graphic adds 1 day, for the shop to print the deck.', ProofWords::ordered( ReviewState::Approved, true, 1 ) );
	}

	// The 1.10.0 walkthrough's D-2 (D-2817): the order's deck line read only "Deck: Builder test deck 8.0 × 1".
	public function test_the_orders_deck_line_says_where_the_graphic_stands_the_returns_notice_and_the_days(): void {
		$returns = 'A one-off deck can\'t be returned unless it arrives faulty.';
		// Cowork's 1.11.0 review, #366 (D-3711): the line's label is "Your own graphic", so its sentence doesn't name it again.
		$days    = 'The graphic adds 21 days, for the shop to check it and print the deck.';
		self::assertSame( 'Printed once the shop approves it. ' . $returns . ' ' . $days, ProofWords::ordered( ReviewState::Pending, true, 21 ) );
		// The pre-audit walkthrough's defect 14 (D-3291): once approved, the check is done, and the days are the print's.
		self::assertSame( 'The shop approved it, and it goes to print. ' . $returns . ' The graphic adds 21 days, for the shop to print the deck.', ProofWords::ordered( ReviewState::Approved, true, 21 ) );
		self::assertSame( 'Printed once the shop approves it. ' . $returns, ProofWords::ordered( ReviewState::Pending, true, 0 ), 'no days, and no space after' );
		self::assertSame( 'The shop can\'t print it, and has refunded the deck.', ProofWords::ordered( ReviewState::Refused, true, 21 ), 'a refused deck isn\'t printed: no days and nothing to return' );
		self::assertSame( 'The shop can\'t print it. Nothing was taken for the deck, so there is nothing to refund. The deck comes off what you pay.', ProofWords::ordered( ReviewState::Refused, false, 21 ) );
	}

	// The walkthrough's D-7 (D-3133): a refusal on a payment method that can't send refunds, which the shop pays back.
	public function test_a_refused_deck_the_shop_pays_back_by_hand_says_so(): void {
		self::assertSame( 'The shop can\'t print it, and will pay you back for the deck.', ProofWords::ordered( ReviewState::Refused, true, 21, true ) );
		self::assertSame( 'The shop can\'t print it. Nothing was taken for the deck, so there is nothing to refund. The deck comes off what you pay.', ProofWords::ordered( ReviewState::Refused, false, 21, true ), 'nothing taken, nothing to pay back' );
		self::assertSame( ProofWords::line( 21 ), ProofWords::ordered( ReviewState::Pending, true, 21, true ) );
	}

	// The pre-audit walkthrough's defect 6 (D-3291): an approval on an order not paid said "it goes to print" on the deck's
	// line, under the email's "once your payment is received". The line says the same as the email's lead.
	public function test_an_approved_deck_on_an_order_not_paid_goes_to_print_once_paid(): void {
		$returns = 'A one-off deck can\'t be returned unless it arrives faulty.';
		self::assertSame( 'The shop approved it. It goes to print once your payment is received. ' . $returns . ' The graphic adds 21 days, for the shop to print the deck.', ProofWords::ordered( ReviewState::Approved, true, 21, false, false, false ) );
		self::assertSame( 'The shop approved it. It goes to print once your payment is received. ' . $returns, ProofWords::ordered( ReviewState::Approved, true, 0, false, false, false ) );
		self::assertSame( ProofWords::ordered( ReviewState::Approved, true, 21 ), ProofWords::ordered( ReviewState::Approved, true, 21, false, false, true ), 'paid unless said' );
		self::assertSame( ProofWords::line( 21 ), ProofWords::ordered( ReviewState::Pending, true, 21, false, false, false ), 'waiting: the same paid or not' );
		self::assertSame( 'The shop can\'t print it, and has refunded the deck.', ProofWords::ordered( ReviewState::Refused, true, 21, false, false, false ) );
	}

	public function test_how_white_prints(): void {
		self::assertSame( 'White in your graphic prints white.', ProofWords::white( true ) );
		self::assertSame( 'White in your graphic isn\'t printed, so the wood shows through, as the proof shows.', ProofWords::white( false ) );
	}

	public function test_each_refusal_says_what_to_do(): void {
		self::assertStringStartsWith( 'Your graphic isn\'t on this deck any more.', ProofWords::refused( OrderRefusal::NotOnDeck ) );
		// #323 (D-3182): the editor's own controls, never a larger image; and the boxes are two or three.
		self::assertSame( 'Your graphic is too low in resolution to print at this size. On the deck step, Smaller or Fit to deck makes it sharper.', ProofWords::refused( OrderRefusal::TooSoft ) );
		// Cowork's 1.11.0 review, #364 (D-3710): where Fit to deck would make it no sharper, Smaller alone, as the proof
		// under it says (D-3297).
		self::assertSame( 'Your graphic is too low in resolution to print at this size. On the deck step, Smaller makes it sharper.', ProofWords::refused( OrderRefusal::TooSoft, false ) );
		self::assertSame( ProofWords::refused( OrderRefusal::TooSoft ), ProofWords::refused( OrderRefusal::TooSoft, true ), 'both named unless told' );
		self::assertSame( ProofWords::refused( OrderRefusal::NotOnDeck ), ProofWords::refused( OrderRefusal::NotOnDeck, false ), 'the rule speaks to the resolution alone' );
		self::assertSame( 'Tick the box to say you have checked how your graphic prints and that you may print it.', ProofWords::refused( OrderRefusal::Unconfirmed ) );
	}

	// The 1.12.0 walkthrough, defect 5: an assembled board waits for its refused deck, as the email says, in the email's words.
	public function test_a_refused_deck_of_an_assembled_board_says_the_board_waits(): void {
		$waits = 'Your board waits for its deck, as the shop can\'t assemble it without one.';
		self::assertSame( 'The shop can\'t print it, and has refunded the deck. ' . $waits, ProofWords::ordered( ReviewState::Refused, true, 21, false, false, true, true ) );
		self::assertSame( 'The shop can\'t print it, and will pay you back for the deck. ' . $waits, ProofWords::ordered( ReviewState::Refused, true, 21, true, false, true, true ) );
		self::assertSame( 'The shop can\'t print it. Nothing was taken for the deck, so there is nothing to refund. The deck comes off what you pay. ' . $waits, ProofWords::ordered( ReviewState::Refused, false, 21, false, false, true, true ) );
		self::assertSame( ProofWords::ordered( ReviewState::Refused, true, 21 ), ProofWords::ordered( ReviewState::Refused, true, 21, false, false, true, false ), 'not assembled unless told' );
		self::assertSame( ProofWords::line( 21 ), ProofWords::ordered( ReviewState::Pending, true, 21, false, false, true, true ), 'only a refusal says it' );
	}
}
