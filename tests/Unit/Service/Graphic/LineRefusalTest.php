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
use CreativeBranding\SkateboardBuilder\Tests\Support\KeptGraphics;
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
		$this->reviews = new InMemoryGraphicReviews();
		KeptGraphics::waiting( $this->reviews, self::ORDER, self::ITEM );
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

	// The 1.13.0 audit's W5-1 (D-3871): where the line was gone meanwhile, or the gateway said nothing, the refund that
	// failed says nothing, and the note was "It said: " with nothing after. The words are given as a closure, as the
	// paid-back note's are (D-3551), and say the sentence alone.
	public function test_a_refund_that_fails_saying_nothing_notes_no_empty_it_said(): void {
		$this->reviews->refunding   = false;
		$this->reviews->refusedWith = '';
		$said                       = static fn( string $said ): string => '' === $said ? 'No refund.' : 'No refund. It said: ' . $said;
		self::assertSame( ReviewRefusal::NotRefunded, $this->refusal->carry( self::ORDER, self::ITEM, self::refused( true, false ), 'by hand', 'failed %s', $said ) );
		self::assertSame( array( array( self::ORDER, 'No refund.', false ) ), $this->reviews->notes );
		$this->reviews->notes       = array();
		$this->reviews->refusedWith = 'The gateway refused.';
		$this->refusal->carry( self::ORDER, self::ITEM, self::refused( true, false ), 'by hand', 'failed %s', $said );
		self::assertSame( array( array( self::ORDER, 'No refund. It said: The gateway refused.', false ) ), $this->reviews->notes );
	}

	// The 1.13.0 release audit's SRV-2 (D-3871, amending D-3844): a deck refused on an order not paid comes off the
	// order's total as the refusal's last effect, here and not in GraphicApproval; a paid one is refunded instead, and a
	// refusal built without the take-off, as 1.12.0's GraphicApproval builds it, takes nothing off.
	public function test_a_line_not_paid_comes_off_the_orders_total_last_and_a_paid_one_does_not(): void {
		$off = new LineRefusal( $this->reviews, $this->reviews, $this->reviews, new GraphicRelease( $this->reviews, $this->holds, new FakeClock() ), $this->reviews, $this->reviews );
		self::assertNull( $off->carry( self::ORDER, self::ITEM, self::refused( false, false ), 'by hand', 'failed %s' ) );
		self::assertSame( array( array( self::ORDER, self::ITEM ) ), $this->reviews->takenOff );
		self::assertCount( 1, $this->holds->calls, 'after the graphic is let go' );
		$this->reviews->takenOff = array();
		KeptGraphics::waiting( $this->reviews, self::ORDER, self::ITEM );
		self::assertNull( $off->carry( self::ORDER, self::ITEM, self::refused( true, true ), 'by hand', 'failed %s' ) );
		self::assertSame( array(), $this->reviews->takenOff, 'a paid order is paid back' );
		KeptGraphics::waiting( $this->reviews, self::ORDER, self::ITEM );
		self::assertNull( $this->refusal->carry( self::ORDER, self::ITEM, self::refused( false, false ), 'by hand', 'failed %s' ) );
		self::assertSame( array(), $this->reviews->takenOff, 'without it, as 1.12.0' );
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
