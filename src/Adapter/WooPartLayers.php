<?php
/**
 * The parts' own layer images through WooCommerce's products.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Kit\DistinctIds;
use CreativeBranding\SkateboardBuilder\Port\NamedLayers;
use CreativeBranding\SkateboardBuilder\Port\PartLayers;
use CreativeBranding\SkateboardBuilder\Support\LayerWrite;
use CreativeBranding\SkateboardBuilder\Support\Primed;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A part's own layer image is its `_cbuild_layer` meta, read and written through the product's CRUD, as the Part specs
 * panel's field writes it; the save queues the part's index job (IndexHooks). Finding an image by its file's name is
 * `WooNamedLayers`' from 1.10.0 (ALL-E5, D-2983); the three methods that ask it stay here, each passed on, for
 * `Port\PartLayers` and for 1.9.0's container, which answers `Port\NamedLayers` with this class (D-208).
 *
 * @since 1.0.0
 */
final class WooPartLayers implements PartLayers, NamedLayers {

	/**
	 * Each part's own layer image, and whether it is a variation. The images' posts and meta are read with them, so
	 * their file names cost nothing more.
	 *
	 * @since 1.0.0
	 *
	 * @param int ...$parts Product or variation IDs.
	 * @return array<int, array{own: int, variation: bool}>
	 */
	public function owned( int ...$parts ): array {
		// Read together, and the layer image by the one rule every reader keeps (the 1.6.0 audit's S4-10, D-1828).
		$loaded = ( new Products() )->load( ...$parts );
		$owned  = array();
		foreach ( $parts as $part ) {
			$product = $loaded[ $part ] ?? null;
			if ( null !== $product ) {
				$owned[ $part ] = array(
					'own'       => PartMeta::layer( $product ),
					'variation' => $product->is_type( 'variation' ),
				);
			}
		}
		// The images' posts and meta, read together, so each image's file name that follows (`fileName()`, for the
		// export's column and the import's own-image check) asks no query of its own (the 1.9.0 audit's ALL-A2-2).
		$images = DistinctIds::of( array_column( $owned, 'own' ) );
		if ( array() !== $images ) {
			Primed::posts( $images, false, true );
		}
		return $owned;
	}

	/**
	 * The images whose file has this name (`WooNamedLayers::named()`).
	 *
	 * @since 1.0.0
	 *
	 * @param string $file A file's name.
	 * @return list<int>
	 */
	public function named( string $file ): array {
		return ( new WooNamedLayers() )->named( $file );
	}

	/**
	 * The images with each of these names (`WooNamedLayers::allNamed()`).
	 *
	 * @since 1.7.0
	 * @api Nothing of this release asks it here: the container answers `Port\NamedLayers` with `WooNamedLayers` (the
	 *      1.10.0 audit's ALL-E5, D-2983). 1.15.0's container still lists this method
	 *      (`tests/Fixtures/previous-release/services.json`): its `LayerColumn` calls `allNamed()` on a `Port\NamedLayers`,
	 *      which this class is, and a request that began on 1.15.0 may run it (D-208, D-4281). It goes in 1.17.0 if
	 *      1.16.0's list no longer names it (D-2584, D-3686).
	 *
	 * @deprecated 1.10.0 Use `WooNamedLayers::allNamed()`.
	 *
	 * @param string ...$files Files' names.
	 * @return array<string, list<int>>
	 */
	public function allNamed( string ...$files ): array {
		return ( new WooNamedLayers() )->allNamed( ...$files );
	}

	/**
	 * An image's file name as it was uploaded (`WooNamedLayers::fileName()`).
	 *
	 * @since 1.0.0
	 *
	 * @param int $attachment The attachment's ID.
	 */
	public function fileName( int $attachment ): string {
		return ( new WooNamedLayers() )->fileName( $attachment );
	}

	/**
	 * Set a part's own layer image, or remove it.
	 *
	 * @since 1.0.0
	 *
	 * @param int $part       A product's or variation's ID.
	 * @param int $attachment The image's attachment ID, or 0.
	 */
	public function assign( int $part, int $attachment ): void {
		$product = wc_get_product( $part );
		if ( ! $product instanceof WC_Product ) {
			return;
		}
		LayerWrite::put( $product, $attachment );
		$product->save();
	}
}
