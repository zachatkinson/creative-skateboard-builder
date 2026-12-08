<?php
/**
 * A build's parts, by slot, as its picks.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Kit;

/**
 * A build's parts by slot, in step order, as `Picks` and as the parts' IDs, where the services each turned them over
 * by hand (the 1.9.0 release audit's COH-A11, D-2336). A class of its own, as `Picks` shipped in 1.8.0 takes no new
 * static method (D-1612).
 *
 * @since 1.9.0
 */
final class BuildParts {

	/**
	 * The parts as picks.
	 *
	 * @since 1.9.0
	 *
	 * @param array<string, Part> $parts The parts, by slot.
	 */
	public static function picks( array $parts ): Picks {
		$picks = Picks::none();
		foreach ( $parts as $slot => $part ) {
			$picks = $picks->with( $slot, $part );
		}
		return $picks;
	}

	/**
	 * The parts' IDs, by slot, in the parts' order.
	 *
	 * @since 1.9.0
	 *
	 * @param array<string, Part> $parts The parts, by slot.
	 * @return array<string, int>
	 */
	public static function ids( array $parts ): array {
		return array_map( static fn( Part $part ): int => $part->id, $parts );
	}
}
