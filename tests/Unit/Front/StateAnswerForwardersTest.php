<?php
/**
 * The state answer's words forwarders, kept for 1.6.0's callers alone.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * C-72 (D-1353): this release's code asks `OwnerWords` and `SizeWords` for words, not `StateAnswer`, whose forwarders
 * stayed for a request that began on 1.6.0 (D-208); the last two, `size()` and `label()`, went in 1.16.0 (D-4282).
 */
final class StateAnswerForwardersTest extends TestCase {

	/**
	 * The one guard of the four forwarders, over all of `src/`, read by `SourceCode` (the 1.11.0 release audit's
	 * ALL-K4-9, ALL-K5-3): OneOwnerTest held a copy over the front and the cart alone.
	 */
	public function test_no_code_asks_the_state_answer_for_words(): void {
		self::assertSame( array(), SourceCode::matching( '/\bStateAnswer::(sizeName|size|label|text)\(/' ), 'C-72: StateAnswer\\OwnerWords and StateAnswer\\SizeWords' );
		// Nor the class itself, through its own forwarder (the 1.14.0 whole read's FRT-205).
		self::assertDoesNotMatchRegularExpression( '/\bself::(sizeName|size|label|text)\(/', SourceCode::code( 'src/Front/StateAnswer.php' ) );
	}
}
