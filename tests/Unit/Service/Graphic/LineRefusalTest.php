<?php
/**
 * LineRefusal.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Review;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\ReviewRefusal;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\ReviewState;
use CreativeBranding\SkateboardBuilder\Service\GraphicRelease;
use CreativeBranding\SkateboardBuilder\Service\LineRefusal;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeGraphicHolds;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphicReviews;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 audit's ALL-C-4 (D-3333): a refusal's effects, once staff's decision is taken under the line's hold, are
 * their own job, tested here without the approval: the refund first, or the note where it goes by hand; then the
 * decision kept, the blank deck back in stock and the graphic let go. A refund that fails keeps nothing.
 */
#[CoversClass( LineRefusal::class )]
final class LineRefusalTest extends TestCase {

	private const ORDER = 40;

	private const ITEM = 7;

	private InMemoryGraphicReviews $reviews;

	private FakeGraphicHolds $holds;

	private LineRefusal $refusal;

	protected function setUp(): void {
		$this->reviews                                      = new InMemoryGraphicReviews();
		$this->reviews->orders[ self::ORDER ][ self::ITEM ] = array(
			'line'   => GraphicApprovalTest::line(),
			'review' => Review::pending(),
			'print'  => '',
		);
		$this->holds   = new FakeGraphicHolds();
		$this->refusal = new LineRefusal( $this->reviews, $this->reviews, $this->reviews, new GraphicRelease( $this->reviews, $this->holds, new FakeClock() ), $this->reviews );
	}

	public function test_a_paid_line_is_refunded_then_kept_refused_restocked_and_its_graphic_let_go(): void {
		self::assertNull( $this->refusal->carry( self::ORDER, self::ITEM, self::refused( true, false ), 'by hand', 'failed %s' ) );
		self::assertSame( array( array( self::ORDER, self::ITEM, 'Too soft', 'by hand' ) ), $this->reviews->refunds );
		self::assertSame( ReviewState::Refused, $this->reviews->orders[ self::ORDER ][ self::ITEM ]['review']->state );
		self::assertSame( array( array( self::ORDER, self::ITEM ) ), $this->reviews->restocked );
		self::assertCount( 1, $this->holds->calls, 'its graphic let go' );
		self::assertSame( array(), $this->reviews->notes );
	}

	public function test_a_line_paid_back_by_hand_records_no_refund_and_tells_staff(): void {
		self::assertNull( $this->refusal->carry( self::ORDER, self::ITEM, self::refused( true, true ), 'by hand', 'failed %s' ) );
		self::assertSame( array(), $this->reviews->refunds );
		self::assertSame( array( array( self::ORDER, 'by hand', false ) ), $this->reviews->notes );
		self::assertSame( ReviewState::Refused, $this->reviews->orders[ self::ORDER ][ self::ITEM ]['review']->state );
		self::assertSame( array( array( self::ORDER, self::ITEM ) ), $this->reviews->restocked );
	}

	public function test_a_line_not_paid_is_refunded_nothing_and_still_restocked(): void {
		self::assertNull( $this->refusal->carry( self::ORDER, self::ITEM, self::refused( false, false ), 'by hand', 'failed %s' ) );
		self::assertSame( array(), $this->reviews->refunds );
		self::assertSame( array(), $this->reviews->notes );
		self::assertSame( array( array( self::ORDER, self::ITEM ) ), $this->reviews->restocked );
	}

	public function test_a_refund_that_fails_keeps_nothing_and_notes_what_was_said(): void {
		$this->reviews->refunding = false;
		self::assertSame( ReviewRefusal::NotRefunded, $this->refusal->carry( self::ORDER, self::ITEM, self::refused( true, false ), 'by hand', 'failed %s' ) );
		self::assertSame( array( array( self::ORDER, 'failed The gateway refused.', false ) ), $this->reviews->notes );
		self::assertSame( ReviewState::Pending, $this->reviews->orders[ self::ORDER ][ self::ITEM ]['review']->state, 'the line still waits' );
		self::assertSame( array(), $this->reviews->restocked );
		self::assertSame( array(), $this->holds->calls );
	}

	/**
	 * A refusal of the line.
	 *
	 * @param bool $paid   Whether the order is paid.
	 * @param bool $byHand Whether its refund is paid back by hand.
	 */
	private static function refused( bool $paid, bool $byHand ): Review {
		$refused = Review::pending()->refuse( 'Too soft', 3, ( new FakeClock() )->now(), $paid, $byHand );
		self::assertNotNull( $refused );
		return $refused;
	}
}
