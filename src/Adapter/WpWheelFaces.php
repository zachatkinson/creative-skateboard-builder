<?php
/**
 * The wheels' outer faces, read from their featured photos with GD or Imagick.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Scene\WheelFace;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Port\WheelFaces;
use CreativeBranding\SkateboardBuilder\Support\Options;
use GdImage;
use Imagick;
use ImagickException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A wheel's photo is its product's featured image. It is read at WordPress's `medium` size where that was made, else
 * whole, into a grid of 64 by 64 samples: by GD, from the file's own bytes, or by Imagick where GD cannot read it. The
 * domain decides from the grid (WheelFace). The answer, a face or a refusal, is kept in a transient named by the file
 * and its time, so a new photo is read again and the old answer is let lapse. A file over `MOST_PIXELS` is not decoded,
 * as it would be inside a shopper's request. Where the file gives no size, the size WordPress listed for the photo
 * holds the cap, and a photo of no known size is not decoded. A file refused is logged once, with the answer kept for
 * it (M15's audit, D-807; M16's, D-1090). From 1.7.0 the whole answer, with the photo's address, is also kept for the
 * hour by the photo's ID, so a state route answer reads it in one query (PERF-6, D-1778).
 *
 * The face is drawn from the photo at `medium_large`, 768 pixels across, where it was made: the box is in
 * ten-thousandths of the photo, so it holds at every size WordPress makes of it.
 *
 * @since 1.5.0
 */
final class WpWheelFaces implements WheelFaces {

	/**
	 * The grid's samples a side.
	 */
	public const SIDE = 64;

	/**
	 * The most pixels a file read may hold: 4,096 by 4,096, some 64 MB once GD decodes it.
	 */
	public const MOST_PIXELS = PixelCap::MOST;

	/**
	 * Why a file was not decoded: it holds more than the most pixels.
	 */
	public const TOO_LARGE = 'too_large';

	/**
	 * Why a file was not decoded: neither it nor WordPress gives its size, so the cap can't be held (D-1090).
	 */
	public const UNSIZED = 'unsized';

	/**
	 * Why a file gave no grid: no library could read it.
	 */
	public const UNREADABLE = 'unreadable';

	/**
	 * How long an answer is kept: a month, past which it is read again.
	 */
	private const KEEP = 30 * 86400;

	/**
	 * The transient's name before a photo's attachment ID, under which its answer is kept for the hour (D-1778).
	 */
	private const SEEN = Options::TRANSIENT_PREFIX . 'wheel_face_seen_';

	/**
	 * The libraries, in the order tried, and where a file refused is logged.
	 *
	 * @param list<string> $libraries `gd`, `imagick`: the tests pass one to read with it alone.
	 * @param Logger|null  $logger    Where a file too large or unreadable is logged, once.
	 * @param int          $most      The most pixels a file read may hold: the tests pass a smaller cap.
	 */
	public function __construct( private array $libraries = WpLayerFile::LIBRARIES, private ?Logger $logger = null, private int $most = self::MOST_PIXELS ) {}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.5.0
	 *
	 * @param int $part The wheel part's product ID.
	 * @return array{url: string, x: int, y: int, size: int, tread: string}|array{refused: string}|null
	 */
	public function of( int $part ): ?array {
		$attachment = (int) get_post_thumbnail_id( $part );
		$seen       = $attachment > 0 ? self::seen( $attachment ) : null;
		if ( null !== $seen ) {
			return $seen;
		}
		$face = $this->answer( $attachment );
		if ( null !== $face ) {
			set_transient( self::SEEN . $attachment, $face, HOUR_IN_SECONDS );
		}
		return $face['face'] ?? null;
	}

	/**
	 * The answer kept for a photo within the hour, while the file it was read from is as it was: one query on a site
	 * with no object cache, where the photo's post, its meta and the kept reading were three on every answer with the
	 * wheels' face (PERF-6, D-1778). A photo edited in the Media Library keeps its file under a new name, so the face
	 * follows it within the hour; one written over in place, at once.
	 *
	 * @param int $attachment The photo's attachment ID.
	 * @return array{url: string, x: int, y: int, size: int, tread: string}|array{refused: string}|null
	 */
	private static function seen( int $attachment ): ?array {
		$seen = get_transient( self::SEEN . $attachment );
		if ( ! is_array( $seen ) || ! is_string( $seen['file'] ?? null ) || ! is_int( $seen['at'] ?? null ) || ! is_array( $seen['face'] ?? null ) ) {
			return null;
		}
		$file = $seen['file'];
		if ( ! is_file( $file ) || filemtime( $file ) !== $seen['at'] ) {
			return null;
		}
		$face = $seen['face'];
		if ( is_string( $face['url'] ?? null ) && is_int( $face['x'] ?? null ) && is_int( $face['y'] ?? null ) && is_int( $face['size'] ?? null ) && is_string( $face['tread'] ?? null ) ) {
			return array(
				'url'   => $face['url'],
				'x'     => $face['x'],
				'y'     => $face['y'],
				'size'  => $face['size'],
				'tread' => $face['tread'],
			);
		}
		return is_string( $face['refused'] ?? null ) ? array( 'refused' => $face['refused'] ) : null;
	}

	/**
	 * The photo's face, or why there is none, as its file is now, with the file and its time.
	 *
	 * @param int $attachment The photo's attachment ID, or 0 for none.
	 * @return array{file: string, at: int, face: array{url: string, x: int, y: int, size: int, tread: string}|array{refused: string}}|null
	 */
	private function answer( int $attachment ): ?array {
		$file = $attachment > 0 ? self::path( $attachment ) : null;
		$url  = $attachment > 0 ? wp_get_attachment_image_url( $attachment, 'medium_large' ) : false;
		if ( null === $file || false === $url ) {
			return null;
		}
		$at   = (int) filemtime( $file );
		$key  = Options::TRANSIENT_PREFIX . 'wheel_face_' . md5( $attachment . '|' . $file . '|' . (string) $at );
		$kept = get_transient( $key );
		if ( ! is_array( $kept ) ) {
			$kept = $this->read( $attachment, $file );
			set_transient( $key, $kept, self::KEEP );
		}
		if ( ! isset( $kept['x'], $kept['y'], $kept['size'], $kept['tread'] ) || ! is_int( $kept['x'] ) || ! is_int( $kept['y'] ) || ! is_int( $kept['size'] ) || ! is_string( $kept['tread'] ) ) {
			// Why, as the domain or the reading said it; a kept answer that is neither is no face either.
			return array(
				'file' => $file,
				'at'   => $at,
				'face' => array( 'refused' => is_string( $kept['refused'] ?? null ) ? $kept['refused'] : WheelFace::NOT_ONE_WHEEL ),
			);
		}
		return array(
			'file' => $file,
			'at'   => $at,
			'face' => array(
				'url'   => $url,
				'x'     => $kept['x'],
				'y'     => $kept['y'],
				'size'  => $kept['size'],
				'tread' => $kept['tread'],
			),
		);
	}

	/**
	 * The photo's answer: its face, or why there is none.
	 *
	 * @param int    $attachment The photo's attachment ID.
	 * @param string $file       The file read.
	 * @return array{x: int, y: int, size: int, tread: string}|array{refused: string}
	 */
	private function read( int $attachment, string $file ): array {
		$meta   = wp_get_attachment_metadata( $attachment );
		$width  = is_array( $meta ) && isset( $meta['width'] ) && is_int( $meta['width'] ) ? $meta['width'] : 0;
		$height = is_array( $meta ) && isset( $meta['height'] ) && is_int( $meta['height'] ) ? $meta['height'] : 0;
		$size   = wp_getimagesize( $file );
		// Where the file gives no size, the photo's listed size holds the cap: no size WordPress made of it is larger.
		$pixels = is_array( $size ) ? (int) $size[0] * (int) $size[1] : $width * $height;
		if ( 0 === $pixels ) {
			return $this->refused( self::UNSIZED, $attachment, $pixels );
		}
		if ( $pixels > $this->most ) {
			return $this->refused( self::TOO_LARGE, $attachment, $pixels );
		}
		$grid = null;
		foreach ( $this->libraries as $library ) {
			$grid ??= 'gd' === $library ? self::gd( $file ) : self::imagick( $file );
		}
		if ( null === $grid ) {
			return $this->refused( self::UNREADABLE, $attachment, $pixels );
		}
		$face = WheelFace::read( $width, $height, $grid );
		if ( null !== $face->refused || null === $face->tread ) {
			return array( 'refused' => $face->refused ?? WheelFace::NOT_ONE_WHEEL );
		}
		return array(
			'x'     => $face->x,
			'y'     => $face->y,
			'size'  => $face->size,
			'tread' => $face->tread,
		);
	}

	/**
	 * A file refused before the domain reads it, logged: the answer is kept for the file, so it is logged once.
	 *
	 * @param string $why        Why: TOO_LARGE, UNSIZED or UNREADABLE.
	 * @param int    $attachment The photo's attachment ID.
	 * @param int    $pixels     The pixels the file holds, or 0 where its size is not known.
	 * @return array{refused: string}
	 */
	private function refused( string $why, int $attachment, int $pixels ): array {
		$this->logger?->log(
			Logger::WARNING,
			array(
				self::TOO_LARGE => 'A wheel photo was not read for the 3D view: it holds more pixels than the cap.',
				self::UNSIZED   => 'A wheel photo was not read for the 3D view: its size is not known, so the cap can\'t be held.',
			)[ $why ] ?? 'A wheel photo could not be read for the 3D view.',
			array(
				'refused'    => $why,
				'attachment' => $attachment,
				'pixels'     => $pixels,
			)
		);
		return array( 'refused' => $why );
	}

	/**
	 * The file to read: the photo's `medium` size where WordPress made one, else the photo.
	 *
	 * @param int $attachment The attachment's ID.
	 */
	private static function path( int $attachment ): ?string {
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
	 * The grid, by GD, or null where GD cannot read the file. Its type is the file's own, from its first bytes; JPEG is
	 * read here, and PNG, WebP and AVIF as the layer images are (WpLayerFile). GD's alpha runs from 0, opaque, to 127,
	 * clear; the grid's from 0, clear, to 255, opaque.
	 *
	 * @param string $file The file.
	 * @return list<list<array{int, int, int, int}>>|null
	 */
	private static function gd( string $file ): ?array {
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
		$small = imagecreatetruecolor( self::SIDE, self::SIDE );
		if ( ! $small instanceof GdImage ) {
			return null;
		}
		imagealphablending( $small, false );
		imagesavealpha( $small, true );
		imagefill( $small, 0, 0, (int) imagecolorallocatealpha( $small, 0, 0, 0, 127 ) );
		imagecopyresampled( $small, $image, 0, 0, 0, 0, self::SIDE, self::SIDE, imagesx( $image ), imagesy( $image ) );
		$grid = array();
		for ( $y = 0; $y < self::SIDE; $y++ ) {
			$row = array();
			for ( $x = 0; $x < self::SIDE; $x++ ) {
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
	 * @param string $file The file.
	 * @return list<list<array{int, int, int, int}>>|null
	 */
	private static function imagick( string $file ): ?array {
		$type = (string) wp_get_image_mime( $file );
		try {
			$image = 'image/jpeg' === $type ? self::jpeg( $file ) : WpLayerFile::imagick( $file, $type );
			if ( null === $image ) {
				return null;
			}
			$image->resizeImage( self::SIDE, self::SIDE, Imagick::FILTER_TRIANGLE, 1 );
			$pixels = $image->exportImagePixels( 0, 0, self::SIDE, self::SIDE, 'RGBA', Imagick::PIXEL_CHAR );
		} catch ( ImagickException ) {
			return null;
		}
		$grid = array();
		foreach ( array_chunk( array_map( 'intval', $pixels ), 4 * self::SIDE ) as $row ) {
			$grid[] = array_map( static fn( array $pixel ): array => array( $pixel[0] ?? 0, $pixel[1] ?? 0, $pixel[2] ?? 0, $pixel[3] ?? 0 ), array_chunk( $row, 4 ) );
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
