<?php
/**
 * The parts' colours, read from their featured photos with GD or Imagick.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Scene\PartColour;
use CreativeBranding\SkateboardBuilder\Port\PartColours;
use CreativeBranding\SkateboardBuilder\Support\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A part's photo is its product's featured image, read as the wheels' faces are (`PhotoGrid`, `WpWheelFaces`): at
 * `medium` where WordPress made it, into a grid of 64 by 64 samples, a file over the pixel cap or of no known size not
 * decoded. The domain names the colour (`PartColour`, D-1953). The answer is kept for a day by the photo's ID with the
 * file and its time, so a state route answer reads it in one query, a photo written over in place is read again at once,
 * and one edited in the Media Library, which keeps its file under a new name, within the day.
 *
 * @since 1.8.0
 */
final class WpPartColours implements PartColours {

	/**
	 * The grid's samples a side, as the wheels' faces have.
	 */
	private const int SIDE = WpWheelFaces::SIDE;

	/**
	 * The transient's name before a photo's attachment ID.
	 */
	private const string KEPT = Options::TRANSIENT_PREFIX . 'part_colour_';

	/**
	 * Constructor.
	 *
	 * @since 1.8.0
	 *
	 * @param list<string> $libraries `gd`, `imagick`: the tests pass one to read with it alone.
	 * @param int          $most      The most pixels a file read may hold: the tests pass a smaller cap.
	 */
	public function __construct( private array $libraries = WpLayerFile::LIBRARIES, private int $most = PixelCap::MOST ) {}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.8.0
	 *
	 * @param int $part The part's product ID.
	 * @return array{finish: string, color: string}|null
	 */
	public function of( int $part ): ?array {
		$attachment = (int) get_post_thumbnail_id( $part );
		if ( $attachment <= 0 ) {
			return null;
		}
		$kept = get_transient( self::KEPT . $attachment );
		if ( is_array( $kept ) && is_string( $kept['file'] ?? null ) && is_int( $kept['at'] ?? null ) && is_file( $kept['file'] ) && filemtime( $kept['file'] ) === $kept['at'] ) {
			return self::colour( $kept['colour'] ?? null );
		}
		$file = PhotoGrid::path( $attachment );
		if ( null === $file ) {
			return null;
		}
		$colour = $this->read( $attachment, $file );
		set_transient(
			self::KEPT . $attachment,
			array(
				'file'   => $file,
				'at'     => (int) filemtime( $file ),
				'colour' => $colour,
			),
			DAY_IN_SECONDS
		);
		return $colour;
	}

	/**
	 * The photo's colour, or null where it is over the cap, of no known size, unreadable or shows too little of a part.
	 *
	 * @param int    $attachment The photo's attachment ID.
	 * @param string $file       The file read.
	 * @return array{finish: string, color: string}|null
	 */
	private function read( int $attachment, string $file ): ?array {
		$pixels = PhotoGrid::size( $attachment, $file )[2];
		$grid   = $pixels > 0 && $pixels <= $this->most ? PhotoGrid::grid( $file, $this->libraries, self::SIDE, self::SIDE ) : null;
		$read   = null === $grid ? null : PartColour::read( $grid );
		return null === $read ? null : array(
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
