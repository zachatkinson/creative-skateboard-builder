<?php
/**
 * The background jobs' retry schedule.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Service\RetryWait;
use PHPUnit\Framework\TestCase;

/**
 * The whole service read's W2-1 (D-3928): the reindex's and the import's retries doubled by one formula written three
 * ways; each job keeps its own first wait.
 */
final class RetryWaitTest extends TestCase {

	public function test_each_retry_waits_twice_as_long_as_the_one_before(): void {
		self::assertSame( array( 60, 120, 240, 480 ), array_map( static fn( int $failures ): int => RetryWait::after( 60, $failures ), array( 0, 1, 2, 3 ) ) );
		self::assertSame( 30, RetryWait::after( 30, 0 ), 'the job\'s own first wait' );
		self::assertSame( 60, RetryWait::after( 60, -1 ), 'no failure before is the first wait, never less' );
	}
}
