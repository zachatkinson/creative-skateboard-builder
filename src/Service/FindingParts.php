<?php
/**
 * How many parts findings are about.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * How many parts findings are about, for the Catalogue check's count and Site Health. A class of its own, as 1.6.0's
 * `CheckFinding` has no such method (D-1351).
 *
 * @since 1.7.0
 */
final class FindingParts {

	/**
	 * How many parts findings are about, each part once however many kits' slots it is found in.
	 *
	 * @since 1.7.0
	 *
	 * @param array<CheckFinding> $found The findings.
	 */
	public static function count( array $found ): int {
		return count( array_unique( array_map( static fn( CheckFinding $finding ): int => $finding->part, $found ) ) );
	}
}
