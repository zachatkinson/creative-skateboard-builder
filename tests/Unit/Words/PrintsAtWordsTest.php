<?php
/**
 * What the review box says a line's graphic prints at.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Words;

use CreativeBranding\SkateboardBuilder\Words\PrintsAtWords;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 audit's ALL-D-7 (D-3409), after #348 (D-3256): what it prints at once approved, what it would print at
 * while it waits, and nothing once refused, as nothing prints. `order-graphic.php` chose the sentence itself.
 */
final class PrintsAtWordsTest extends TestCase {

	public function test_an_approved_graphic_prints_a_waiting_one_would_and_a_refused_one_says_nothing(): void {
		self::assertSame( 'Prints at 1,200 DPI at its placed size.', PrintsAtWords::of( true, true, 1200 ) );
		self::assertSame( 'Would print at 300 DPI at its placed size, once approved.', PrintsAtWords::of( false, false, 300 ) );
		self::assertSame( '', PrintsAtWords::of( false, true, 300 ), 'refused' );
	}
}
