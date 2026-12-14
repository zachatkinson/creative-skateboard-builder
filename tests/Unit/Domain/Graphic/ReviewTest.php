<?php
/**
 * Review.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Review;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\ReviewState;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Staff decide each graphic once: approved for print, or refused with a reason (D-2206).
 */
final class ReviewTest extends TestCase {

	public function test_a_review_waits_then_is_approved_once(): void {
		$at      = new DateTimeImmutable( '2026-12-07 10:00:00', new DateTimeZone( 'UTC' ) );
		$pending = Review::pending();
		self::assertFalse( $pending->decided() );
		self::assertSame(
			array(
				'state'    => 'pending',
				'reason'   => '',
				'by'       => 0,
				'at'       => '',
				'refunded' => true,
				'by_hand'  => false,
			),
			$pending->toArray()
		);
		$approved = $pending->approve( 3, $at );
		self::assertNotNull( $approved );
		self::assertTrue( $approved->decided() );
		self::assertSame(
			array(
				'state'    => 'approved',
				'reason'   => '',
				'by'       => 3,
				'at'       => '2026-12-07 10:00:00',
				'refunded' => true,
				'by_hand'  => false,
			),
			$approved->toArray()
		);
		self::assertNull( $approved->approve( 3, $at ), 'decided once' );
		self::assertNull( $approved->refuse( 'No', 3, $at ) );
		self::assertNull( $pending->approve( 0, $at ), 'by a user' );
		self::assertSame( 1, $pending->approve( 1, $at )?->by, 'the first user is one' );
		self::assertEquals( $approved, Review::read( $approved->toArray() ) );
		self::assertEquals( $pending, Review::read( $pending->toArray() ) );
	}

	public function test_a_review_is_refused_once_with_a_reason(): void {
		$at      = new DateTimeImmutable( '2026-12-07 10:00:00', new DateTimeZone( 'UTC' ) );
		$refused = Review::pending()->refuse( 'It is too soft to print.', 4, $at );
		self::assertNotNull( $refused );
		self::assertSame( ReviewState::Refused, $refused->state );
		self::assertSame( 'It is too soft to print.', $refused->reason );
		self::assertSame( 4, $refused->by );
		self::assertEquals( $at, $refused->at );
		self::assertNull( Review::pending()->refuse( '', 4, $at ), 'a reason' );
		self::assertNull( Review::pending()->refuse( 'Why', 0, $at ), 'by a user' );
		self::assertSame( 1, Review::pending()->refuse( 'Why', 1, $at )?->by );
		self::assertNull( $refused->refuse( 'Again', 4, $at ) );
		self::assertNull( $refused->approve( 4, $at ) );
		self::assertEquals( $refused, Review::read( $refused->toArray() ) );
		self::assertSame( array( 'pending', 'approved', 'refused' ), array_column( ReviewState::cases(), 'value' ) );
		self::assertTrue( $refused->refunded, 'a paid order\'s deck is refunded' );
	}

	public function test_a_refusal_on_an_order_not_paid_refunds_nothing_and_says_so(): void {
		// A4's audit, F3 (D-2692): nothing was taken, so nothing is refunded, and the words say so.
		$at      = new DateTimeImmutable( '2026-12-07 10:00:00', new DateTimeZone( 'UTC' ) );
		$refused = Review::pending()->refuse( 'Why', 4, $at, false );
		self::assertFalse( $refused?->refunded );
		self::assertFalse( $refused?->toArray()['refunded'] ?? null );
		self::assertEquals( $refused, Review::read( $refused?->toArray() ) );
		self::assertTrue( Review::pending()->approve( 4, $at )?->refunded, 'nothing to say on an approval' );
		self::assertTrue( Review::pending()->refunded );
	}

	public function test_a_refusal_whose_refund_is_paid_back_by_hand_says_so(): void {
		// Walkthrough D-7 (D-2826): a refund the payment method can't send is recorded, and staff pay it back.
		$at      = new DateTimeImmutable( '2026-12-07 10:00:00', new DateTimeZone( 'UTC' ) );
		$refused = Review::pending()->refuse( 'Why', 4, $at, true, true );
		self::assertTrue( $refused?->byHand );
		self::assertTrue( $refused?->toArray()['by_hand'] ?? null );
		self::assertEquals( $refused, Review::read( $refused?->toArray() ) );
		self::assertFalse( Review::pending()->refuse( 'Why', 4, $at, false, true )?->byHand, 'nothing to pay back where nothing was taken' );
		self::assertFalse( Review::pending()->refuse( 'Why', 4, $at )?->byHand, 'sent by the gateway' );
		self::assertFalse( Review::pending()->approve( 4, $at )?->byHand );
		$stored = (array) $refused?->toArray();
		self::assertFalse( Review::read( array_diff_key( $stored, array( 'by_hand' => 0 ) ) )?->byHand, 'one kept before the flag was sent' );
		self::assertFalse( Review::read( array( 'by_hand' => 'yes' ) + $stored )?->byHand, 'only true says so' );
		self::assertFalse( Review::read( array( 'refunded' => false ) + $stored )?->byHand, 'nor where nothing was refunded' );
	}

	/**
	 * @return array<string, array{mixed}>
	 */
	public static function wrongs(): array {
		$approved = array(
			'state'  => 'approved',
			'reason' => '',
			'by'     => 3,
			'at'     => '2026-12-07 10:00:00',
		);
		return array(
			'not an array'       => array( 'pending' ),
			'no state'           => array( array( 'reason' => '' ) ),
			'an unknown state'   => array( array( 'state' => 'printed' ) + $approved ),
			'a state not text'   => array( array( 'state' => 1 ) + $approved ),
			'no user'            => array( array( 'by' => 0 ) + $approved ),
			'a user as text'     => array( array( 'by' => '3' ) + $approved ),
			'no time'            => array( array( 'at' => '' ) + $approved ),
			'a reason not text'  => array( array( 'reason' => null ) + $approved ),
			'approved with why'  => array( array( 'reason' => 'Why' ) + $approved ),
			'refused, no reason' => array( array( 'state' => 'refused' ) + $approved ),
		);
	}

	#[DataProvider( 'wrongs' )]
	public function test_a_review_stored_wrong_reads_as_none( mixed $stored ): void {
		self::assertNull( Review::read( $stored ) );
	}

	public function test_a_refused_review_is_read_with_its_reason(): void {
		$stored = array(
			'state'    => 'refused',
			'reason'   => 'Why',
			'by'       => 1,
			'at'       => '2026-12-07 10:00:00',
			'refunded' => true,
			'by_hand'  => false,
		);
		self::assertSame( $stored, Review::read( $stored )?->toArray() );
		// Kept before the flag, as A3's own tests made them: refunded, as a refusal then always was.
		self::assertTrue( Review::read( array_diff_key( $stored, array( 'refunded' => 0 ) ) )?->refunded );
		self::assertTrue( Review::read( array( 'refunded' => 'no' ) + $stored )?->refunded, 'only false says not' );
		self::assertSame( 'pending', Review::read( array( 'state' => 'pending' ) )?->state->value );
	}
}
