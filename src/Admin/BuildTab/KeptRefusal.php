<?php
/**
 * What a refused save kept for the person who sent it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\BuildTab;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What a refused save kept for the person who sent it, read once (the cohesion review's C-91, D-1227). A class of
 * its own, as 1.6.0's `Save` has no such method (D-1351).
 *
 * @since 1.7.0
 */
final class KeptRefusal {

	/**
	 * What a refused save kept for the person who sent it: the sections as typed, by document, and the problems, read
	 * once (the cohesion review's C-91, D-1227).
	 *
	 * @since 1.7.0 From `BuildTab::sections()` (1.6.0).
	 *
	 * @param int $kit The kit's ID.
	 * @return array{array<mixed>, array<mixed>}
	 */
	public static function take( int $kit ): array {
		$kept = get_transient( Save::transient( $kit ) );
		delete_transient( Save::transient( $kit ) );
		return array(
			is_array( $kept ) && is_array( $kept['refused'] ?? null ) ? $kept['refused'] : array(),
			is_array( $kept ) && is_array( $kept['problems'] ?? null ) ? $kept['problems'] : array(),
		);
	}
}
