<?php
/**
 * The picture's one fit.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Picture;

use CreativeBranding\SkateboardBuilder\Domain\Picture\BoxFit;
use CreativeBranding\SkateboardBuilder\Domain\Picture\LayerImage;
use CreativeBranding\SkateboardBuilder\Domain\Picture\Renditions;
use PHPUnit\Framework\TestCase;

/**
 * The 1.6.0 audit's S1-5: the composed picture and the page's renditions fit a rectangle the same way and round with
 * the domain's Rounding, and the largest rendition is the size a layer image needs.
 */
final class BoxFitTest extends TestCase {

	private const SRC = __DIR__ . '/../../../../src/Domain/Picture/';

	public function test_a_rectangle_keeps_its_shape_and_the_tighter_side_decides(): void {
		self::assertSame( array( 50, 100 ), BoxFit::into( 100, 100, 200, 400 ), 'a tall one' );
		self::assertSame( array( 100, 50 ), BoxFit::into( 100, 100, 400, 200 ), 'a wide one' );
		self::assertSame( array( 13, 100 ), BoxFit::into( 100, 100, 1, 8 ), '12.5 rounds half up' );
		self::assertSame( array( 1, 100 ), BoxFit::into( 100, 100, 1, 1000 ), 'at least a pixel' );
	}

	public function test_the_largest_rendition_is_what_a_layer_image_needs(): void {
		$box   = array( 2095500, 8128000 );
		$needs = LayerImage::needs( $box );
		$sizes = Renditions::of( $box, 10 * $needs[0], 10 * $needs[1] );
		self::assertSame( $needs, $sizes[ count( $sizes ) - 1 ] );
	}

	public function test_the_composition_and_the_renditions_fit_and_round_in_one_place(): void {
		$copies = array();
		foreach ( array( 'Composition.php', 'Renditions.php' ) as $file ) {
			$code = (string) file_get_contents( self::SRC . $file );
			if ( preg_match_all( '/intdiv\( 2 \*|function rounded\(|max\( 1, min\(/', $code, $found ) > 0 ) {
				$copies[] = $file . ': ' . implode( ', ', $found[0] );
			}
		}
		if ( 1 !== preg_match( '/HALVES = array\([^)]*LayerImage::DENSITY \)/', (string) file_get_contents( self::SRC . 'Renditions.php' ) ) ) {
			$copies[] = 'Renditions.php: its top density is not LayerImage::DENSITY';
		}
		self::assertSame( array(), $copies, 'S1-5: BoxFit::into(), Rounding::halfUp() and LayerImage::DENSITY' );
	}
}
