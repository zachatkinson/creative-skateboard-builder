<?php
/**
 * A graphic's print band is decided by `PrintBand::of()` alone.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 release audit's A-1 (D-3540): the order's review box decided "soft" with `$dpi < PrintBand::SHARP`, the
 * band's rule written again beside `PrintBand::of()`. A comparison with either line outside the enum that holds them is
 * refused; a line read as a value, such as the settings' range, is not a comparison and passes.
 */
final class PrintBandCalledTest extends TestCase {

	public function test_no_file_compares_a_resolution_with_the_bands_lines_itself(): void {
		$compared = '/[<>]=?\s*(?:\\\\?[\w\\\\]*\\\\)?PrintBand::(?:SHARP|SOFT)\b|PrintBand::(?:SHARP|SOFT)\s*[<>]/';
		self::assertSame( array(), array_values( array_diff( SourceCode::matching( $compared ), array( 'Domain/Graphic/PrintBand.php' ) ) ) );
	}
}
