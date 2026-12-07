<?php
/**
 * A wheel's face, read from a photo.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Scene\WheelFace;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Support\PhotoReadings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A photo's wheel face, read as `WpWheelFaces` describes, split from it so a pack's gallery photos are read the same way
 * as a wheel's featured one (L3-5, D-1954): `WpWheelFaces` reads a part's featured photo through it, and `WpWheelPacks`
 * a gallery photo. The file, the cap, the keeping and the log are `PhotoReading`'s (COH-1, D-2012).
 *
 * @since 1.8.0
 */
final class PhotoFaces {

	/**
	 * Reads the photo and keeps its answer.
	 *
	 * @var PhotoReading
	 */
	private PhotoReading $reading;

	/**
	 * Constructor.
	 *
	 * @since 1.8.0
	 *
	 * @param list<string> $libraries `gd`, `imagick`: the tests pass one to read with it alone.
	 * @param Logger|null  $logger    Where a photo refused is logged, once.
	 * @param int          $most      The most pixels a file read may hold: the tests pass a smaller cap.
	 */
	public function __construct( array $libraries = WpLayerFile::LIBRARIES, ?Logger $logger = null, int $most = PixelCap::MOST ) {
		$this->reading = new PhotoReading( $libraries, $logger, $most );
	}

	/**
	 * A photo's face, or why there is none; null where there is no photo.
	 *
	 * @since 1.8.0
	 *
	 * @param int $attachment The photo's attachment ID, or 0 for none.
	 * @return array{url: string, x: int, y: int, size: int, tread: string}|array{refused: string}|null
	 */
	public function of( int $attachment ): ?array {
		$read = $this->reading->read( PhotoReadings::WHEEL_FACE, $attachment, self::face( ... ) );
		if ( null === $read ) {
			return null;
		}
		$kept = $read['answer'];
		$url  = $read['url'];
		if ( ! is_int( $kept['x'] ?? null ) || ! is_int( $kept['y'] ?? null ) || ! is_int( $kept['size'] ?? null ) || ! is_string( $kept['tread'] ?? null ) ) {
			// Why, as the domain or the reading said it; a kept answer that is neither is no face either.
			return array( 'refused' => is_string( $kept['refused'] ?? null ) ? $kept['refused'] : WheelFace::NOT_ONE_WHEEL );
		}
		return null === $url ? null : array(
			'url'   => $url,
			'x'     => $kept['x'],
			'y'     => $kept['y'],
			'size'  => $kept['size'],
			'tread' => $kept['tread'],
		);
	}

	/**
	 * The photo's face, or why there is none, as the domain reads its grid.
	 *
	 * @param int                                                                               $width  The photo's listed width.
	 * @param int                                                                               $height The photo's listed height.
	 * @param Closure(positive-int, positive-int): (list<list<array{int, int, int, int}>>|null) $grid   Samples the file.
	 * @return array{x: int, y: int, size: int, tread: string}|array{refused: string}
	 */
	private static function face( int $width, int $height, Closure $grid ): array {
		$samples = $grid( WpWheelFaces::SIDE, WpWheelFaces::SIDE );
		if ( null === $samples ) {
			return array( 'refused' => WpWheelFaces::UNREADABLE );
		}
		$face = WheelFace::read( $width, $height, $samples );
		// A face is refused, with no tread, or read, with one (WheelFace).
		if ( null === $face->tread ) {
			return array( 'refused' => $face->refused ?? WheelFace::NOT_ONE_WHEEL );
		}
		return array(
			'x'     => $face->x,
			'y'     => $face->y,
			'size'  => $face->size,
			'tread' => $face->tread,
		);
	}
}
