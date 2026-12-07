<?php
/**
 * How long a shopper's graphic is kept.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

use DateTimeImmutable;

use function is_array;

/**
 * An upload no order holds is deleted 7 days after it came; one an order holds is kept until the order is completed,
 * then for 90 days (spec: Your own graphic, Retention). Both are settings, read from the plugin's settings: one missing
 * or malformed is its default. A day is 86,400 seconds, wherever the clocks change.
 *
 * @since 1.9.0
 */
final readonly class GraphicRetention {

	/**
	 * The settings' keys.
	 *
	 * @since 1.9.0
	 */
	public const string UNORDERED_KEY = 'graphic_unordered_days';
	public const string ORDERED_KEY   = 'graphic_ordered_days';

	/**
	 * The defaults, and the least and the most a shop may set.
	 *
	 * @since 1.9.0
	 */
	public const int UNORDERED_DEFAULT = 7;
	public const int UNORDERED_MAX     = 365;
	public const int ORDERED_DEFAULT   = 90;
	public const int ORDERED_MAX       = 3650;
	public const int DAYS_MIN          = 1;

	/**
	 * Seconds in a day.
	 */
	private const int DAY = 86400;

	/**
	 * Constructor.
	 *
	 * @param int $unorderedDays Days an upload no order holds is kept.
	 * @param int $orderedDays   Days one an order holds is kept after the order is completed.
	 */
	private function __construct( public int $unorderedDays, public int $orderedDays ) {}

	/**
	 * From the settings.
	 *
	 * @since 1.9.0
	 *
	 * @param mixed $stored The settings, by key.
	 */
	public static function read( mixed $stored ): self {
		$stored = is_array( $stored ) ? $stored : array();
		return new self(
			UploadLimits::whole( $stored[ self::UNORDERED_KEY ] ?? null, self::DAYS_MIN, self::UNORDERED_MAX ) ?? self::UNORDERED_DEFAULT,
			UploadLimits::whole( $stored[ self::ORDERED_KEY ] ?? null, self::DAYS_MIN, self::ORDERED_MAX ) ?? self::ORDERED_DEFAULT
		);
	}

	/**
	 * When a graphic is to be deleted, or null while an order not yet completed holds it.
	 *
	 * @since 1.9.0
	 *
	 * @param DateTimeImmutable      $uploaded  When it came.
	 * @param bool                   $ordered   Whether an order holds it.
	 * @param DateTimeImmutable|null $completed When that order was completed, or null.
	 */
	public function endsAt( DateTimeImmutable $uploaded, bool $ordered, ?DateTimeImmutable $completed ): ?DateTimeImmutable {
		if ( ! $ordered ) {
			return $uploaded->setTimestamp( $uploaded->getTimestamp() + $this->unorderedDays * self::DAY );
		}
		return $completed?->setTimestamp( $completed->getTimestamp() + $this->orderedDays * self::DAY );
	}

	/**
	 * Whether a graphic is due to be deleted now.
	 *
	 * @since 1.9.0
	 *
	 * @param DateTimeImmutable      $uploaded  When it came.
	 * @param bool                   $ordered   Whether an order holds it.
	 * @param DateTimeImmutable|null $completed When that order was completed, or null.
	 * @param DateTimeImmutable      $now       The Clock's now.
	 */
	public function due( DateTimeImmutable $uploaded, bool $ordered, ?DateTimeImmutable $completed, DateTimeImmutable $now ): bool {
		$ends = $this->endsAt( $uploaded, $ordered, $completed );
		return null !== $ends && $ends <= $now;
	}
}
