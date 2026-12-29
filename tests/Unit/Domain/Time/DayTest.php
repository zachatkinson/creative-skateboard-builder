<?php
/**
 * A day's seconds and an inch's micrometres, each with one home in the domain.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Time;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\ArtSize;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Inch;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Unit;
use CreativeBranding\SkateboardBuilder\Domain\Time\Day;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 audit's ALL-B-3 and ALL-B-4 (D-3323): `UnorderedDays` and `GraphicRetention` each wrote a day's seconds,
 * and `GraphicLine` an inch's micrometres beside `ArtSize::INCH`. Each is written once. The 1.14.0 audit's TDOM-A2:
 * `Unit` wrote the inch again at another scale, 254, where a guard reading 25400 alone missed it.
 */
final class DayTest extends TestCase {

	public function test_a_day_and_an_inch_are_each_written_once_in_the_domain(): void {
		self::assertSame( 24 * 60 * 60, Day::SECONDS );
		self::assertSame( 254, Inch::STEPS );
		self::assertSame( 100 * Inch::STEPS, ArtSize::INCH );
		self::assertSame( Inch::STEPS, Unit::Inch->base() );
		// Each number as the code writes it, a token, so a decision named in a comment, D-254, is not one. The inch is
		// written once, as its ten-thousandth in base steps; its micrometres are read from it (TDOM-A2).
		$homes  = array(
			'86400' => 'Time/Day.php',
			'254'   => 'Measure/Inch.php',
			'25400' => '',
		);
		$copies = array();
		foreach ( SourceCode::files( 'src/Domain' ) as $file ) {
			$name = substr( $file, strlen( 'src/Domain/' ) );
			foreach ( \PhpToken::tokenize( (string) file_get_contents( SourceCode::path( $file ) ) ) as $token ) {
				$number = str_replace( '_', '', $token->text );
				if ( $token->is( T_LNUMBER ) && isset( $homes[ $number ] ) && $name !== $homes[ $number ] ) {
					$copies[] = $name . ': ' . $number;
				}
			}
		}
		self::assertSame( array(), $copies );
	}
}
