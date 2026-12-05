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
use CreativeBranding\SkateboardBuilder\Support\PackMeta;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads a wheel part's `_cbuild_pack` and gives the domain each source of its faces, read only when the domain asks
 * (`PackFaces`, D-1954): a listed wheel's face and a gallery photo's as `WpWheelFaces` reads a featured photo, kept as
 * it keeps them, and the featured photo split by `GridSplit`, read once for each file it is and the answer kept for 30
 * days, as a wheel's face is. A part with no pack meta is no pack, and nothing is read.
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
	 * @param list<string> $libraries `gd`, `imagick`: the tests pass one to read with it alone.
	 * @param int          $most      The most pixels a file split may hold: the tests pass a smaller cap.
	 * @param Logger|null  $logger    Where a photo refused is logged, once.
	 */
	public function __construct( private WheelFaces $faces, private PhotoFaces $photos, array $libraries = WpLayerFile::LIBRARIES, int $most = PixelCap::MOST, ?Logger $logger = null ) {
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
		$pack    = $product instanceof WC_Product ? $product->get_meta( PackMeta::KEY, true ) : null;
		if ( ! $product instanceof WC_Product || ! is_array( $pack ) ) {
			return array();
		}
		$wheels = self::ids( $pack['wheels'] ?? null );
		$mixed  = true === ( $pack['mixed'] ?? null );
		self::prime( $wheels );
		return PackFaces::of(
			$wheels,
			$mixed,
			array_values( array_map( 'intval', $product->get_gallery_image_ids() ) ),
			fn( int $wheel ): ?array => self::boxed( $this->faces->of( $wheel ) ),
			fn( int $photo ): ?array => self::boxed( $this->photos->of( $photo ) ),
			fn(): ?array => $this->split( Cast::int( $product->get_image_id() ) ),
		);
	}

	/**
	 * The listed wheels' posts, their meta and terms, and their faces' kept readings, read together before each is
	 * asked for: a query each, not three a wheel (the 1.8.0 release audit's PERF-1, D-2038).
	 *
	 * @param list<int> $wheels The listed wheels' product IDs.
	 */
	private static function prime( array $wheels ): void {
		if ( array() === $wheels ) {
			return;
		}
		_prime_post_caches( $wheels, true, true );
		PhotoReading::prime( 'wheel_face_', array_map( static fn( int $wheel ): int => (int) get_post_thumbnail_id( $wheel ), $wheels ) );
	}

	/**
	 * The listed wheels' IDs, each a positive whole number, in order.
	 *
	 * @param mixed $wheels What the meta holds.
	 * @return list<int>
	 */
	private static function ids( mixed $wheels ): array {
		return is_array( $wheels ) ? array_values( array_filter( array_map( 'intval', array_filter( $wheels, 'is_numeric' ) ), static fn( int $id ): bool => $id > 0 ) ) : array();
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
