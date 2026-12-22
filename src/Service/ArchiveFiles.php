<?php
/**
 * The images an export's archive takes.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The export's archive takes each graphic still there by its file's name: one home for the map the account's graphics
 * and the billed orders' each built (the whole service read's W1-12, D-3928). A class of its own, as both are earlier
 * releases' (D-1351).
 *
 * @since 1.13.0
 */
final class ArchiveFiles {

	/**
	 * Each image's path, by its file's name, for those still there.
	 *
	 * @since 1.13.0
	 *
	 * @param iterable<array{graphic: Graphic, path: string|null}> $found The graphics, each with where its file is, or
	 *                                                                    null where it is gone.
	 * @return array<string, string>
	 */
	public static function of( iterable $found ): array {
		$files = array();
		foreach ( $found as $one ) {
			if ( null !== $one['path'] ) {
				$files[ $one['graphic']->fileName() ] = $one['path'];
			}
		}
		return $files;
	}
}
