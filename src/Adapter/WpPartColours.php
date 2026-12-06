<?php
/**
 * The parts' colours, read from their featured photos with GD or Imagick.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Scene\PartColour;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Port\PartColours;
use CreativeBranding\SkateboardBuilder\Support\PhotoReadings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A part's photo is its featured image, or its product's for a size with none of its own (`PartPhoto`, D-2060), read
 * as the wheels' faces are, through `PhotoReading` (COH-1, D-2012): at `medium` where WordPress made it, into a grid
 * of 64 by 64 samples, a file over the pixel cap or of no known size not decoded, the answer kept for 30 days and read
 * first in the index job a save queues (`PartPhotos`). The domain names the colour (`PartColour`, D-1953).
 *
 * @since 1.8.0
 */
final class WpPartColours implements PartColours {

	/**
	 * The grid's samples a side, as the wheels' faces have.
	 */
	private const int SIDE = WpWheelFaces::SIDE;

	/**
	 * What is read, the start of the kept answer's name.
	 */
	private const string KIND = PhotoReadings::PART_COLOUR;

	/**
	 * Reads the photo and keeps its colour (COH-1, D-2012).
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
	 * @param int          $most      The most pixels a file read may hold: the tests pass a smaller cap.
	 * @param Logger|null  $logger    Where a photo refused is logged, once.
	 */
	public function __construct( array $libraries = WpLayerFile::LIBRARIES, int $most = PixelCap::MOST, ?Logger $logger = null ) {
		$this->reading = new PhotoReading( $libraries, $logger, $most );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.8.0
	 *
	 * @param int $part The part's product ID.
	 * @return array{finish: string, color: string}|null
	 */
	public function of( int $part ): ?array {
		$read = $this->reading->read( self::KIND, PartPhoto::of( $part ), self::read( ... ) );
		return null === $read ? null : self::colour( $read['answer'] );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.8.0
	 *
	 * @param list<int> $parts The parts' product IDs.
	 */
	public function prime( array $parts ): void {
		PhotoReading::prime( self::KIND, PartPhoto::ofEach( $parts ) );
	}

	/**
	 * The photo's colour, or no colour where it shows too little of a part.
	 *
	 * @param int                                                                               $width  The photo's listed width.
	 * @param int                                                                               $height The photo's listed height.
	 * @param Closure(positive-int, positive-int): (list<list<array{int, int, int, int}>>|null) $grid   Samples the file.
	 * @return array{finish?: string, color?: string}
	 */
	private static function read( int $width, int $height, Closure $grid ): array {
		unset( $width, $height );
		$samples = $grid( self::SIDE, self::SIDE );
		$read    = null === $samples ? null : PartColour::read( $samples );
		return null === $read ? array() : array(
			'finish' => $read->finish->value,
			'color'  => $read->color,
		);
	}

	/**
	 * A kept colour, or null where none was kept or what was kept is not one.
	 *
	 * @param mixed $kept What was kept.
	 * @return array{finish: string, color: string}|null
	 */
	private static function colour( mixed $kept ): ?array {
		return is_array( $kept ) && is_string( $kept['finish'] ?? null ) && is_string( $kept['color'] ?? null ) ? array(
			'finish' => $kept['finish'],
			'color'  => $kept['color'],
		) : null;
	}
}
