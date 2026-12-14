<?php
/**
 * The wheels' outer faces, read from their featured photos with GD or Imagick.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Port\FacePrimer;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Port\WheelFaces;
use CreativeBranding\SkateboardBuilder\Support\PhotoReadings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A wheel's photo is its featured image, or its product's for a size with none of its own (`PartPhoto`, D-2060). It is
 * read at WordPress's `medium` size where that was made, else whole, into a grid of 64 by 64 samples: by GD, from the
 * file's own bytes, or by Imagick where GD cannot read it. The domain decides from the grid (WheelFace). The answer, a
 * face or a refusal, is kept by `PhotoReading` for 30 days under the photo's ID (`cbuild_wheel_face_<ID>`), with the
 * file and its time it was read from, so a photo written over or edited is read again (D-2012; the 1.9.0 release
 * audit's COH-B5-13, D-2338, where this said the name was the file's and its time's). A file over `MOST_PIXELS` is not decoded,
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
final class WpWheelFaces implements WheelFaces, FacePrimer {

	/**
	 * The grid's samples a side.
	 */
	public const int SIDE = 64;

	/**
	 * The most pixels a file read may hold: 4,096 by 4,096, some 64 MB once GD decodes it.
	 */
	public const int MOST_PIXELS = PixelCap::MOST;

	/**
	 * Why a file was not decoded: it holds more than the most pixels.
	 */
	public const string TOO_LARGE = 'too_large';

	/**
	 * Why a file was not decoded: neither it nor WordPress gives its size, so the cap can't be held (D-1090).
	 */
	public const string UNSIZED = 'unsized';

	/**
	 * Why a file gave no grid: no library could read it.
	 */
	public const string UNREADABLE = 'unreadable';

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
		return ( new PhotoFaces( $this->libraries, $this->logger, $this->most ) )->of( PartPhoto::of( $part ) );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.9.0
	 *
	 * @param list<int> $parts The wheel parts' product IDs.
	 */
	public function prime( array $parts ): void {
		PhotoReading::prime( PhotoReadings::WHEEL_FACE, PartPhoto::ofEach( $parts ) );
	}
}
