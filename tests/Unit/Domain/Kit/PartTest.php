<?php
/**
 * A part of the shop's.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Kit;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Specs;
use PHPUnit\Framework\TestCase;

/**
 * A part carries how many the shop holds where it counts them, and none where it doesn't (moved from
 * CatalogueCheckTest, which tested the domain's constructor beside the check: the 1.14.0 audit's TUNIT-22).
 */
final class PartTest extends TestCase {

	public function test_a_part_carries_how_many_the_shop_holds_when_it_counts_them(): void {
		self::assertNull( ( new Part( 1, '', Specs::none(), 100, true ) )->stock );
		self::assertSame( 3, ( new Part( 1, '', Specs::none(), 100, true, 3 ) )->stock );
		self::assertSame( 0, ( new Part( 1, '', Specs::none(), 100, false, 0 ) )->stock );
	}
}
