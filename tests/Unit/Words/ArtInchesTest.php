<?php
/**
 * A length on the deck's graphic, in inches.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Words;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\ArtSize;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use CreativeBranding\SkateboardBuilder\Words\ArtInches;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 whole read's SRV-77 and SRV-78: the graphic's words and the placement's each said a length in inches, and
 * the placement's eighth, the arrow keys' step, was the editor's `STEP` by nothing but its value.
 */
final class ArtInchesTest extends TestCase {

	public function test_a_length_is_said_in_inches_with_fractions(): void {
		self::assertSame( '⅛″', ArtInches::of( 3175 ) );
		self::assertSame( '1¼″', ArtInches::of( 31750 ) );
	}

	public function test_the_placements_eighth_is_the_editors_arrow_step(): void {
		self::assertStringContainsString( 'EIGHTH = ArtSize::INCH / 8;', SourceCode::code( 'src/Words/PlaceWords.php' ) );
		self::assertSame( 1, preg_match( '/^export const STEP = (\d+);$/m', SourceCode::code( 'assets/src/builder/graphic/place.ts' ), $step ) );
		self::assertSame( ArtSize::INCH / 8, (int) $step[1] );
	}
}
