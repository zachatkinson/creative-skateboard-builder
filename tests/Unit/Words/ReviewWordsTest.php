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
 * three; the notes the shopper is told; and the print file's outcome, CMYK not made said plainly (D-2206, D-2207).
 */
final class ReviewWordsTest extends TestCase {

	public function test_the_plugins_three_reasons_unless_the_shop_has_its_own(): void {
		self::assertSame(
			array(
				'The graphic uses art you don\'t own or have permission to print.',
				'The graphic is too low in resolution to print well on the deck.',
				'The graphic shows something the shop doesn\'t print.',
			),
			ReviewWords::reasons( PrintSettings::read( null ) )
		);
		self::assertSame( array( 'One', 'Two' ), ReviewWords::reasons( PrintSettings::read( array( 'graphic_refusals' => "One\nTwo" ) ) ) );
	}

	// D-2509: the order's note where the refund is recorded but the gateway can't send it.
	public function test_a_refund_paid_by_hand_is_said_to_staff(): void {
		self::assertSame( 'The deck\'s refund is recorded, but the payment method can\'t send it. Pay it back to the shopper yourself.', ReviewWords::byHand() );
	}

	public function test_where_a_review_stands_and_why_a_decision_was_not_taken(): void {
		self::assertSame( 'Waiting for approval. Nothing prints until you approve it.', ReviewWords::state( ReviewState::Pending ) );
		self::assertSame( 'Approved for print.', ReviewWords::state( ReviewState::Approved ) );
		self::assertSame( 'Refused, and the deck refunded.', ReviewWords::state( ReviewState::Refused ) );
		$said = array_map( static fn( ReviewRefusal $refusal ): string => ReviewWords::refused( $refusal ), ReviewRefusal::cases() );
		self::assertSame(
			array(
				'This order has no such deck with a graphic. Reload the order and try again.',
				'This graphic was decided already. Reload the order to see how.',
				'Choose a reason to refuse the graphic.',
				'Approve the graphic before its print file is made.',
				'WooCommerce couldn\'t refund the deck, so the graphic is still waiting. Check the order\'s notes, then try again.',
			),
			$said
		);
	}

	public function test_the_shoppers_notes(): void {
		self::assertSame( 'Your own graphic on Deck 8.5 is approved and goes to print.', ReviewWords::approved( 'Deck 8.5' ) );
		self::assertSame( 'The shop can\'t print your own graphic on Deck 8.5, and has refunded the deck. It is too soft.', ReviewWords::refusedNote( 'Deck 8.5', 'It is too soft.' ) );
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
}
