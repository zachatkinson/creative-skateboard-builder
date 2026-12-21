<?php
/**
 * A failure as the log says it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Service\ThrownContext;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * The whole service read's W1-14 (D-3928): a failure's class and code, never its message, written by hand at each log.
 */
final class ThrownContextTest extends TestCase {

	public function test_a_failure_is_said_by_its_class_and_code_alone(): void {
		self::assertSame(
			array(
				'class' => RuntimeException::class,
				'code'  => 42,
			),
			ThrownContext::of( new RuntimeException( 'shopper+1@example.com said this', 42 ) )
		);
	}
}
