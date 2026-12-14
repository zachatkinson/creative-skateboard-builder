<?php
/**
 * The most pixels an image file may hold before a library decodes it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * GD and Imagick decode a whole file into memory, some 4 bytes a pixel, and a request or a job that runs out dies with
 * a fatal no catch can hold. Every decode of a layer image or a wheel photo is held to one cap first, by the size the
 * file's own header gives; a file that gives none is not decoded, as a wheel photo of no known size was not (the 1.6.0
 * audit's S8-1; D-807, D-1090, D-1761).
 *
 * @since 1.7.0
 */
final class PixelCap {

	/**
	 * The most pixels a file read may hold: 4,096 by 4,096, some 64 MB once GD decodes it.
	 *
	 * @since 1.7.0
	 */
	public const int MOST = 4096 * 4096;

	/**
	 * The pixels a file's header gives, or 0 where it gives no size.
	 *
	 * @since 1.7.0
	 *
	 * @param string $path The file.
	 */
	public static function of( string $path ): int {
		$size = wp_getimagesize( $path );
		return is_array( $size ) ? (int) $size[0] * (int) $size[1] : 0;
	}

	/**
	 * Whether a file may be decoded: its header gives a size, and it holds no more than the cap.
	 *
	 * @since 1.7.0
	 *
	 * @param string $path The file.
	 * @param int    $most The cap.
	 */
	public static function holds( string $path, int $most = self::MOST ): bool {
		$pixels = self::of( $path );
		return $pixels > 0 && $pixels <= $most;
	}
}
