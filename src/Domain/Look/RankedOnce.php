<?php
/**
 * Items sorted by a rank worked out once each.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Look;

use Closure;

use function array_keys;
use function array_map;
use function usort;

/**
 * Items in the order of their ranks, each item's rank worked out once, not twice a comparison: the shelf ranks its cards
 * so, where a sort of 500 cards worked out some 9,600 ranks for its 4,800 comparisons (the 1.14.0 rotation's ROT-D-3).
 * Items whose ranks are equal keep the order they came in, as `usort()` keeps it.
 *
 * @since 1.14.0
 */
final class RankedOnce {

	/**
	 * The items, sorted by rank.
	 *
	 * @since 1.14.0
	 *
	 * @template T
	 * @param list<T>                  $items The items.
	 * @param Closure(T): array<mixed> $rank  An item's rank, compared as PHP compares two arrays.
	 * @return list<T>
	 */
	public static function sorted( array $items, Closure $rank ): array {
		$ranks = array_map( $rank, $items );
		$order = array_keys( $items );
		usort( $order, static fn( int $one, int $other ): int => $ranks[ $one ] <=> $ranks[ $other ] );
		return array_map( static fn( int $at ): mixed => $items[ $at ], $order );
	}
}
