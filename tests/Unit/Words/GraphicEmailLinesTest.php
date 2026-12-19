<?php
/**
 * GraphicEmailLines.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Words;

use CreativeBranding\SkateboardBuilder\Words\GraphicEmailLines;
use CreativeBranding\SkateboardBuilder\Words\RefusedLines;
use PHPUnit\Framework\TestCase;

/**
 * Cowork's 1.10.0 review, F9 (#351, D-3253): the emails don't name the deck, which the order's details below them do.
 */
final class GraphicEmailLinesTest extends TestCase {

	public function test_the_emails_say_the_decision_without_naming_the_deck(): void {
		self::assertSame( 'The shop approved your graphic, and your deck goes to print.', GraphicEmailLines::approved() );
		self::assertSame( 'The shop can\'t print your graphic, and has refunded the deck. Too soft.', GraphicEmailLines::refused( 'Too soft.', true, false ) );
		self::assertSame( 'The shop can\'t print your graphic, and will pay you back for the deck. Too soft.', GraphicEmailLines::refused( 'Too soft.', true, true ) );
		self::assertSame( 'The shop can\'t print your graphic. Nothing was taken for the deck, so there is nothing to refund. The deck comes off what you pay. Too soft.', GraphicEmailLines::refused( 'Too soft.', false, false ) );
		self::assertSame( 'The shop can\'t print your graphic. Nothing was taken for the deck, so there is nothing to refund. The deck comes off what you pay. Too soft.', GraphicEmailLines::refused( 'Too soft.', false, true ), 'nothing taken, nothing to pay back' );
	}

	public function test_the_refused_email_says_what_comes_next(): void {
		$deck = 'To get a deck, reply to this email to choose one of the shop\'s decks, or upload another graphic in the builder and order the deck again.';
		self::assertSame( array( 'The rest of your order goes ahead as ordered.', $deck ), GraphicEmailLines::next( true ) );
		self::assertSame( array( $deck ), GraphicEmailLines::next( false ), 'a deck ordered alone' );
		self::assertSame( GraphicEmailLines::next( true ), GraphicEmailLines::next( true, false ), 'not assembled unless told' );
	}

	// Cowork's 1.11.0 review, #365 (D-3713): an assembled board can't go ahead without its deck, so the email says the
	// board waits for it, as the Build box and the ticket say the deck waits (D-3294); the rest of the order, outside
	// the build, still goes ahead.
	public function test_the_refused_email_says_an_assembled_board_waits_for_its_deck(): void {
		$deck  = 'To get a deck, reply to this email to choose one of the shop\'s decks, or upload another graphic in the builder and order the deck again.';
		$waits = 'Your board waits for its deck, as the shop can\'t assemble it without one.';
		self::assertSame( array( $waits, $deck ), GraphicEmailLines::next( false, true ), 'the build alone' );
		self::assertSame( array( $waits, 'The rest of your order goes ahead as ordered.', $deck ), GraphicEmailLines::next( true, true ), 'more than the build' );
	}

	// The 1.12.0 walkthrough, defects 5 and 6: My account says the same two things as the email, from the one home.
	public function test_the_waiting_board_and_the_deck_coming_off_are_each_said_once(): void {
		self::assertSame( 'Your board waits for its deck, as the shop can\'t assemble it without one.', RefusedLines::waits() );
		self::assertSame( 'The deck comes off what you pay.', RefusedLines::takenOff() );
		self::assertSame( RefusedLines::waits(), GraphicEmailLines::next( false, true )[0] );
	}
}
