<?php
/**
 * The days a deck's own graphic adds to an order, as its checkout promised them.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Order;

use CreativeBranding\SkateboardBuilder\Order\PromisedDays;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 audit's ALL-F-2 (D-3424): the line's kept days win over the setting, and a line that keeps none, as one
 * placed before 1.11.0, reads the setting.
 */
final class PromisedDaysTest extends TestCase {

	public function test_the_kept_days_win_over_the_setting(): void {
		self::assertSame( 21, PromisedDays::of( '21', 5 ) );
		self::assertSame( 0, PromisedDays::of( '0', 5 ), 'a shop that added none at checkout added none' );
		self::assertSame( 120, PromisedDays::of( '120', 5 ) );
		self::assertSame( 21, PromisedDays::of( 21, 5 ), 'a line not saved yet holds the number set' );
	}

	public function test_a_line_that_keeps_no_days_reads_the_setting(): void {
		foreach ( array( '', null, false, -1, 1234, array( '21' ), ' 21', '21 ', '2.5', '-1', '1234', "21\n" ) as $kept ) {
			self::assertSame( 5, PromisedDays::of( $kept, 5 ), var_export( $kept, true ) );
		}
	}
}
