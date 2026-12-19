<?php
/**
 * What staff and the shopper are told of a graphic's review and its print file.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Words;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintSettings;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\ReviewRefusal;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\ReviewState;
use CreativeBranding\SkateboardBuilder\Service\PrintOutcome;
use CreativeBranding\SkateboardBuilder\Words\ReviewWords;
use PHPUnit\Framework\TestCase;

/**
 * Spec: Proof, rights, approval and the print file (A3): the reasons staff choose from, the shop's own or the plugin's
 * three; the notes the shopper is told; and the print file's outcome, each naming the deck (D-2206, D-2207; CMYK's outcome went with D-2503).
 */
final class ReviewWordsTest extends TestCase {

	public function test_the_plugins_three_reasons_unless_the_shop_has_its_own(): void {
		$own = array(
			'The graphic uses art you don\'t own or have permission to print.',
			'The graphic is too low in resolution to print well on the deck.',
			'The graphic shows something the shop doesn\'t print.',
		);
		self::assertSame( $own, ReviewWords::kept( PrintSettings::read( null ) ) );
		self::assertSame( array( 'One', 'Two' ), ReviewWords::kept( PrintSettings::read( array( 'graphic_refusals' => "One\nTwo" ) ) ) );
		// A4's audit, F4 and F9 (D-2694): each offered by a key of the reason as kept, shown in the request's language.
		$keys = array_map( ReviewWords::key( ... ), $own );
		self::assertSame( array_combine( $keys, $own ), ReviewWords::reasons( PrintSettings::read( null ) ) );
		self::assertSame( 16, strlen( $keys[0] ) );
		self::assertSame( substr( hash( 'sha256', 'One' ), 0, 16 ), ReviewWords::key( 'One' ) );
		self::assertSame( $own[1], ReviewWords::chosen( PrintSettings::read( null ), $keys[1] ) );
		self::assertSame( '', ReviewWords::chosen( PrintSettings::read( array( 'graphic_refusals' => "One\nTwo" ) ), $keys[1] ), 'a key from before the shop changed its reasons' );
		self::assertSame( 'Two', ReviewWords::chosen( PrintSettings::read( array( 'graphic_refusals' => "One\nTwo" ) ), ReviewWords::key( 'Two' ) ) );
		foreach ( $own as $kept ) {
			self::assertSame( $kept, ReviewWords::told( $kept ) );
		}
		self::assertSame( 'Our own words.', ReviewWords::told( 'Our own words.' ) );
	}

	// The 1.10.0 audit's UX-5 (D-2926): the shop's own reasons are in one language, so another plugin may say each in
	// its reader's. The answer is plain text, and one that is no text keeps the reason.
	public function test_another_plugin_may_say_a_reason_in_its_readers_language(): void {
		$kept  = ReviewWords::kept( PrintSettings::read( null ) )[0];
		$asked = array();
		$GLOBALS['cbuild_test_translations'] = array( $kept => 'Un' );
		$GLOBALS['cbuild_test_filters']      = array(
			'cbuild_graphic_reason' => static function ( string $told, string $as_kept ) use ( &$asked ): mixed {
				$asked[] = array( $told, $as_kept );
				return match ( $as_kept ) {
					'Not on our decks.' => " <b>Pas sur nos planches.</b>\n",
					'No answer.'        => null,
					'Empty.'            => ' <i></i> ',
					default             => $told . ' (filtered)',
				};
			},
		);
		try {
			self::assertSame( 'Pas sur nos planches.', ReviewWords::told( 'Not on our decks.' ), 'plain text: tags stripped, trimmed' );
			self::assertSame( 'No answer.', ReviewWords::told( 'No answer.' ) );
			self::assertSame( 'Empty.', ReviewWords::told( 'Empty.' ), 'an answer with no words keeps the reason' );
			self::assertSame( 'Un (filtered)', ReviewWords::told( $kept ), 'the plugin\'s own arrives translated' );
			self::assertSame( array( array( 'Not on our decks.', 'Not on our decks.' ), array( 'No answer.', 'No answer.' ), array( 'Empty.', 'Empty.' ), array( 'Un', $kept ) ), $asked, 'asked with the reason as told and as kept' );
			self::assertSame( array( ReviewWords::key( 'Not on our decks.' ) => 'Pas sur nos planches.' ), ReviewWords::reasons( PrintSettings::read( array( 'graphic_refusals' => 'Not on our decks.' ) ) ), 'staff choose from them as told, by the key of each as kept' );
		} finally {
			unset( $GLOBALS['cbuild_test_translations'], $GLOBALS['cbuild_test_filters'] );
		}
	}

	public function test_the_plugins_reasons_are_told_in_the_readers_language_and_the_shops_as_written(): void {
		// D-2694: kept in English, translated where read.
		$kept = ReviewWords::kept( PrintSettings::read( null ) );
		self::assertCount( 3, $kept );
		$GLOBALS['cbuild_test_translations'] = array_combine( $kept, array( 'Un', 'Deux', 'Trois' ) );
		try {
			self::assertSame( array( 'Un', 'Deux', 'Trois' ), array_map( ReviewWords::told( ... ), $kept ) );
			self::assertSame( 'Not on our decks.', ReviewWords::told( 'Not on our decks.' ) );
			self::assertSame( array( 'Un', 'Deux', 'Trois' ), array_values( ReviewWords::reasons( PrintSettings::read( null ) ) ) );
		} finally {
			unset( $GLOBALS['cbuild_test_translations'] );
		}
	}

	// D-2509: the order's note where the refund is recorded but the gateway can't send it.
	public function test_a_refund_paid_by_hand_is_said_to_staff(): void {
		// #330 (D-3176): no refund is recorded at the refusal; staff pay it, then mark it.
		self::assertSame( 'The deck isn\'t refunded yet, as the payment method can\'t send refunds. Pay the shopper back yourself, then press Mark as paid back in the Your own graphic box, which records the refund.', ReviewWords::byHand() );
	}

	public function test_where_a_review_stands_and_why_a_decision_was_not_taken(): void {
		self::assertSame( 'Waiting for approval. Nothing prints until you approve it.', ReviewWords::state( ReviewState::Pending ) );
		self::assertSame( 'Approved for print.', ReviewWords::state( ReviewState::Approved ) );
		self::assertSame( 'Refused, and the deck refunded.', ReviewWords::state( ReviewState::Refused ) );
		self::assertSame( 'Refused. Nothing was refunded, as the order isn\'t paid.', ReviewWords::state( ReviewState::Refused, false ) );
		self::assertSame( 'Approved for print.', ReviewWords::state( ReviewState::Approved, false ) );
		// Walkthrough D-7 (D-2826): a refund the payment method can't send says plainly nothing was paid back.
		self::assertSame( 'Refused. Nothing was paid back, as the payment method can\'t send refunds. Pay the shopper back yourself, then mark it paid back.', ReviewWords::state( ReviewState::Refused, true, true ) );
		// #331 (D-3252): once marked, the day it was paid back, and nothing more to do.
		self::assertSame( 'Refused. Paid back on 12 December 2026.', ReviewWords::state( ReviewState::Refused, true, true, '12 December 2026' ) );
		self::assertSame( 'Refused, and the deck refunded.', ReviewWords::state( ReviewState::Refused, true, false, '12 December 2026' ), 'a gateway\'s refund is never marked' );
		self::assertSame( 'Refused. Nothing was refunded, as the order isn\'t paid.', ReviewWords::state( ReviewState::Refused, false, true ) );
		self::assertSame( ReviewWords::state( ReviewState::Refused, true, true ), ReviewWords::paidBack(), 'the notice says the same' );
		$said = array_map( static fn( ReviewRefusal $refusal ): string => ReviewWords::refused( $refusal ), ReviewRefusal::cases() );
		self::assertSame(
			array(
				'This order has no such deck with a graphic. Reload the order and try again.',
				'This graphic was decided already. Reload the order to see how.',
				'Choose a reason to refuse the graphic.',
				'Approve the graphic before its print file is made.',
				'WooCommerce couldn\'t refund the deck, so the graphic is still waiting. Check the order\'s notes, then try again.',
				'This graphic is being approved or refused in another window. Reload the order in a moment to see how it went.',
				'This order is cancelled, failed or refunded, so its graphic isn\'t printed.',
			),
			$said
		);
	}

	public function test_the_refusal_button_says_how_the_deck_is_paid_back(): void {
		// The release walkthrough's note 2 (D-3161): the words the box says once the refusal is made.
		self::assertSame( 'Refuse and refund the deck', ReviewWords::refuse( true, false ) );
		self::assertSame( 'Refuse; pay the shopper back by hand', ReviewWords::refuse( true, true ) );
		self::assertSame( 'Refuse; nothing to refund, as the order isn\'t paid', ReviewWords::refuse( false, false ) );
		self::assertSame( 'Refuse; nothing to refund, as the order isn\'t paid', ReviewWords::refuse( false, true ) );
	}

	// Cowork's 1.11.0 review, #367 (D-3712): the notes are private, for staff, so they speak of the shopper, not to them,
	// don't put the label "your own graphic" before the deck's name, and an approval on an order not paid prints once it
	// is paid (D-3291, #349).
	public function test_the_staffs_notes_of_the_decision(): void {
		self::assertSame( 'The shopper\'s graphic for Deck 8.5 is approved and goes to print.', ReviewWords::approved( 'Deck 8.5' ) );
		self::assertSame( ReviewWords::approved( 'Deck 8.5' ), ReviewWords::approved( 'Deck 8.5', true ), 'paid unless told' );
		self::assertSame( 'The shopper\'s graphic for Deck 8.5 is approved. It goes to print once the order is paid.', ReviewWords::approved( 'Deck 8.5', false ) );
		self::assertSame( 'The shopper\'s graphic for Deck 8.5 is refused, and the deck is refunded. Reason given to the shopper: “It is too soft.”', ReviewWords::refusedNote( 'Deck 8.5', 'It is too soft.' ) );
		self::assertSame( 'The shopper\'s graphic for Deck 8.5 is refused. Nothing was taken for the deck, so there is nothing to refund. Reason given to the shopper: “It is too soft.”', ReviewWords::refusedNote( 'Deck 8.5', 'It is too soft.', false ) );
		self::assertSame( 'The shopper\'s graphic for Deck 8.5 is refused, and the deck is to be paid back by hand. Reason given to the shopper: “It is too soft.”', ReviewWords::refusedNote( 'Deck 8.5', 'It is too soft.', true, true ), 'paid back by hand (D-2826)' );
		self::assertSame( ReviewWords::refusedNote( 'Deck 8.5', 'It is too soft.', false ), ReviewWords::refusedNote( 'Deck 8.5', 'It is too soft.', false, true ), 'nothing taken, nothing to pay back' );
		foreach ( array( ReviewWords::approved( 'Deck 8.5' ), ReviewWords::approved( 'Deck 8.5', false ), ReviewWords::refusedNote( 'Deck 8.5', 'Why.' ), ReviewWords::refusedNote( 'Deck 8.5', 'Why.', false ), ReviewWords::refusedNote( 'Deck 8.5', 'Why.', true, true ) ) as $note ) {
			self::assertDoesNotMatchRegularExpression( '/\b(?:your|you)\b/i', $note, 'said of the shopper, to staff' );
		}
		self::assertSame( 'Nothing was refunded, as the order isn\'t paid. Take the deck off the order before it is paid.', ReviewWords::unpaid() );
		self::assertSame( 'WooCommerce couldn\'t refund the deck, so the graphic is still waiting. It said: Declined.', sprintf( ReviewWords::notRefunded(), 'Declined.' ) );
	}

	public function test_each_print_outcome_names_the_deck(): void {
		$said = array();
		foreach ( PrintOutcome::cases() as $outcome ) {
			$said[ $outcome->value ] = ReviewWords::printed( $outcome, 'Deck 8.5' );
		}
		self::assertSame(
			array(
				'made'         => 'The print file for Deck 8.5 is made. Download it from the Your own graphic box.',
				'not_approved' => 'No print file was made for Deck 8.5, as its graphic isn\'t approved.',
				'missing'      => 'No print file was made for Deck 8.5: the shopper\'s graphic is gone from the server.',
				'too_large'    => 'No print file was made for Deck 8.5: at this resolution it is too large to make. Lower the print resolution in the settings, then make it again from the Your own graphic box.',
				'failed'       => 'No print file was made for Deck 8.5: the server couldn\'t read the graphic or write the file. Make it again from the Your own graphic box.',
				'no_memory'    => 'No print file was made for Deck 8.5: the server hasn\'t the memory to make it. Lower the print resolution in the settings, or ask the host for more memory or ImageMagick, then make it again from the Your own graphic box.',
				'past_side'    => 'No print file was made for Deck 8.5: it is larger than ImageMagick may draw on this server. Lower the print resolution in the settings, or ask the host to raise ImageMagick\'s width and height limits, then make it again from the Your own graphic box. Site Health says what the limits are.',
				'past_room'    => 'No print file was made for Deck 8.5: it takes more memory and disk space to draw than ImageMagick may use on this server. Lower the print resolution in the settings, or ask the host to raise ImageMagick\'s memory and disk limits, then make it again from the Your own graphic box. Site Health says more.',
				'no_space'     => 'No print file was made for Deck 8.5: the server hasn\'t the free space to keep it. Free some space on the host, ask the host for more, or lower Free space to keep in the settings, then make it again from the Your own graphic box.',
			),
			$said
		);
	}

	// The print file and memory (D-2504): the note says why, the file's size and the memory it needs.
	public function test_a_file_the_memory_has_no_room_for_is_said_with_its_size(): void {
		self::assertSame(
			'No print file was made for Deck 8.5: at 2,625 by 9,825 pixels it needs about 479 MB of memory, more than the server leaves for images. Lower the print resolution in the settings, or ask the host for more memory or ImageMagick, then make it again from the Your own graphic box.',
			ReviewWords::noMemory( 'Deck 8.5', 2625, 9825, 479 )
		);
	}

	// The 1.10.0 walkthrough's D-3 (D-2818): the Build box and the assembly ticket said nothing of a deck to be printed.
	public function test_the_workshop_is_told_the_deck_is_custom_printed_and_where_its_review_stands(): void {
		$custom = 'The deck is custom printed with the shopper\'s own graphic. ';
		// The pre-audit walkthrough's defect 15 (D-3294): a refused deck's ticket says the build's deck waits for the
		// shopper's choice, as the refusal email asks them for it (D-3254).
		$waits = ' The deck waits for the shopper to choose one of the shop\'s decks or order another graphic.';
		self::assertSame( $custom . 'Waiting for approval. Nothing prints until you approve it.', ReviewWords::workshop( ReviewState::Pending, true, false ) );
		self::assertSame( $custom . 'Waiting for approval. Nothing prints until you approve it.', ReviewWords::workshop( ReviewState::Pending, true, true ), 'a print file left by an earlier approval says nothing while it waits' );
		self::assertSame( $custom . 'Approved for print. Its print file isn\'t made yet.', ReviewWords::workshop( ReviewState::Approved, true, false ) );
		self::assertSame( $custom . 'Approved for print. Its print file is made.', ReviewWords::workshop( ReviewState::Approved, true, true ) );
		self::assertSame( $custom . 'Refused, and the deck refunded.' . $waits, ReviewWords::workshop( ReviewState::Refused, true, true ) );
		self::assertSame( $custom . 'Refused. Nothing was refunded, as the order isn\'t paid.' . $waits, ReviewWords::workshop( ReviewState::Refused, false, false ) );
		// The walkthrough's D-7 (D-3133): a refund recorded but not sent, which staff pay back, as the Your own graphic box says.
		self::assertSame( $custom . 'Refused. Nothing was paid back, as the payment method can\'t send refunds. Pay the shopper back yourself, then mark it paid back.' . $waits, ReviewWords::workshop( ReviewState::Refused, true, false, true ) );
		self::assertSame( $custom . 'Refused. Paid back on 12 December 2026.' . $waits, ReviewWords::workshop( ReviewState::Refused, true, false, true, '12 December 2026' ), 'the ticket says when (#331, D-3252)' );
		self::assertSame( $custom . 'Refused, and the deck refunded.' . $waits, ReviewWords::workshop( ReviewState::Refused, true, false, false ) );
	}
}
