<?php
/**
 * A part's photo, its product's for a size with none, on real WordPress.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Adapter\PartPhoto;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\LayerFiles;
use WC_Product_Simple;
use WC_Product_Variable;
use WC_Product_Variation;

/**
 * D-2060: the 3D view's readers find a part's photo in one place, as `WC_Product_Variation::get_image_id()` does, and
 * find several parts' photos together.
 */
final class PartPhotoTest extends IntegrationTestCase {

	/**
	 * A product with this photo.
	 *
	 * @param int $photo The photo's attachment ID, or 0 for none.
	 * @return int The product's ID.
	 */
	private static function simple( int $photo ): int {
		$product = new WC_Product_Simple();
		$product->set_name( 'Part' );
		$product->set_image_id( $photo );
		return $product->save();
	}

	/**
	 * A size of a product with this photo.
	 *
	 * @param int $product The product's photo.
	 * @param int $own     The size's own photo, or 0 for none.
	 * @return int The size's ID.
	 */
	private static function size( int $product, int $own = 0 ): int {
		$parent = new WC_Product_Variable();
		$parent->set_name( 'Part in sizes' );
		$parent->set_image_id( $product );
		$size = new WC_Product_Variation();
		$size->set_parent_id( $parent->save() );
		$size->set_image_id( $own );
		return $size->save();
	}

	public function test_a_size_with_none_of_its_own_has_its_products_photo_and_the_photos_are_found_together(): void {
		$photos = array( LayerFiles::attachment( 40, 40 ), LayerFiles::attachment( 40, 40 ), LayerFiles::attachment( 40, 40 ), LayerFiles::attachment( 40, 40 ) );
		$parts  = array( self::simple( $photos[0] ), self::simple( 0 ), self::size( $photos[1] ), self::size( $photos[2] ), self::size( $photos[0], $photos[3] ) );
		$found  = array( $photos[0], 0, $photos[1], $photos[2], $photos[3] );
		self::assertSame( $found, array_map( PartPhoto::of( ... ), $parts ), 'one at a time' );

		wp_cache_flush();
		$queries = get_num_queries();
		self::assertSame( $found, PartPhoto::ofEach( $parts ), 'together' );
		self::assertSame( 4, get_num_queries() - $queries, 'the parts\' posts and meta, then the two sizes\' products\', each read together' );

		$queries = get_num_queries();
		self::assertSame( $found, PartPhoto::ofEach( $parts ) );
		self::assertSame( array(), PartPhoto::ofEach( array() ) );
		self::assertSame( 0, get_num_queries() - $queries, 'none where they are read already' );
	}
}
