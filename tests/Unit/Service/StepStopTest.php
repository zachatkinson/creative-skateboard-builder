<?php
/**
 * Where the builder stops a shopper.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Service\StepStop;
use PHPUnit\Framework\TestCase;

/**
 * The 1.9.0 release audit's COH-B3-4 (D-2344): the server's landing and the step's Next stop on one rule.
 */
final class StepStopTest extends TestCase {

	public function test_a_required_step_with_nothing_counted_stops_and_no_other(): void {
		self::assertTrue( StepStop::stops( true, false ) );
		self::assertFalse( StepStop::stops( true, true ) );
		self::assertFalse( StepStop::stops( false, false ) );
		self::assertFalse( StepStop::stops( false, true ) );
	}

	public function test_the_landing_and_the_steps_next_ask_the_rule(): void {
		foreach ( array( 'Front/Builder.php', 'Front/BuilderView/StepView.php' ) as $file ) {
			self::assertStringContainsString( 'StepStop::stops(', (string) file_get_contents( dirname( __DIR__, 3 ) . '/src/' . $file ), $file );
		}
	}
}
