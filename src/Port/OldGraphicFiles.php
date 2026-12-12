<?php
/**
 * Port: every old file of the graphics' folder, a batch at a time.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

use Closure;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `GraphicFiles::older()` lists the first files it comes to, as many as it is asked for, and the files of graphics an
 * order holds, kept 90 days by default, could fill that list every day, so a leftover past them was never reached (the
 * release audit's UPD-2, D-2836). This walks the whole folder, handing over a batch at a time, so the sweep keeps
 * only the names with no record. A port of its own: `GraphicFiles` is 1.9.0's and gains no member (D-1351).
 *
 * @since 1.10.0
 */
interface OldGraphicFiles {

	/**
	 * Hand over the names of the graphics' files last written before a moment, a batch at a time, until the folder
	 * is read or the taker says to stop.
	 *
	 * @since 1.10.0
	 *
	 * @param int                         $before The moment, as a UTC timestamp.
	 * @param int                         $size   How many names a batch holds at most.
	 * @param Closure(list<string>): bool $each   Takes a batch; false stops the walk.
	 */
	public function each( int $before, int $size, Closure $each ): void;
}
