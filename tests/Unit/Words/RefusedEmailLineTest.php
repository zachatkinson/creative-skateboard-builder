<?php
/**
 * RefusedEmailLine.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Words;

use CreativeBranding\SkateboardBuilder\Words\RefusedEmailLine;
use PHPUnit\Framework\TestCase;

/**
 * The 1.12.0 diff audit, UX-1 (D-3761): the refused email said what became of the deck's price in its own line and
 * again in the deck's line in the order's details below it. Its own line now says only that the shop can't print the
 * graphic, and why.
 */
final class RefusedEmailLineTest extends TestCase {

	public function test_the_refused_email_leaves_what_became_of_the_decks_price_to_the_order_details(): void {
		$line = RefusedEmailLine::of( 'Too soft.' );
		foreach ( array( 'has refunded the deck', 'will pay you back for the deck', 'Nothing was taken for the deck, so there is nothing to refund.' ) as $said ) {
			self::assertSame( 0, substr_count( $line, $said ), $said );
		}
		self::assertSame( 'The shop can\'t print your graphic. Too soft.', $line );
	}
}
