<?php
/**
 * The colours the 3D view draws parts in, from their photos.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The 3D view draws a truck's hanger, its bearings and its bolts' heads in the colour their parts' featured photos show
 * (L3-4, D-1953), as the domain names it (`Domain\Scene\PartColour`). The photo is read once for each file it is, and
 * the answer kept.
 *
 * @since 1.8.0
 */
interface PartColours {

	/**
	 * A part's finish and colour, as `Finish`'s value and `#rrggbb`; null where it has no photo, or its photo shows too
	 * little of it or could not be read, and the view draws its usual colour.
	 *
	 * @since 1.8.0
	 *
	 * @param int $part The part's product ID.
	 * @return array{finish: string, color: string}|null
	 */
	public function of( int $part ): ?array;

	/**
	 * Read what is kept for these parts' photos together, before `of()` is asked for each: one query, not one a photo
	 * (PERF-1, D-2038).
	 *
	 * @since 1.8.0
	 *
	 * @param list<int> $parts The parts' product IDs.
	 */
	public function prime( array $parts ): void;
}
