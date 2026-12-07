<?php
/**
 * A specs sheet's pack on a size's row.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Service\PackOnSize;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * #256 (D-2171): a size's pack goes on its product's row.
 */
#[CoversClass( PackOnSize::class )]
final class PackOnSizeTest extends TestCase {

	public function test_a_size_names_its_product_and_a_product_or_a_part_not_known_names_none(): void {
		$holders = array(
			5 => 4,
			4 => 4,
		);
		self::assertSame( 4, PackOnSize::product( $holders, 5 ) );
		self::assertNull( PackOnSize::product( $holders, 4 ) );
		self::assertNull( PackOnSize::product( $holders, 9 ) );
	}

	public function test_the_sizes_products_are_those_that_are_not_their_own(): void {
		self::assertSame(
			array( 4, 8 ),
			PackOnSize::products(
				array(
					5 => 4,
					4 => 4,
					9 => 8,
				)
			)
		);
		self::assertSame( 'pack_on_size', PackOnSize::CODE );
	}
}
