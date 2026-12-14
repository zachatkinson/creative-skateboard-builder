<?php
/**
 * A refused graphic's deck the shop paid back by hand.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Time\Moment;
use DateTimeImmutable;

/**
 * Where the payment method can't send a refund, the refusal records none: staff pay the shopper back themselves, then
 * mark it, and only then is WooCommerce's refund recorded, so its row and its email follow the money (#330, #331,
 * D-3176). Who marked it and when; kept apart from 1.10.0's `Review`, which a request that began on 1.10.0 still holds
 * (D-3252).
 *
 * @since 1.11.0
 */
final readonly class PaidBack {

	/**
	 * Constructor.
	 *
	 * @since 1.11.0
	 *
	 * @param int               $by Who marked it paid back, or 0 where a refund made without a user marked it.
	 * @param DateTimeImmutable $at When, in UTC.
	 */
	public function __construct( public int $by, public DateTimeImmutable $at ) {}

	/**
	 * A mark as kept, or null where it is not one.
	 *
	 * @since 1.11.0
	 *
	 * @param mixed $stored The stored array.
	 */
	public static function read( mixed $stored ): ?self {
		$by = is_array( $stored ) ? ( $stored['by'] ?? null ) : null;
		$at = is_array( $stored ) ? Moment::read( $stored['at'] ?? null ) : null;
		return is_int( $by ) && $by >= 0 && null !== $at ? new self( $by, $at ) : null;
	}

	/**
	 * Whether a line's deck is owed to the shopper by hand: refused, its refund the shop's to pay back as the payment
	 * method can't send it (D-2826), and not marked paid back yet.
	 *
	 * @since 1.11.0
	 *
	 * @param Review    $review The line's review.
	 * @param self|null $paid   Its mark, or null.
	 */
	public static function owed( Review $review, ?self $paid ): bool {
		return null === $paid && ReviewState::Refused === $review->state && $review->byHand;
	}

	/**
	 * As it is stored.
	 *
	 * @since 1.11.0
	 *
	 * @return array{by: int, at: string}
	 */
	public function toArray(): array {
		return array(
			'by' => $this->by,
			'at' => Moment::write( $this->at ),
		);
	}
}
