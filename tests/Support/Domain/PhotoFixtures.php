<?php
/**
 * A part photo's fixture as the domain reads it: its samples, row by row.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support\Domain;

use PHPUnit\Framework\Assert;

/**
 * The photos under tests/Fixtures/photos, each 64 by 64 samples of red, green, blue and alpha, base64-encoded: the
 * grid PartColour and WheelFace read, as the plugin's `Adapter\PhotoGrid` samples a photo.
 */
final class PhotoFixtures {

	/**
	 * Samples on each side of a fixture.
	 */
	public const int SIDE = 64;

	/**
	 * A fixture's samples.
	 *
	 * @param string $name The fixture's name.
	 * @return list<list<array{int, int, int, int}>>
	 */
	public static function fixture( string $name ): array {
		$bytes = base64_decode( (string) file_get_contents( dirname( __DIR__, 2 ) . '/Fixtures/photos/' . $name . '.rgba.b64' ), true );
		Assert::assertIsString( $bytes );
		Assert::assertSame( self::SIDE * self::SIDE * 4, strlen( $bytes ) );
		$grid = array();
		foreach ( str_split( $bytes, self::SIDE * 4 ) as $row ) {
			$grid[] = array_map( static fn( string $pixel ): array => array( ord( $pixel[0] ), ord( $pixel[1] ), ord( $pixel[2] ), ord( $pixel[3] ) ), str_split( $row, 4 ) );
		}
		return $grid;
	}
}
