<?php
/**
 * How long the parts table keeps a part's look and card, and when a rewrite keeps them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Kit;

/**
 * The parts table's keep rules (D-289), which `Repository\PartFactsRepository` asks and no longer holds (the 1.6.0
 * audit's S2-9, D-1822). A part's look holds nothing its facts do, so it outlasts any rewrite of them; its card shows
 * its price and stock, so it outlasts one only while those are the same. Either is believed for an hour, as long as
 * the object cache keeps them, so that what no save tells of, a term renamed, shows within the hour.
 *
 * @since 1.7.0
 */
final class KeepRules {

	/**
	 * How long a kept look or card is believed, in seconds.
	 *
	 * @since 1.7.0
	 */
	public const int FOR = 3600;

	/**
	 * Until when a look or card kept now is believed, a UTC timestamp.
	 *
	 * @since 1.7.0
	 *
	 * @param int $now The time, a UTC timestamp.
	 */
	public static function until( int $now ): int {
		return $now + self::FOR;
	}

	/**
	 * Whether a look or card kept until then is still believed.
	 *
	 * @since 1.7.0
	 *
	 * @param int $until Until when it was kept, a UTC timestamp; 0 where none was.
	 * @param int $now   The time, a UTC timestamp.
	 */
	public static function believed( int $until, int $now ): bool {
		return $until > $now;
	}

	/**
	 * Whether a part's card outlasts a rewrite of its facts: its price and its stock are what they were.
	 *
	 * @since 1.7.0
	 *
	 * @param array{int, bool, int|null} $was The price in minor units, whether it could be bought, and the stock where
	 *                                        it was managed, as the card was kept.
	 * @param array{int, bool, int|null} $is  The same, as the facts are written now.
	 */
	public static function cardKept( array $was, array $is ): bool {
		return $was === $is;
	}
}
