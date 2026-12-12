<?php
/**
 * A product photo as a grid of samples, for the domain to read.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use GdImage;
use Imagick;
use ImagickException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads a photo into a grid of samples, each red, green, blue and opacity from 0 to 255, for the domain's readers: a
 * wheel's face (`WheelFace`, 1.5.0) and a part's colour (`PartColour`, D-1953). Split from `WpWheelFaces` so the two
 * read a photo alike: its `medium` size where WordPress made one, else the photo; by GD from the file's own bytes, or
 * by Imagick where GD cannot read it. The caller holds the pixel cap, from `size()`, before it asks for the grid.
 *
 * @since 1.8.0
 */
final class PhotoGrid {

	/**
	 * The file to read: the photo's `medium` size where WordPress made one, else the photo.
	 *
	 * @since 1.8.0
	 *
	 * @param int $attachment The attachment's ID.
	 */
	public static function path( int $attachment ): ?string {
		$whole = get_attached_file( $attachment );
		if ( ! is_string( $whole ) || '' === $whole ) {
			return null;
		}
		$meta  = wp_get_attachment_metadata( $attachment );
		$small = is_array( $meta ) && isset( $meta['sizes']['medium']['file'] ) && is_string( $meta['sizes']['medium']['file'] ) ? dirname( $whole ) . '/' . $meta['sizes']['medium']['file'] : null;
		foreach ( array( $small, $whole ) as $path ) {
			if ( null !== $path && is_readable( $path ) ) {
				return $path;
			}
		}
		return null;
	}

	/**
	 * The photo's width and height as WordPress listed them, and the pixels the file holds: by its own size, else by
	 * the listed one, since no size WordPress made of the photo is larger; 0 where neither is known (D-1090).
	 *
	 * @since 1.8.0
	 *
	 * @param int    $attachment The photo's attachment ID.
	 * @param string $file       The file to read.
	 * @return array{int, int, int}
	 */
	public static function size( int $attachment, string $file ): array {
		$meta   = wp_get_attachment_metadata( $attachment );
		$width  = is_array( $meta ) && isset( $meta['width'] ) && is_int( $meta['width'] ) ? $meta['width'] : 0;
		$height = is_array( $meta ) && isset( $meta['height'] ) && is_int( $meta['height'] ) ? $meta['height'] : 0;
		// The header's pixels (`PixelCap::of()`), else the Media Library's (ALL-E9).
		$pixels = PixelCap::of( $file );
		return array( $width, $height, $pixels > 0 ? $pixels : $width * $height );
	}

	/**
	 * The grid, by the first library that reads the file, or null where none does.
	 *
	 * @since 1.8.0
	 *
	 * @param string       $file      The file.
	 * @param list<string> $libraries `gd`, `imagick`, in the order tried.
	 * @param positive-int $across    Samples across.
	 * @param positive-int $down      Samples down.
	 * @return list<list<array{int, int, int, int}>>|null
	 */
	public static function grid( string $file, array $libraries, int $across, int $down ): ?array {
		$grid = null;
		foreach ( $libraries as $library ) {
			// Each library by its own name, and none for a name it does not know (TEST-2, D-2022).
			$grid ??= match ( $library ) {
				'gd'      => self::gd( $file, $across, $down ),
				'imagick' => self::imagick( $file, $across, $down ),
				default   => null,
			};
		}
		return $grid;
	}

	/**
	 * The grid, by GD, or null where GD cannot read the file. Its type is the file's own, from its first bytes; JPEG is
	 * read here, and PNG, WebP and AVIF as the layer images are (WpLayerFile). GD's alpha runs from 0, opaque, to 127,
	 * clear; the grid's from 0, clear, to 255, opaque.
	 *
	 * @param string       $file   The file.
	 * @param positive-int $across Samples across.
	 * @param positive-int $down   Samples down.
	 * @return list<list<array{int, int, int, int}>>|null
	 */
	private static function gd( string $file, int $across, int $down ): ?array {
		$type = wp_get_image_mime( $file );
		if ( 'image/jpeg' === $type ) {
			$image = null;
			if ( function_exists( 'imagecreatefromjpeg' ) ) {
				set_error_handler( static fn(): bool => true ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_set_error_handler -- Held for one decode, and put back below.
				try {
					$image = imagecreatefromjpeg( $file );
				} finally {
					restore_error_handler();
				}
			}
		} else {
			$image = is_string( $type ) ? WpLayerFile::gd( $file, $type ) : null;
		}
		if ( ! $image instanceof GdImage ) {
			return null;
		}
		$small = imagecreatetruecolor( $across, $down );
		if ( ! $small instanceof GdImage ) {
			return null;
		}
		// With blending off, the resampling writes each sample as it reads it, its opacity with it, over every pixel of
		// the grid: nothing of the new image's own black shows through, so it needs no clear fill first.
		imagealphablending( $small, false );
		imagecopyresampled( $small, $image, 0, 0, 0, 0, $across, $down, imagesx( $image ), imagesy( $image ) );
		$grid = array();
		for ( $y = 0; $y < $down; $y++ ) {
			$row = array();
			for ( $x = 0; $x < $across; $x++ ) {
				$colour = (int) imagecolorat( $small, $x, $y );
				$row[]  = array( ( $colour >> 16 ) & 0xFF, ( $colour >> 8 ) & 0xFF, $colour & 0xFF, intdiv( ( 127 - ( ( $colour >> 24 ) & 0x7F ) ) * 255, 127 ) );
			}
			$grid[] = $row;
		}
		return $grid;
	}

	/**
	 * The grid, by Imagick with the coder of the file's own type, or null where it cannot read it.
	 *
	 * @param string       $file   The file.
	 * @param positive-int $across Samples across.
	 * @param positive-int $down   Samples down.
	 * @return list<list<array{int, int, int, int}>>|null
	 */
	private static function imagick( string $file, int $across, int $down ): ?array {
		$type = (string) wp_get_image_mime( $file );
		try {
			$image = 'image/jpeg' === $type ? self::jpeg( $file ) : WpLayerFile::imagick( $file, $type );
			if ( null === $image ) {
				return null;
			}
			$image->resizeImage( $across, $down, Imagick::FILTER_TRIANGLE, 1 );
			$pixels = $image->exportImagePixels( 0, 0, $across, $down, 'RGBA', Imagick::PIXEL_CHAR );
		} catch ( ImagickException ) {
			return null;
		}
		$grid = array();
		foreach ( array_chunk( $pixels, 4 * $across ) as $row ) {
			$grid[] = array_map( static fn( array $pixel ): array => array( $pixel[0], $pixel[1], $pixel[2], $pixel[3] ), array_chunk( $row, 4 ) );
		}
		return $grid;
	}

	/**
	 * A JPEG read with Imagick's own coder, or null where it has none. The other types are read as the layer images
	 * are (WpLayerFile, S4-9).
	 *
	 * @param string $file The file.
	 */
	private static function jpeg( string $file ): ?Imagick {
		if ( ! class_exists( Imagick::class ) || array() === Imagick::queryFormats( 'JPEG' ) ) {
			return null;
		}
		$image = new Imagick();
		$image->readImage( 'JPEG:' . $file );
		return $image;
	}
}
