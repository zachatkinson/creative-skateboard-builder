<?php
/**
 * LimitAnswer: the rate limit's code is written once.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Rest;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 audit's ADM-405: the routes' 429 reads `GraphicForm::LIMITED`, the code the upload form names, and the
 * public API's snapshot reads it there. What the answer holds is the routes' integration tests'.
 */
final class LimitAnswerTest extends TestCase {

	public function test_the_rate_limits_code_is_written_once(): void {
		self::assertSame( array( 'Front/GraphicForm.php' ), SourceCode::holding( "'cbuild_rate_limited'" ) );
	}
}
