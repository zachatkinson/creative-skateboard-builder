<?php
/**
 * A kept Catalogue check finding's code.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The code of a finding the last Catalogue check kept, as `Port\CheckRuns::last()` gives it: a word, or none where it
 * can't be read. `Admin\Check\LastRun` reads the findings back with it, and `SetupState` the codes it counts; each read
 * the raw shape itself (the 1.14.0 whole read's SRV-37). A class of its own, as both are earlier releases' (D-1351).
 *
 * @since 1.14.0
 */
final class KeptFindingCode {

	/**
	 * The code, or null.
	 *
	 * @since 1.14.0
	 *
	 * @param array<mixed> $kept The finding as kept.
	 */
	public static function of( array $kept ): ?string {
		$code = $kept['code'] ?? null;
		return is_string( $code ) && '' !== $code ? $code : null;
	}
}
