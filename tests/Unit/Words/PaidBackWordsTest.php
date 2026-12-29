<?php
/**
 * PaidBackWords.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Words;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\PayBackRefusal;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use CreativeBranding\SkateboardBuilder\Words\ListWords;
use CreativeBranding\SkateboardBuilder\Words\PaidBackWords;
use PHPUnit\Framework\TestCase;

/**
 * #330 and #331 (D-3252): what staff are told of a deck paid back by hand.
 */
final class PaidBackWordsTest extends TestCase {

	public function test_staff_are_told_when_a_deck_was_paid_back_and_why_a_mark_was_not_taken(): void {
		self::assertSame( 'Refused. Paid back on 12 December 2026.', PaidBackWords::state( '12 December 2026' ) );
		self::assertSame( 'The shopper was paid back for the deck by hand, and its refund is recorded.', PaidBackWords::note() );
		self::assertSame( 'Marked as paid back. The deck\'s refund is recorded in WooCommerce.', PaidBackWords::done( false ) );
		// The 1.11.0 release audit's A-13 (D-3557): where WooCommerce's refund email goes, the notice says so.
		self::assertSame( 'Marked as paid back. The deck\'s refund is recorded in WooCommerce, and the shopper is emailed.', PaidBackWords::done( true ) );
		// The pre-audit walkthrough's defect 16 (D-3295): ticked before the mark is sent.
		self::assertSame( 'I have paid the shopper back for this deck.', PaidBackWords::confirm() );
		self::assertSame( 'WooCommerce couldn\'t record the deck\'s refund, so it isn\'t marked as paid back. It said: The amount is too much.', PaidBackWords::failed( 'The amount is too much.' ) );
		// The 1.11.0 release audit's A-11 (D-3551): where WooCommerce said nothing, as where the order or its line was gone
		// meanwhile, the note says no empty "It said:".
		self::assertSame( 'WooCommerce couldn\'t record the deck\'s refund, so it isn\'t marked as paid back.', PaidBackWords::failed( '' ) );
		self::assertSame(
			array(
				'This deck isn\'t one the shop pays back by hand. Reload the order to see where it stands.',
				'This deck was marked as paid back already. Reload the order to see when.',
				'This deck is being marked or decided in another window. Reload the order in a moment to see how it went.',
				'WooCommerce couldn\'t record the deck\'s refund, so it isn\'t marked as paid back. Check the order\'s notes, then try again.',
				'Tick the box to say you have paid the shopper back, then press Mark as paid back.',
			),
			array_map( static fn( PayBackRefusal $refusal ): string => PaidBackWords::refused( $refusal ), PayBackRefusal::cases() )
		);
	}

	// The 1.14.0 whole read's SRV-76: NotRecorded's refusal wrote failed()'s sentence again in its own msgid.
	public function test_a_refund_not_recorded_says_failed_then_what_to_do(): void {
		self::assertSame( ListWords::sentences( PaidBackWords::failed( '' ), 'Check the order\'s notes, then try again.' ), PaidBackWords::refused( PayBackRefusal::NotRecorded ) );
		self::assertSame( 1, substr_count( SourceCode::code( 'src/Words/PaidBackWords.php' ), 'so it isn\\\'t marked as paid back' ) );
	}
}
