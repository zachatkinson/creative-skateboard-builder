<?php
/**
 * How many of a part a line of builds holds.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Service\PartUnits;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 whole read's SRV-26: `OrderReading` wrote the units times the builds itself, beside
 * `PartLineQuantity`.
 */
final class PartUnitsTest extends TestCase {

	public function test_a_lines_units_are_one_builds_times_the_builds(): void {
		self::assertSame( 8, PartUnits::of( 4, 2 ) );
		self::assertSame( 3, PartUnits::of( 1, 3 ) );
	}

	public function test_the_order_reads_them_so(): void {
		self::assertStringNotContainsString( "\$sold['quantity'] *", SourceCode::code( 'src/Service/OrderReading.php' ) );
	}
}
