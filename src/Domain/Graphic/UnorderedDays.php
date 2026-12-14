<?php
/**
 * The days a graphic no order holds is kept.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

use DateTimeImmutable;

/**
 * The unordered clock, worked out in one place: a graphic no order holds is deleted the shop's unordered days after it
 * came, or after its orders let it go. `GraphicRetention::endsAt()`, `GraphicKept::endsAt()` and the daily run's sweep
 * of leftover files each worked it out, two with a day's seconds of their own and one with WordPress's
 * `DAY_IN_SECONDS` in a service (the 1.10.0 audit's ALL-C-2 and ALL-C-1, D-2973). A class of its own,
 * `GraphicRetention` being 1.9.0's (D-1351).
 *
 * @since 1.10.0
 */
final class UnorderedDays {

	/**
	 * Seconds in a day.
	 */
	private const int DAY = 86400;

	/**
	 * When a graphic no order holds is to be deleted.
	 *
	 * @since 1.10.0
	 *
	 * @param GraphicRetention  $retention The shop's days.
	 * @param DateTimeImmutable $from      When it came, or when its orders let it go.
	 */
	public static function end( GraphicRetention $retention, DateTimeImmutable $from ): DateTimeImmutable {
		return $from->setTimestamp( $from->getTimestamp() + $retention->unorderedDays * self::DAY );
	}

	/**
	 * The moment whose unordered days end now: what came at or before it, with no order holding it, is due.
	 *
	 * @since 1.10.0
	 *
	 * @param GraphicRetention  $retention The shop's days.
	 * @param DateTimeImmutable $now       The Clock's now.
	 */
	public static function began( GraphicRetention $retention, DateTimeImmutable $now ): DateTimeImmutable {
		return $now->setTimestamp( $now->getTimestamp() - $retention->unorderedDays * self::DAY );
	}
}
