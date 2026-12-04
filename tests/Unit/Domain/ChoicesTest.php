<?php
/**
 * The domain's enums of choices, and the constants 1.6.0 reads beside them.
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
 * S1-12, D-1632: each set of choices is a backed enum, its values in order and the default first, and the constant
 * 1.6.0's code reads keeps the same values.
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
