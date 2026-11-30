<?php
/**
 * The wheel faces' reader, as the container builds it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Adapter;

use CreativeBranding\SkateboardBuilder\Adapter\WpWheelFaces;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

/**
 * Built with nothing given, it reads with GD first, then Imagick, and caps a file at 4,096 by 4,096 pixels (D-807);
 * the reading itself is WheelFacesTest's, in wp-env.
 */
final class WpWheelFacesTest extends TestCase {

	public function test_it_reads_with_gd_then_imagick_and_caps_a_file_at_the_most_pixels(): void {
		$faces = new WpWheelFaces();
		self::assertSame( array( 'gd', 'imagick' ), ( new ReflectionProperty( WpWheelFaces::class, 'libraries' ) )->getValue( $faces ) );
		self::assertSame( WpWheelFaces::MOST_PIXELS, ( new ReflectionProperty( WpWheelFaces::class, 'most' ) )->getValue( $faces ) );
		self::assertNull( ( new ReflectionProperty( WpWheelFaces::class, 'logger' ) )->getValue( $faces ), 'no logger, none written to' );
	}
}
