<?php
/**
 * A wheel's face, read from a photo.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Scene\WheelFace;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Support\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A photo's wheel face, read as `WpWheelFaces` describes, split from it so a pack's gallery photos are read the same way
 * as a wheel's featured one (L3-5, D-1954): `WpWheelFaces` reads a part's featured photo through it, and `WpWheelPacks`
 * a gallery photo. The answers are kept under the same names as before.
 *
 * @since 1.8.0
 */
final class PhotoFaces {

	/**
	 * How long an answer is kept: a month, past which it is read again.
	 */
	private const int KEEP = 30 * 86400;

	/**
	 * The transient's name before a photo's attachment ID, under which its answer is kept for the hour (D-1778).
	 */
	private const string SEEN = Options::TRANSIENT_PREFIX . 'wheel_face_seen_';

	/**
	 * Constructor.
	 *
	 * @since 1.8.0
	 *
	 * @param list<string> $libraries `gd`, `imagick`: the tests pass one to read with it alone.
	 * @param Logger|null  $logger    Where a file too large or unreadable is logged, once.
	 * @param int          $most      The most pixels a file read may hold: the tests pass a smaller cap.
	 */
	public function __construct( private array $libraries = WpLayerFile::LIBRARIES, private ?Logger $logger = null, private int $most = PixelCap::MOST ) {}

	/**
	 * A photo's face, or why there is none; null where there is no photo.
	 *
	 * @since 1.8.0
	 *
	 * @param int $attachment The photo's attachment ID, or 0 for none.
	 * @return array{url: string, x: int, y: int, size: int, tread: string}|array{refused: string}|null
	 */
	public function of( int $attachment ): ?array {
		$seen = $attachment > 0 ? self::seen( $attachment ) : null;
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
		$file = $attachment > 0 ? PhotoGrid::path( $attachment ) : null;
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
		[ $width, $height, $pixels ] = PhotoGrid::size( $attachment, $file );
		if ( 0 === $pixels ) {
			return $this->refused( WpWheelFaces::UNSIZED, $attachment, $pixels );
		}
		if ( $pixels > $this->most ) {
			return $this->refused( WpWheelFaces::TOO_LARGE, $attachment, $pixels );
		}
		$grid = PhotoGrid::grid( $file, $this->libraries, WpWheelFaces::SIDE, WpWheelFaces::SIDE );
		if ( null === $grid ) {
			return $this->refused( WpWheelFaces::UNREADABLE, $attachment, $pixels );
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
				WpWheelFaces::TOO_LARGE => 'A wheel photo was not read for the 3D view: it holds more pixels than the cap.',
				WpWheelFaces::UNSIZED   => 'A wheel photo was not read for the 3D view: its size is not known, so the cap can\'t be held.',
			)[ $why ] ?? 'A wheel photo could not be read for the 3D view.',
			array(
				'refused'    => $why,
				'attachment' => $attachment,
				'pixels'     => $pixels,
			)
		);
		return array( 'refused' => $why );
	}
}
