<?php
/**
 * A file written under another name and moved into place once whole.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Support\LocalDisk;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A print file is written to the disk by the image library itself, ImageMagick's (D-3051) and GD's (D-3060), so for a
 * time it is there half written. It is written as `<name>.part` and moved into place once whole, so staff never
 * download a file half written, and a file that can't be made leaves the line's last one as it was. A part a stopped
 * job left is named by the graphic's token and goes with the graphic (`GraphicFolder::prints()` lists by the token's
 * prefix), and the next job for the line writes over it.
 *
 * @since 1.10.0
 */
final class PartFile {

	/**
	 * What a file being written is named after until it is whole: the file's name with this after it.
	 */
	private const string PART = '.part';

	/**
	 * Have a file written under its part's name and move it into place, readable as WordPress writes a file.
	 * Whether it is there whole: where it was not written, or can't be moved, the part is deleted and the file that
	 * was at the path stays.
	 *
	 * @since 1.10.0
	 *
	 * @param string                 $to      The file's path.
	 * @param \Closure(string): bool $written Writes the file at the path given it, and answers whether it is whole.
	 */
	public static function whole( string $to, \Closure $written ): bool {
		$part = $to . self::PART;
		$disk = LocalDisk::open();
		if ( $written( $part ) && $disk->move( $part, $to, true ) ) {
			$disk->chmod( $to, 0644 );
			return true;
		}
		$disk->delete( $part );
		return false;
	}
}
