<?php
/**
 * IDs, each once, none below 1.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Kit;

use function array_filter;
use function array_unique;
use function array_values;

/**
 * A list of IDs read once each, in their first order, with anything below 1 left out: the one-line rule seven readers
 * wrote out (the 1.14.0 whole read's SRV-47). `PositiveIds` reads IDs from what was sent; this one tidies IDs already
 * typed. In the domain, which every layer may reach, so `Service\GraphicPurge` asks it as the adapters and the admin
 * do (D-4195).
 *
 * @since 1.14.0
 */
final class DistinctIds {

	/**
	 * The IDs.
	 *
	 * @since 1.14.0
	 *
	 * @param array<int> $ids The IDs.
	 * @return list<int>
	 */
	public static function of( array $ids ): array {
		return array_values( array_unique( array_filter( $ids, static fn( int $id ): bool => $id > 0 ) ) );
	}
}
