<?php
/**
 * The unit suite's graphic reviews.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Port;

use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphicReviews;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 release audit's ALL-K2-20: the fake's hold on a line reads the moment it is asked at, as
 * ReviewLockRepository's does: held for five minutes, then taken over from a request that stopped.
 */
#[CoversNothing]
final class InMemoryGraphicReviewsTest extends TestCase {

	public function test_a_hold_is_kept_five_minutes_then_taken_over(): void {
		$reviews = new InMemoryGraphicReviews();
		self::assertTrue( $reviews->lock( 40, 7, 1800000000 ) );
		self::assertFalse( $reviews->lock( 40, 7, 1800000299 ), 'held' );
		self::assertTrue( $reviews->lock( 40, 7, 1800000300 ), 'left by a request that stopped' );
		self::assertTrue( $reviews->lock( 40, 8, 1800000300 ), 'another line' );
		$reviews->unlock( 40, 7 );
		self::assertTrue( $reviews->lock( 40, 7, 1800000301 ), 'let go' );
	}
}
