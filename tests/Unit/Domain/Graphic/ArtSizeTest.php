<?php
/**
 * ArtSize's lengths in inches.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\ArtSize;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\DeckSize;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Unit;
use PHPUnit\Framework\TestCase;

/**
 * COH-B4-14 of the 1.9.0 release audit (D-2300): a deck's length in micrometres is said in inches through the domain's
 * one inch, rounded to the nearest ten-thousandth, not cut down by a second copy of the inch.
 */
final class ArtSizeTest extends TestCase {

	public function test_micrometres_are_inches_to_the_nearest_ten_thousandth(): void {
		self::assertSame( array( 1250, Unit::Inch ), self::read( DeckSize::BLEED ), 'the bleed, 1/8 in' );
		self::assertSame( array( 2500, Unit::Inch ), self::read( DeckSize::SAFE ), 'the safe area, 1/4 in' );
		self::assertSame( array( 10000, Unit::Inch ), self::read( ArtSize::INCH ) );
		self::assertSame( array( 1, Unit::Inch ), self::read( 2 ), '2 µm is 0.79 of a ten-thousandth: one, not none' );
		self::assertSame( array( 0, Unit::Inch ), self::read( 1 ) );
	}

	/**
	 * @return array{int, Unit}
	 */
	private static function read( int $micrometres ): array {
		$measure = ArtSize::inches( $micrometres );
		return array( $measure->tenThousandths, $measure->unit );
	}
}
