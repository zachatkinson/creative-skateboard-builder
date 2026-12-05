<?php
/**
 * A wheel pack's four faces, from the listed wheels, the gallery or the featured photo.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Scene\GridSplit;
use CreativeBranding\SkateboardBuilder\Domain\Scene\PackFaces;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Port\WheelFaces;
use CreativeBranding\SkateboardBuilder\Port\WheelPackFaces;
use CreativeBranding\SkateboardBuilder\Port\WheelPacks;
use CreativeBranding\SkateboardBuilder\Support\PackMeta;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads a wheel part's `_cbuild_pack` through `PackMeta::read()` and gives the domain each source of its faces, read
 * only when the domain asks (`PackFaces`, D-1954): a listed wheel's face and a gallery photo's as `WpWheelFaces` reads
 * a featured photo, kept as it keeps them, and the featured photo split by `GridSplit`, read once for each file it is
 * and the answer kept for 30 days, as a wheel's face is. A part with no pack meta is no pack, and nothing is read. The
 * listed wheels are checked on read as on save (D-2010): one that is no published wheel part now gives no face.
 *
 * @phpstan-type Face array{url: string, x: int, y: int, w: int, h: int, tread: string}
 *
 * @since 1.8.0
 */
final class WpWheelPacks implements WheelPackFaces {

	/**
	 * Reads the featured photo and keeps its split (COH-1, D-2012).
	 *
	 * @var PhotoReading
	 */
	private PhotoReading $reading;

	/**
	 * Constructor.
	 *
	 * @since 1.8.0
	 *
	 * @param WheelFaces   $faces     The listed wheels' faces.
	 * @param PhotoFaces   $photos    A gallery photo's face.
	 * @param WheelPacks   $packs     Which listed wheels are published wheel parts now.
	 * @param list<string> $libraries `gd`, `imagick`: the tests pass one to read with it alone.
	 * @param int          $most      The most pixels a file split may hold: the tests pass a smaller cap.
	 * @param Logger|null  $logger    Where a photo refused is logged, once.
	 */
	public function __construct( private WheelFaces $faces, private PhotoFaces $photos, private WheelPacks $packs, array $libraries = WpLayerFile::LIBRARIES, int $most = PixelCap::MOST, ?Logger $logger = null ) {
		$this->reading = new PhotoReading( $libraries, $logger, $most );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.8.0
	 *
	 * @param int $part The wheel part's product ID.
	 * @return list<Face>
	 */
	public function faces( int $part ): array {
		$product = wc_get_product( $part );
		$stored  = $product instanceof WC_Product ? $product->get_meta( PackMeta::KEY, true ) : null;
		if ( ! $product instanceof WC_Product || ! is_array( $stored ) ) {
			return array();
		}
		$pack = PackMeta::read( $stored );
		// A wheel drafted, made private or deleted since the pack was saved is no published wheel part now: it gives
		// no face, so its photo never reaches the answer, and the domain passes the list over whole (M18.md:91).
		$wheels = array() === $pack['wheels'] ? array() : $this->published( $pack['wheels'] );
		return PackFaces::of(
			$pack['wheels'],
			$pack['mixed'],
			array_values( array_map( 'intval', $product->get_gallery_image_ids() ) ),
			fn( int $wheel ): ?array => in_array( $wheel, $wheels, true ) ? self::boxed( $this->faces->of( $wheel ) ) : null,
			fn( int $photo ): ?array => self::boxed( $this->photos->of( $photo ) ),
			fn(): ?array => $this->split( Cast::int( $product->get_image_id() ) ),
		);
	}

	/**
	 * The listed wheels that are published wheel parts now, with their posts, meta and terms read together first, and
	 * then the kept readings of those wheels' faces alone: a query each, not three a wheel (the 1.8.0 release audit's
	 * PERF-1, D-2038), and once a call (D-2010).
	 *
	 * @param non-empty-list<int> $listed The listed wheels' product IDs.
	 * @return list<int>
	 */
	private function published( array $listed ): array {
		_prime_post_caches( $listed, true, true );
		$wheels = $this->packs->wheelParts( ...$listed );
		if ( array() !== $wheels ) {
			PhotoReading::prime( 'wheel_face_', array_map( static fn( int $wheel ): int => (int) get_post_thumbnail_id( $wheel ), $wheels ) );
		}
		return $wheels;
	}

	/**
	 * A single wheel's face as a pack's: its square box as a width and a height.
	 *
	 * @param array{url: string, x: int, y: int, size: int, tread: string}|array{refused: string}|null $face The face, why there is none, or none.
	 * @return Face|null
	 */
	private static function boxed( ?array $face ): ?array {
		if ( ! isset( $face['url'], $face['x'], $face['y'], $face['size'], $face['tread'] ) ) {
			return null;
		}
		return array(
			'url'   => $face['url'],
			'x'     => $face['x'],
			'y'     => $face['y'],
			'w'     => $face['size'],
			'h'     => $face['size'],
			'tread' => $face['tread'],
		);
	}

	/**
	 * The featured photo's four faces, split, or null where it is of neither shape, over the cap or of no known size,
	 * unreadable, or a cell gives no face.
	 *
	 * @param int $attachment The featured photo's attachment ID, or 0 for none.
	 * @return list<Face>|null
	 */
	private function split( int $attachment ): ?array {
		$read = $this->reading->read( 'pack_split_', $attachment, self::read( ... ) );
		$url  = $read['url'] ?? null;
		if ( null === $read || null === $url ) {
			return null;
		}
		$faces = is_array( $read['answer']['faces'] ?? null ) ? $read['answer']['faces'] : array();
		$split = array();
		foreach ( $faces as $face ) {
			if ( ! is_array( $face ) || ! is_int( $face['x'] ?? null ) || ! is_int( $face['y'] ?? null ) || ! is_int( $face['w'] ?? null ) || ! is_int( $face['h'] ?? null ) || ! is_string( $face['tread'] ?? null ) ) {
				return null;
			}
			$split[] = array(
				'url'   => $url,
				'x'     => $face['x'],
				'y'     => $face['y'],
				'w'     => $face['w'],
				'h'     => $face['h'],
				'tread' => $face['tread'],
			);
		}
		return array() === $split ? null : $split;
	}

	/**
	 * The split's boxes, read from the grid, or none where the photo is of neither shape or a cell gives no face.
	 *
	 * @param int                                                                               $width  The photo's listed width.
	 * @param int                                                                               $height The photo's listed height.
	 * @param Closure(positive-int, positive-int): (list<list<array{int, int, int, int}>>|null) $grid   Samples the file.
	 * @return array{faces: list<array{x: int, y: int, w: int, h: int, tread: string}>}
	 */
	private static function read( int $width, int $height, Closure $grid ): array {
		$size    = GridSplit::grid( $width, $height );
		$samples = null === $size ? null : $grid( $size[0], $size[1] );
		return array( 'faces' => null === $samples ? array() : GridSplit::faces( $width, $height, $samples ) ?? array() );
	}
}
