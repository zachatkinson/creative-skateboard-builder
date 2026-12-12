<?php
/**
 * Work over many graphics with their folder listed once.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use Closure;
use CreativeBranding\SkateboardBuilder\Port\GraphicFiles;
use CreativeBranding\SkateboardBuilder\Port\GraphicStems;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The day's purge deletes a page of graphics, and each one's print files were looked for in the folder twice, by its
 * stem and its token, a read of the whole folder each time (the purge's time, D-2729). Its page runs with the folder
 * listed once, through the port that has it, as `GraphicFiles`, which 1.9.0 shipped, gains no member (D-1351). A
 * folder of 1.9.0's runs the work as it was.
 *
 * @since 1.10.0
 */
final class FolderBatch {

	/**
	 * Run the work, with the folder listed once where it can be.
	 *
	 * @since 1.10.0
	 *
	 * @template T
	 * @param GraphicFiles|null $files The graphics' folder, or null where none was given.
	 * @param Closure(): T      $work  The work.
	 * @return T
	 */
	public static function over( ?GraphicFiles $files, Closure $work ): mixed {
		return $files instanceof GraphicStems ? self::batched( $files, $work ) : $work();
	}

	/**
	 * Through the port that has it (D-1351).
	 *
	 * @template T
	 * @param GraphicStems $stems The folder.
	 * @param Closure(): T $work  The work.
	 * @return T
	 */
	private static function batched( GraphicStems $stems, Closure $work ): mixed {
		return $stems->batch( $work );
	}
}
