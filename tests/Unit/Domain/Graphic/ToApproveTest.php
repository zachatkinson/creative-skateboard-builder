<?php
/**
 * Whether an order waits for staff, and which orders the list of them reads.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Review;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\ToApprove;
use DateTimeImmutable;
use DateTimeZone;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * #391 (D-4065): the flag's rule and the list's statuses.
 */
final class ToApproveTest extends TestCase {

	public function test_an_order_waits_while_any_line_waits_and_not_once_each_is_decided(): void {
		$at       = new DateTimeImmutable( '2026-12-20 10:00:00', new DateTimeZone( 'UTC' ) );
		$waiting  = Review::pending()->toArray();
		$approved = Review::pending()->approve( 3, $at )?->toArray();
		$refused  = Review::pending()->refuse( 'blurry', 3, $at )?->toArray();
		self::assertTrue( ToApprove::waits( $waiting ) );
		self::assertTrue( ToApprove::waits( $approved, $waiting ), 'a second line still waits' );
		self::assertTrue( ToApprove::waits( $refused, $approved, $waiting ) );
		self::assertFalse( ToApprove::waits( $approved, $refused ), 'each line decided' );
		self::assertFalse( ToApprove::waits(), 'no line' );
		self::assertFalse( ToApprove::waits( '', null, array( 'state' => 'waiting' ) ), 'nothing that reads as a review' );
	}

	public function test_the_list_reads_placed_orders_and_keeps_a_status_the_shop_added(): void {
		self::assertSame(
			array( 'wc-processing', 'wc-on-hold', 'wc-completed', 'wc-shipped' ),
			ToApprove::listed( array( 'wc-pending', 'wc-processing', 'wc-on-hold', 'wc-completed', 'wc-cancelled', 'wc-refunded', 'wc-failed', 'wc-shipped' ) )
		);
		self::assertSame( array( 'processing', 'wc-pendingish' ), ToApprove::listed( array( 'pending', 'processing', 'failed', 'wc-pendingish' ) ), 'with wc- or without' );
		self::assertSame( array(), ToApprove::listed( array() ) );
	}

	// The 1.14.0 whole read's DOM-20: whether a review waits is Review::decided()'s, read nowhere else from its state.
	public function test_only_the_review_says_from_its_state_whether_it_is_decided(): void {
		self::assertSame( array( 'Domain/Graphic/Review.php' ), SourceCode::matching( '/ReviewState::Pending\s*[!=]==\s*[^;]*->state\b/' ) );
	}
}
