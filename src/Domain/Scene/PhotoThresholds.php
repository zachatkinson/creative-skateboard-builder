<?php
/**
 * The thresholds every reading of a part's photo shares.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Scene;

/**
 * The 3D view reads a wheel's face (`WheelFace`), a pack's photo split into four (`GridSplit`), the ground behind a
 * part (`Ground`) and a part's colour (`PartColour`) from the same sampled grid, held to the same three thresholds,
 * named here once (the 1.9.0 release audit's COH-A15, D-2336).
 *
 * @since 1.9.0
 */
final class PhotoThresholds {

	/**
	 * How far a photo's sides may differ from its shape, in percent of its longer side.
	 *
	 * @since 1.9.0
	 */
	public const int SHAPE_PERCENT = 3;

	/**
	 * A sample less opaque than this, out of 255 (a tenth), is clear: the photo's ground.
	 *
	 * @since 1.9.0
	 */
	public const int CLEAR = 26;

	/**
	 * The fewest samples a side the grid needs to be read.
	 *
	 * @since 1.9.0
	 */
	public const int LEAST_SIDE = 16;
}
