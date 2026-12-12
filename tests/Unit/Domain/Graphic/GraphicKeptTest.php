<?php
/**
 * When a graphic held by orders, or let go by them, is deleted.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicKept;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicRetention;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

/**
 * The unordered clock from an order's end and from a refusal (D-2448, D-2496, D-2507): a graphic no live order holds
 * is deleted the unordered days after it came or after it was let go, whichever is later; one live orders hold is kept
 * while any of them is not completed, then for the ordered days after the last of them was; an order that is gone
 * holds nothing.
 */
final class GraphicKeptTest extends TestCase {

	private const int DAY = 86400;

	private const int NOW = 1800000000;

	private static function at( int $days, int $seconds = 0 ): DateTimeImmutable {
		return new DateTimeImmutable( '@' . ( self::NOW + $days * self::DAY + $seconds ) );
	}

	private static function retention(): GraphicRetention {
		return GraphicRetention::read( array() );
	}

	public function test_one_no_order_holds_goes_the_unordered_days_after_it_came(): void {
		$kept = new GraphicKept( self::retention(), self::at( 0 ), null, array() );
		self::assertSame( self::at( 7 )->getTimestamp(), $kept->endsAt( array() )?->getTimestamp() );
		self::assertFalse( $kept->due( array(), self::at( 7, -1 ) ) );
		self::assertTrue( $kept->due( array(), self::at( 7 ) ) );
	}

	public function test_one_let_go_goes_the_unordered_days_after_it_was_let_go(): void {
		$kept = new GraphicKept( self::retention(), self::at( 0 ), self::at( 30 ), array() );
		self::assertSame( self::at( 37 )->getTimestamp(), $kept->endsAt( array() )?->getTimestamp(), 'from the order\'s end or the refusal' );
		self::assertFalse( $kept->due( array(), self::at( 37, -1 ) ) );
		self::assertTrue( $kept->due( array(), self::at( 37 ) ) );
	}

	public function test_one_let_go_before_it_came_counts_from_its_upload(): void {
		$kept = new GraphicKept( self::retention(), self::at( 10 ), self::at( 3 ), array() );
		self::assertSame( self::at( 17 )->getTimestamp(), $kept->endsAt( array() )?->getTimestamp() );
	}

	public function test_one_let_go_the_moment_it_came_counts_from_then(): void {
		$kept = new GraphicKept( self::retention(), self::at( 10 ), self::at( 10 ), array() );
		self::assertSame( self::at( 17 )->getTimestamp(), $kept->endsAt( array() )?->getTimestamp() );
	}

	public function test_a_live_order_not_completed_keeps_it_whatever_the_others(): void {
		$kept = new GraphicKept( self::retention(), self::at( 0 ), self::at( 5 ), array( 4, 9 ) );
		self::assertNull( $kept->endsAt( array( 4 => self::at( 1 ), 9 => null ) ), 'one of two still open' );
		self::assertFalse( $kept->due( array( 4 => self::at( 1 ), 9 => null ), self::at( 4000 ) ) );
		self::assertNull( $kept->endsAt( array( 4 => null, 9 => self::at( 1 ) ) ), 'whichever comes first' );
	}

	public function test_completed_orders_keep_it_the_ordered_days_after_the_last_of_them(): void {
		$kept = new GraphicKept( self::retention(), self::at( 0 ), null, array( 4, 9 ) );
		$held = array(
			4 => self::at( 20 ),
			9 => self::at( 2 ),
		);
		self::assertSame( self::at( 110 )->getTimestamp(), $kept->endsAt( $held )?->getTimestamp(), 'ninety days after the later' );
		self::assertSame( self::at( 110 )->getTimestamp(), $kept->endsAt( array_reverse( $held, true ) )?->getTimestamp(), 'in either order' );
		self::assertFalse( $kept->due( $held, self::at( 110, -1 ) ) );
		self::assertTrue( $kept->due( $held, self::at( 110 ) ) );
	}

	public function test_orders_that_are_gone_hold_nothing(): void {
		$kept = new GraphicKept( self::retention(), self::at( 0 ), null, array( 4, 9 ) );
		self::assertSame( self::at( 7 )->getTimestamp(), $kept->endsAt( array() )?->getTimestamp(), 'neither there' );
		self::assertSame( self::at( 7 )->getTimestamp(), $kept->endsAt( array( 5 => null ) )?->getTimestamp(), 'another order there, not one of its' );
		self::assertSame( self::at( 92 )->getTimestamp(), $kept->endsAt( array( 9 => self::at( 2 ) ) )?->getTimestamp(), 'the one there counts' );
	}

	public function test_the_shops_days_are_used(): void {
		$retention = GraphicRetention::read(
			array(
				GraphicRetention::UNORDERED_KEY => 2,
				GraphicRetention::ORDERED_KEY   => 30,
			)
		);
		self::assertSame( self::at( 7 )->getTimestamp(), ( new GraphicKept( $retention, self::at( 0 ), self::at( 5 ), array() ) )->endsAt( array() )?->getTimestamp() );
		self::assertSame( self::at( 31 )->getTimestamp(), ( new GraphicKept( $retention, self::at( 0 ), null, array( 3 ) ) )->endsAt( array( 3 => self::at( 1 ) ) )?->getTimestamp() );
	}

	public function test_one_another_order_let_go_since_a_held_order_was_completed_is_kept_the_unordered_days_after(): void {
		// A4's audit, A-4 (D-2689): order 1 completed 100 days ago still holds it; order 2, which held it too, failed
		// a day ago and let it go. The ordered clock alone ended ten days ago, so the day's run deleted it, and order 2,
		// paid on a second try, would have had no graphic. The clock counts from the last to let go as well.
		$kept = new GraphicKept( self::retention(), self::at( -200 ), self::at( -1 ), array( 1 ) );
		self::assertSame( self::at( 6 )->getTimestamp(), $kept->endsAt( array( 1 => self::at( -100 ) ) )?->getTimestamp() );
		self::assertFalse( $kept->due( array( 1 => self::at( -100 ) ), self::at( 0 ) ) );
		// A let-go older than the ordered clock's end changes nothing.
		$older = new GraphicKept( self::retention(), self::at( -200 ), self::at( -150 ), array( 1 ) );
		self::assertSame( self::at( -10 )->getTimestamp(), $older->endsAt( array( 1 => self::at( -100 ) ) )?->getTimestamp() );
	}

	// A4's audit, A-5 (D-2690), read in one place from the release audit's P-2 (D-2837): an order that ended lets the
	// graphic go from its last change, the later of that and a release kept, and the orders still going hold it.
	public function test_a_graphics_ended_orders_let_it_go_from_their_last_change_and_the_rest_hold_it(): void {
		$graphic = new Graphic( 'abababababababababababababababab', 'user:1', GraphicType::Png, 10, 10, 5, self::at( 0 ), 0, array( 7, 8, 9 ) );
		$kept    = GraphicKept::of( self::retention(), $graphic, array( 7 => self::at( 20 ), 8 => self::at( 30 ) ) );
		self::assertSame( self::at( 37 )->getTimestamp(), $kept->endsAt( array() )?->getTimestamp(), 'the later end, with the open order gone' );
		self::assertNull( $kept->endsAt( array( 7 => null, 9 => null ) ), 'the open order holds it; the ended one, though there, does not' );
		$let = new Graphic( 'abababababababababababababababab', 'user:1', GraphicType::Png, 10, 10, 5, self::at( 0 ), 0, array( 7 ), self::at( 40 ) );
		self::assertSame( self::at( 47 )->getTimestamp(), GraphicKept::of( self::retention(), $let, array( 7 => self::at( 20 ) ) )->endsAt( array() )?->getTimestamp(), 'a later release kept stands' );
		self::assertSame( self::at( 57 )->getTimestamp(), GraphicKept::of( self::retention(), $let, array( 7 => self::at( 50 ) ) )->endsAt( array() )?->getTimestamp(), 'and a later end replaces it' );
		$old = new Graphic( 'abababababababababababababababab', 'user:1', GraphicType::Png, 10, 10, 5, self::at( 0 ), 7 );
		self::assertSame( self::at( 27 )->getTimestamp(), GraphicKept::of( self::retention(), $old, array( 7 => self::at( 20 ) ) )->endsAt( array() )?->getTimestamp(), '1.9.0\'s one order' );
		self::assertSame( self::at( 7 )->getTimestamp(), GraphicKept::of( self::retention(), $old, array() )->endsAt( array() )?->getTimestamp() );
	}
}
