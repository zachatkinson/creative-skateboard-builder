<?php
/**
 * How much free space the disk has against the shop's margin.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

/**
 * As `SpaceMargin::state()` reads it, for Site Health (D-2546).
 *
 * @since 1.10.0
 */
enum SpaceState: string {

	/**
	 * `disk_free_space()` is missing, disabled or answered false: no check is made.
	 */
	case Unknown = 'unknown';

	/**
	 * Twice the margin or more.
	 */
	case Good = 'good';

	/**
	 * Under twice the margin, not under it.
	 */
	case Low = 'low';

	/**
	 * Under the margin: graphics are refused.
	 */
	case Critical = 'critical';
}
