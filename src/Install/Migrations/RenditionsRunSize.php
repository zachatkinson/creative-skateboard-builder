<?php
/**
 * How many parts a run of the renditions step reads.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Install\Migrations;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A class of its own, not a constant of `RenditionsMigration`, which 1.6.0 shipped: a release adds no constant to such
 * a class (docs/STANDARDS.md, D-1351, D-1612).
 *
 * @since 1.7.0
 */
final class RenditionsRunSize {

	/**
	 * How many parts a run reads, so a shop with thousands of drawn parts updates in runs that each end well inside a
	 * request, and a run cut short starts again where the last one stopped (S14-2, O6).
	 *
	 * @since 1.7.0
	 */
	public const int PARTS = 200;
}
