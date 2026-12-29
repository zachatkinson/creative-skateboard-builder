<?php
/**
 * The currency's decimals are applied in MinorUnits alone.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Privacy;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 audit's ADM-504 (D-4151): D-1211 makes `MinorUnits` the one place the currency's decimals are applied;
 * the saved build's export divided by them itself.
 */
final class MinorUnitsOnlyTest extends TestCase {

	public function test_no_file_but_minor_units_raises_ten_to_the_decimals(): void {
		self::assertSame( array( 'Domain/Pricing/MinorUnits.php' ), SourceCode::holding( '10 **' ) );
	}
}
