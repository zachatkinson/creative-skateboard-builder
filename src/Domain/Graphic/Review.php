<?php
/**
 * Staff's review of a shopper's graphic on an order.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Time\Moment;
use DateTimeImmutable;

/**
 * Where the review of the graphic on a deck's order line stands, who decided it and when, and why a refused one was
 * refused (D-2206). A review is decided once: only a pending one is approved or refused.
 *
 * @since 1.10.0
 */
final readonly class Review {

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param ReviewState            $state  Where it stands.
	 * @param string                 $reason Why it was refused, as staff chose it; empty otherwise.
	 * @param int                    $by     The user who decided it, or 0.
	 * @param DateTimeImmutable|null $at     When, in UTC, or null while it waits.
	 * @param bool                   $refunded Whether a refusal refunded the deck: not on an order not paid (D-2692).
	 * @param bool                   $byHand   Whether the refund is recorded but not sent, as the payment method can't
	 *                                         send it, so staff pay it back (walkthrough D-7, D-2826).
	 */
	private function __construct( public ReviewState $state, public string $reason, public int $by, public ?DateTimeImmutable $at, public bool $refunded = true, public bool $byHand = false ) {}

	/**
	 * A review waiting for staff.
	 *
	 * @since 1.10.0
	 */
	public static function pending(): self {
		return new self( ReviewState::Pending, '', 0, null );
	}

	/**
	 * A review as stored, or null where it is not one.
	 *
	 * @since 1.10.0
	 *
	 * @param mixed $stored The stored array.
	 */
	public static function read( mixed $stored ): ?self {
		$state = is_array( $stored ) && is_string( $stored['state'] ?? null ) ? ReviewState::tryFrom( $stored['state'] ) : null;
		if ( ! is_array( $stored ) || null === $state ) {
			return null;
		}
		if ( ReviewState::Pending === $state ) {
			return self::pending();
		}
		$reason = $stored['reason'] ?? null;
		$by     = $stored['by'] ?? null;
		$at     = Moment::read( $stored['at'] ?? null );
		$why    = is_string( $reason ) && '' !== $reason;
		if ( ! is_string( $reason ) || ! is_int( $by ) || $by < 1 || null === $at || ( ReviewState::Refused === $state ) !== $why ) {
			return null;
		}
		// Only false says a refusal refunded nothing; one kept before the flag was refunded (D-2692).
		$refunded = false !== ( $stored['refunded'] ?? true );
		// Only true says it goes by hand, and only of a refund; one kept before the flag was sent (D-2826).
		return new self( $state, $reason, $by, $at, $refunded, $refunded && true === ( $stored['by_hand'] ?? false ) );
	}

	/**
	 * Approved by a user, or null where it is not waiting.
	 *
	 * @since 1.10.0
	 *
	 * @param int               $by Who approves it.
	 * @param DateTimeImmutable $at When, in UTC.
	 */
	public function approve( int $by, DateTimeImmutable $at ): ?self {
		return $this->decided() || $by < 1 ? null : new self( ReviewState::Approved, '', $by, $at );
	}

	/**
	 * Refused by a user for a reason, or null where it is not waiting or no reason is given.
	 *
	 * @since 1.10.0
	 *
	 * @param string            $reason Why.
	 * @param int               $by     Who refuses it.
	 * @param DateTimeImmutable $at     When, in UTC.
	 * @param bool              $refunded Whether the deck was refunded: not on an order not paid (D-2692).
	 * @param bool              $byHand   Whether the refund is recorded but the payment method can't send it (D-2826).
	 */
	public function refuse( string $reason, int $by, DateTimeImmutable $at, bool $refunded = true, bool $byHand = false ): ?self {
		return $this->decided() || $by < 1 || '' === $reason ? null : new self( ReviewState::Refused, $reason, $by, $at, $refunded, $refunded && $byHand );
	}

	/**
	 * Whether staff have decided it.
	 *
	 * @since 1.10.0
	 */
	public function decided(): bool {
		return ReviewState::Pending !== $this->state;
	}

	/**
	 * As it is stored.
	 *
	 * @since 1.10.0
	 *
	 * @return array{state: string, reason: string, by: int, at: string, refunded: bool, by_hand: bool}
	 */
	public function toArray(): array {
		return array(
			'state'    => $this->state->value,
			'reason'   => $this->reason,
			'by'       => $this->by,
			'at'       => null === $this->at ? '' : Moment::write( $this->at ),
			'refunded' => $this->refunded,
			'by_hand'  => $this->byHand,
		);
	}
}
