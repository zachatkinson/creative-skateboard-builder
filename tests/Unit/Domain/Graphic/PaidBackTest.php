<?php
/**
 * PaidBack and PayBackRefusal.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\PaidBack;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PayBackRefusal;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Review;
use CreativeBranding\SkateboardBuilder\Tests\Support\KeptGraphics;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;

/**
 * #330 and #331 (Zach, D-3176, D-3252): a refusal the payment method can't refund is owed by hand until staff mark it
 * paid back, with who and when, kept on the deck's line.
 */
final class PaidBackTest extends TestCase {

	public function test_the_mark_keeps_who_and_when_and_reads_back_what_it_wrote(): void {
		$at   = new DateTimeImmutable( '2026-12-12 15:00:00', new DateTimeZone( 'UTC' ) );
		$kept = ( new PaidBack( 4, $at ) )->toArray();
		self::assertSame(
			array(
				'by' => 4,
				'at' => '2026-12-12 15:00:00',
			),
			$kept
		);
		$read = PaidBack::read( $kept );
		self::assertNotNull( $read );
		self::assertSame( array( 4, '2026-12-12 15:00:00' ), array( $read->by, $read->at->format( 'Y-m-d H:i:s' ) ) );
		self::assertSame( 0, PaidBack::read( array( 'by' => 0, 'at' => '2026-12-12 15:00:00' ) )?->by, 'a refund recorded with no one signed in' );
	}

	public function test_a_mark_that_is_not_one_reads_as_none(): void {
		foreach (
			array(
				'nothing kept'   => '',
				'no who'         => array( 'at' => '2026-12-12 15:00:00' ),
				'who as text'    => array( 'by' => '4', 'at' => '2026-12-12 15:00:00' ),
				'who below none' => array( 'by' => -1, 'at' => '2026-12-12 15:00:00' ),
				'no when'        => array( 'by' => 4 ),
				'when not one'   => array( 'by' => 4, 'at' => 'yesterday-ish' ),
			) as $case => $stored
		) {
			self::assertNull( PaidBack::read( $stored ), $case );
		}
	}

	public function test_only_a_refusal_the_shop_pays_back_by_hand_and_not_yet_marked_is_owed(): void {
		$at     = new DateTimeImmutable( '2026-12-10 12:00:00', new DateTimeZone( 'UTC' ) );
		$byHand = Review::pending()->refuse( 'Too soft.', 1, $at, true, true );
		self::assertNotNull( $byHand );
		self::assertTrue( PaidBack::owed( $byHand, null ) );
		self::assertFalse( PaidBack::owed( $byHand, new PaidBack( 1, $at ) ), 'marked' );
		self::assertFalse( PaidBack::owed( Review::pending(), null ), 'waiting' );
		self::assertFalse( PaidBack::owed( KeptGraphics::refused( 'Too soft.', 1, $at ), null ), 'the gateway refunded it' );
		self::assertFalse( PaidBack::owed( KeptGraphics::refused( 'Too soft.', 1, $at, false ), null ), 'nothing was taken' );
		$approved = Review::pending()->approve( 1, $at );
		self::assertNotNull( $approved );
		self::assertFalse( PaidBack::owed( $approved, null ), 'approved' );
	}

	public function test_why_a_mark_was_not_taken_has_a_code_of_its_own(): void {
		self::assertSame(
			array( 'cbuild_graphic_payback_missing', 'cbuild_graphic_payback_paid', 'cbuild_graphic_payback_busy', 'cbuild_graphic_payback_not_recorded', 'cbuild_graphic_payback_unconfirmed' ),
			array_map( static fn( PayBackRefusal $refusal ): string => $refusal->value, PayBackRefusal::cases() )
		);
	}
}
