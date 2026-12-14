<?php
/**
 * Where the builder stops a shopper.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Service\StepStop;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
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
		// Every file of src/, read by SourceCode, comments left out (the 1.11.0 release audit's ALL-K5-16).
		self::assertSame( array( 'Front/Builder.php', 'Front/BuilderView/StepView.php' ), SourceCode::holding( 'StepStop::stops(' ) );
	}
}
