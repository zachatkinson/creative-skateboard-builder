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
				'state'  => 'pending',
				'reason' => '',
				'by'     => 0,
				'at'     => '',
			),
			$pending->toArray()
		);
		$approved = $pending->approve( 3, $at );
		self::assertNotNull( $approved );
		self::assertTrue( $approved->decided() );
		self::assertSame(
			array(
				'state'  => 'approved',
				'reason' => '',
				'by'     => 3,
				'at'     => '2026-12-07 10:00:00',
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
			'state'  => 'refused',
			'reason' => 'Why',
			'by'     => 1,
			'at'     => '2026-12-07 10:00:00',
		);
		self::assertSame( $stored, Review::read( $stored )?->toArray() );
		self::assertSame( 'pending', Review::read( array( 'state' => 'pending' ) )?->state->value );
	}
}
