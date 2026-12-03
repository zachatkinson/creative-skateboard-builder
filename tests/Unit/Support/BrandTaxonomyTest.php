<?php
/**
 * WooCommerce's brands taxonomy, named once.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Support;

use CreativeBranding\SkateboardBuilder\Support\BrandTaxonomy;
use PHPUnit\Framework\TestCase;

/**
 * C-68 (D-1353): `product_brand` is written in one place, which the adapters and the Build tab both read.
 */
final class BrandTaxonomyTest extends TestCase {

	public function test_the_brands_taxonomy_is_named_in_one_place(): void {
		self::assertSame( 'product_brand', BrandTaxonomy::NAME );
		$root  = dirname( __DIR__, 3 ) . '/src';
		$found = array();
		foreach ( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $root, \FilesystemIterator::SKIP_DOTS ) ) as $file ) {
			if ( $file instanceof \SplFileInfo && 'php' === $file->getExtension() && str_contains( (string) file_get_contents( $file->getPathname() ), "'product_brand'" ) ) {
				$found[] = substr( $file->getPathname(), strlen( $root ) + 1 );
			}
		}
		self::assertSame( array( 'Support/BrandTaxonomy.php' ), $found );
	}
}
