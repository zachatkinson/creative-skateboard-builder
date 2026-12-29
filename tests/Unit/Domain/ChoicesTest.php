<?php
/**
 * The domain's enums of choices.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain;

use CreativeBranding\SkateboardBuilder\Domain\Kit\BoardSize;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Motion;
use CreativeBranding\SkateboardBuilder\Domain\Kit\RecommendedOrder;
use CreativeBranding\SkateboardBuilder\Domain\Kit\ShelfSearch;
use CreativeBranding\SkateboardBuilder\Domain\Kit\StageSide;
use CreativeBranding\SkateboardBuilder\Domain\Kit\ViewOpens;
use CreativeBranding\SkateboardBuilder\Domain\Look\ShelfSort;
use PHPUnit\Framework\TestCase;

/**
 * S1-12, D-1632: each set of choices is a backed enum, its values in order, the default first. The constants 1.6.0
 * read beside them are gone (D-1956), and with them this test's check of them (the 1.14.0 audit's TDOM-A3).
 */
final class ChoicesTest extends TestCase {

	public function test_each_enum_lists_its_values_in_order_the_default_first(): void {
		self::assertSame( array( 'recommended', 'price-asc', 'price-desc', 'newest' ), ShelfSort::values() );
		self::assertSame( array( 'build', 'graphic', 'top' ), ViewOpens::values() );
		self::assertSame( array( 'left', 'right' ), StageSide::values() );
		self::assertSame( array( 'large', 'balanced' ), BoardSize::values() );
		self::assertSame( array( 'creative_search', 'own' ), ShelfSearch::values() );
		self::assertSame( array( 'playful', 'subtle' ), Motion::values() );
		self::assertSame( array( 'best_selling', 'menu_order' ), array_column( RecommendedOrder::cases(), 'value' ) );
	}
}
