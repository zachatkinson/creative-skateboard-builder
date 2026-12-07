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
				'made_in_srgb' => 'The print file for Deck 8.5 is made in sRGB, not CMYK: CMYK needs ImageMagick on the server and a JPEG print file.',
				'not_approved' => 'No print file was made for Deck 8.5, as its graphic isn\'t approved.',
				'missing'      => 'No print file was made for Deck 8.5: the shopper\'s graphic is gone from the server.',
				'too_large'    => 'No print file was made for Deck 8.5: at this resolution it is too large to make. Lower the print resolution in the settings, then make it again from the Your own graphic box.',
				'failed'       => 'No print file was made for Deck 8.5: the server couldn\'t read the graphic or write the file. Make it again from the Your own graphic box.',
			),
			$said
		);
	}
}
