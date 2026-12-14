<?php
/**
 * The statuses in which an order has ended.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\OrderEnd;
use PHPUnit\Framework\TestCase;

/**
 * The release audit's UPD-8 and P-3 (D-2837): one list, and the bin is not on it.
 */
final class OrderEndTest extends TestCase {

	public function test_a_cancelled_failed_or_refunded_order_has_ended_and_no_other(): void {
		self::assertSame( array( 'cancelled', 'failed', 'refunded' ), OrderEnd::STATUSES );
		foreach ( OrderEnd::STATUSES as $status ) {
			self::assertTrue( OrderEnd::is( $status ), $status );
		}
		foreach ( array( 'pending', 'processing', 'on-hold', 'completed', 'trash', 'wc-cancelled', '', '0' ) as $status ) {
			self::assertFalse( OrderEnd::is( $status ), $status );
		}
	}
}
