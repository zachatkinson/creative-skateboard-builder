<?php
/**
 * Parts' names.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The names the shop gives parts, so a refusal can name the part that stops a build (the 1.6.0 audit's S11-7; the
 * 1.7.0 release audit's COH-5).
 *
 * @since 1.7.0
 */
interface PartNames {

	/**
	 * The names of these parts, by ID, read together; an ID that is no product or variation has none.
	 *
	 * @since 1.7.0
	 *
	 * @param int ...$ids Parts' IDs.
	 * @return array<int, string> Plain text.
	 */
	public function names( int ...$ids ): array;
}
