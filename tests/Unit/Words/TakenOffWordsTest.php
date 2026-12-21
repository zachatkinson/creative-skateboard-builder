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
 * Cowork's 1.12.0 review, #386 (D-3844).
 */
#[CoversClass( TakenOffWords::class )]
final class TakenOffWordsTest extends TestCase {

	public function test_the_note_says_nothing_was_refunded_and_gives_the_new_total(): void {
		self::assertSame( 'Nothing was refunded, as the order isn\'t paid. The deck and its tax came off the order, and its total is now $55.00.', TakenOffWords::note( '$55.00' ) );
	}
}
