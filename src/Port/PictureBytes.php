<?php
/**
 * What the composed pictures' folder holds.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The composed pictures' folder's size, kept as it changes, so the job that draws a build's pictures need not list the
 * folder to keep its cap (the 1.6.0 audit's S12-11, PERF-10, D-1777). An interface of its own, beside `PictureFiles`,
 * which 1.6.0 has (D-1352); `Adapter\WpPictureFiles` implements both.
 *
 * @since 1.7.0
 */
interface PictureBytes {

	/**
	 * How many bytes the folder holds, as the last prune counted it and each picture drawn since added to it; null
	 * where no prune has counted it yet.
	 *
	 * @since 1.7.0
	 */
	public function bytes(): ?int;
}
