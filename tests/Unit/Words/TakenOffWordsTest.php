<?php
/**
 * The note where a refused deck comes off an order not paid.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Words;

use CreativeBranding\SkateboardBuilder\Words\TakenOffWords;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Cowork's 1.12.0 review, #386 (D-3844), and the 1.13.0 whole read's W5-3 (D-3910): the refused note just before it
 * already says nothing was taken, so this note says only what came off.
 */
#[CoversClass( TakenOffWords::class )]
final class TakenOffWordsTest extends TestCase {

	public function test_the_note_gives_the_new_total_and_leaves_the_refund_to_the_note_before_it(): void {
		self::assertSame( 'The deck and its tax came off the order, and its total is now $55.00.', TakenOffWords::note( '$55.00' ) );
		self::assertStringNotContainsString( 'refund', TakenOffWords::note( '$55.00' ), 'the refused note before it says there is nothing to refund' );
	}
}
