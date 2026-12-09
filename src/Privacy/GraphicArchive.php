<?php
/**
 * A user's images, put in their export's archive.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Privacy;

use ZipArchive;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The images themselves go in the export's archive, in a folder of their own beside WordPress's report, which lists
 * each by that path (audit #7, D-2225). WordPress's archive is closed when it says it was made, so it is opened again.
 * Apart from the hooks, so it is unit tested (the release audit's COH-2, D-2289).
 *
 * @since 1.9.0
 */
final class GraphicArchive {

	/**
	 * The archive's folder the images are put in.
	 *
	 * @since 1.9.0
	 */
	public const string FOLDER = 'uploaded-graphics';

	/**
	 * Put the files in the archive; nothing where there are none or it does not open.
	 *
	 * @since 1.9.0
	 *
	 * @param string                $archive The archive's path.
	 * @param array<string, string> $files   Each image's path, by its name in the folder.
	 * @return bool Whether images were put in: not where there are none, or where the archive or any one of them could
	 *              not be written (D-2381).
	 */
	public static function fill( string $archive, array $files ): bool {
		$zip = new ZipArchive();
		if ( array() === $files || true !== $zip->open( $archive ) ) {
			return false;
		}
		$added = true;
		foreach ( $files as $name => $path ) {
			$added = $zip->addFile( $path, self::FOLDER . '/' . $name ) && $added;
		}
		return $zip->close() && $added;
	}
}
