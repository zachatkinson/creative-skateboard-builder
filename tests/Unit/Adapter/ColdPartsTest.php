<?php
/**
 * Parts' meta and posts read together.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Adapter;

use CreativeBranding\SkateboardBuilder\Adapter\ColdParts;
use CreativeBranding\SkateboardBuilder\Port\ProductMeta;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.9.0 release audit's COH-B5-10 (D-2338): the layer images and the parts kept out each read parts' meta and
 * posts together, and the layer images read the sizes' products' meta alone, their posts one by one.
 */
final class ColdPartsTest extends TestCase {

	// Cleared before as well as after, so a record a test reads exactly holds its own calls alone (ALL-K-5).
	protected function setUp(): void {
		unset( $GLOBALS['cbuild_test_cache'], $GLOBALS['cbuild_test_primed'] );
	}

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_cache'], $GLOBALS['cbuild_test_primed'] );
	}

	/**
	 * A product meta that notes what it is asked to read.
	 *
	 * @param list<list<int>> $asked What it was asked.
	 */
	private static function meta( array &$asked ): ProductMeta {
		return new class( $asked ) implements ProductMeta {
			/**
			 * Constructor.
			 *
			 * @param list<list<int>> $asked What it was asked.
			 */
			public function __construct( private array &$asked ) {}

			public function prime( int ...$products ): void {
				$this->asked[] = array_values( $products );
			}

			public function primeWithParents( int ...$products ): void {}
		};
	}

	public function test_the_parts_not_read_yet_are_read_together_and_one_alone_is_left_to_woocommerce(): void {
		$asked                                         = array();
		$GLOBALS['cbuild_test_cache']['post_meta'][ 5 ] = array();
		ColdParts::prime( self::meta( $asked ), array( 4, 5, 6, 4 ) );
		self::assertSame( array( array( 4, 5, 6, 4 ) ), $asked, 'the plugin\'s meta, for each' );
		self::assertSame( array( array( array( 4, 6 ), true, true ) ), $GLOBALS['cbuild_test_primed'], 'the posts, meta and terms of those not read yet, together' );
		ColdParts::prime( null, array( 7 ) );
		self::assertCount( 1, $GLOBALS['cbuild_test_primed'], 'one part is read as WooCommerce reads it' );
	}

	public function test_the_layer_images_read_the_sizes_products_as_they_read_the_parts(): void {
		// Read by SourceCode, comments left out, in any spacing (the 1.11.0 release audit's ALL-K2-26).
		$code = SourceCode::code( 'src/Adapter/WpLayerImages.php' );
		self::assertSame( 2, preg_match_all( '/ColdParts::prime\(\s*\$this->meta\s*,/', $code ), 'the parts and the sizes\' products' );
		self::assertDoesNotMatchRegularExpression( '/[\'"]post_meta[\'"]/', $code );
	}
}
