<?php
/**
 * GraphicPayBack.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\PaidBack;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PayBackRefusal;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Review;
use CreativeBranding\SkateboardBuilder\Service\GraphicPayBack;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakePaidBackLines;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphicReviews;
use CreativeBranding\SkateboardBuilder\Tests\Support\KeptGraphics;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;

/**
 * #330 and #331 (Zach, D-3176, D-3252): where the payment method can't refund, a refusal records no refund; once staff
 * pay the shopper back, the mark records it then, once, with who and when, and a refund made another way marks it too.
 */
final class GraphicPayBackTest extends TestCase {

	private const ORDER = 40;

	private const ITEM = 7;

	private const NOTE = 'Paid back.';

	private InMemoryGraphicReviews $reviews;

	private FakePaidBackLines $lines;

	private GraphicPayBack $payBack;

	protected function setUp(): void {
		$this->reviews = new InMemoryGraphicReviews();
		$this->lines   = new FakePaidBackLines();
		$this->payBack = new GraphicPayBack( $this->reviews, $this->lines, $this->reviews, new FakeClock(), $this->reviews );
		$this->line( self::ITEM, Review::pending()->refuse( 'Too soft.', 1, self::at(), true, true ) );
	}

	public function test_marking_a_refusal_owed_by_hand_records_its_refund_once_with_who_and_when(): void {
		self::assertTrue( $this->owed( self::ITEM ) );
		self::assertNull( $this->payBack->mark( self::ORDER, self::ITEM, 4, true, self::NOTE, self::failed( ... ) ) );
		self::assertSame( array( array( self::ORDER, self::ITEM, 'Too soft.' ) ), $this->lines->recorded, 'the refund, with the refusal\'s reason' );
		// The pre-audit walkthrough's defect 5 (D-3290): WooCommerce's refund email is sent as the refund is recorded, and
		// its deck line reads the mark, so the mark is kept first.
		self::assertSame( array( true ), $this->lines->markedAtRecord, 'marked before the refund is recorded' );
		self::assertSame( array( 4, '2027-01-15 08:00:00' ), self::kept( $this->lines->paidBack( self::ORDER, self::ITEM ) ) );
		self::assertSame( array( array( self::ORDER, self::NOTE, false ) ), $this->reviews->notes, 'staff\'s note, not the shopper\'s' );
		self::assertSame( array( 'lock', 'unlock' ), $this->reviews->locks, 'under the line\'s hold' );
		self::assertFalse( $this->owed( self::ITEM ) );
		self::assertSame( PayBackRefusal::Paid, $this->payBack->mark( self::ORDER, self::ITEM, 4, true, self::NOTE, self::failed( ... ) ), 'once' );
		self::assertCount( 1, $this->lines->recorded );
	}

	// The 1.11.0 release audit's A-8 (D-3548): staff's confirmation that they paid the shopper back is the mark's own rule,
	// held here, where the form's handler held it: without it nothing is held, kept, recorded or noted.
	public function test_a_mark_staff_have_not_confirmed_is_refused_and_records_nothing(): void {
		self::assertSame( PayBackRefusal::Unconfirmed, $this->payBack->mark( self::ORDER, self::ITEM, 4, false, self::NOTE, self::failed( ... ) ) );
		self::assertSame( array(), $this->reviews->locks, 'no hold taken' );
		self::assertSame( array(), $this->lines->recorded );
		self::assertSame( array(), $this->lines->marks );
		self::assertSame( array(), $this->reviews->notes );
		self::assertTrue( $this->owed( self::ITEM ), 'still owed' );
	}

	public function test_a_line_not_owed_by_hand_is_not_marked(): void {
		self::assertSame( PayBackRefusal::Missing, $this->payBack->mark( self::ORDER, 99, 4, true, self::NOTE, self::failed( ... ) ) );
		self::assertSame( array(), $this->reviews->locks, 'a line the order hasn\'t takes no hold' );
		$this->line( 8, Review::pending() );
		$this->line( 9, Review::pending()->refuse( 'Too soft.', 1, self::at() ) );
		foreach ( array( 'waiting' => 8, 'refunded by the gateway' => 9, 'not the order\'s' => 99 ) as $case => $item ) {
			self::assertFalse( $this->owed( $item ), $case );
			self::assertSame( PayBackRefusal::Missing, $this->payBack->mark( self::ORDER, $item, 4, true, self::NOTE, self::failed( ... ) ), $case );
		}
		self::assertSame( array(), $this->lines->recorded );
		self::assertSame( array(), $this->lines->marks );
	}

	public function test_a_line_held_by_another_press_is_busy_and_a_line_gone_meanwhile_is_missing(): void {
		$this->reviews->locked[ self::ORDER . ':' . self::ITEM ] = true;
		self::assertSame( PayBackRefusal::Busy, $this->payBack->mark( self::ORDER, self::ITEM, 4, true, self::NOTE, self::failed( ... ) ) );
		self::assertArrayHasKey( self::ORDER . ':' . self::ITEM, $this->reviews->locked, 'another press\'s hold is left alone' );
		$this->reviews->locked = array();
		$this->reviews->leaves = self::ORDER . ':' . self::ITEM;
		self::assertSame( PayBackRefusal::Missing, $this->payBack->mark( self::ORDER, self::ITEM, 4, true, self::NOTE, self::failed( ... ) ) );
		self::assertSame( array(), $this->reviews->locked, 'and let go' );
		self::assertSame( array(), $this->lines->recorded );
	}

	public function test_a_refund_woocommerce_does_not_record_leaves_the_line_owed_and_says_why(): void {
		$this->lines->failure = 'The amount is too much.';
		self::assertSame( PayBackRefusal::NotRecorded, $this->payBack->mark( self::ORDER, self::ITEM, 4, true, self::NOTE, self::failed( ... ) ) );
		self::assertNull( $this->lines->paidBack( self::ORDER, self::ITEM ), 'the mark kept for the refund is taken back' );
		self::assertSame( array( array( self::ORDER, 'Not recorded: The amount is too much.', false ) ), $this->reviews->notes );
		self::assertTrue( $this->owed( self::ITEM ), 'to try again' );
		self::assertSame( array(), $this->reviews->locked );
	}

	public function test_a_refund_made_another_way_marks_each_line_it_settles_that_was_owed(): void {
		$this->line( 8, Review::pending() );
		$this->lines->settles[ 3 ] = array( self::ITEM, 8 );
		$this->payBack->settled( self::ORDER, 2, 5 );
		self::assertSame( array(), $this->lines->marks, 'a refund that settles none' );
		$this->payBack->settled( self::ORDER, 3, 5 );
		self::assertSame( array( 5, '2027-01-15 08:00:00' ), self::kept( $this->lines->paidBack( self::ORDER, self::ITEM ) ) );
		self::assertNull( $this->lines->paidBack( self::ORDER, 8 ), 'a line still waiting is not' );
		$this->payBack->settled( self::ORDER, 3, 6 );
		self::assertSame( 5, $this->lines->paidBack( self::ORDER, self::ITEM )?->by, 'marked once' );
		self::assertSame( array(), $this->lines->recorded, 'the refund is made already' );
	}

	// The 1.11.0 release audit's A-9 (D-3549): a refund that settles several lines reads the order's lines once, not once
	// a line, and a refund that settles none reads them not at all.
	public function test_a_refund_made_another_way_reads_the_orders_lines_once(): void {
		$this->line( 8, Review::pending()->refuse( 'Too soft.', 1, self::at(), true, true ) );
		$this->lines->settles[ 3 ] = array( self::ITEM, 8 );
		$this->payBack->settled( self::ORDER, 2, 5 );
		self::assertSame( array(), $this->reviews->read, 'a refund that settles none' );
		$this->payBack->settled( self::ORDER, 3, 5 );
		self::assertSame( array( self::ORDER ), $this->reviews->read );
		self::assertNotNull( $this->lines->paidBack( self::ORDER, self::ITEM ) );
		self::assertNotNull( $this->lines->paidBack( self::ORDER, 8 ), 'each line owed is marked' );
	}

	/**
	 * Whether the line is owed by hand and not marked: what the box offers the mark on. `GraphicPayBack::owed()` asked it
	 * until the 1.11.0 release audit's A-9 (D-3549) read the order's lines once in `settled()`, which left it unused.
	 *
	 * @param int $item The line's ID.
	 */
	private function owed( int $item ): bool {
		$found = $this->reviews->orders[ self::ORDER ][ $item ] ?? null;
		return null !== $found && PaidBack::owed( $found['review'], $this->lines->paidBack( self::ORDER, $item ) );
	}

	/**
	 * The note where the refund wasn't recorded, from what WooCommerce said.
	 *
	 * @param string $said What it said.
	 */
	private static function failed( string $said ): string {
		return 'Not recorded: ' . $said;
	}

	/**
	 * Give the order a line with a review.
	 *
	 * @param int         $item   The line's ID.
	 * @param Review|null $review Its review.
	 */
	private function line( int $item, ?Review $review ): void {
		self::assertNotNull( $review );
		$this->reviews->orders[ self::ORDER ][ $item ] = array(
			'line'   => KeptGraphics::deckLine(),
			'review' => $review,
			'print'  => '',
		);
	}

	/**
	 * A mark as who and when.
	 *
	 * @param PaidBack|null $paid The mark.
	 * @return array{0: int, 1: string}|null
	 */
	private static function kept( ?PaidBack $paid ): ?array {
		return null === $paid ? null : array( $paid->by, $paid->at->format( 'Y-m-d H:i:s' ) );
	}

	private static function at(): DateTimeImmutable {
		return new DateTimeImmutable( '2026-12-10 12:00:00', new DateTimeZone( 'UTC' ) );
	}
}
