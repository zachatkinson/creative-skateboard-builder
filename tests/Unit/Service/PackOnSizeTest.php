<?php
/**
 * A specs sheet's pack on a size's row.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Service\PackOnSize;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryWheelPacks;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\PackHoldersless;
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

	/**
	 * The 1.9.0 release audit's COH-A9 (D-2336): the 3D view's faces and the Catalogue check ask one rule which pack a
	 * part is drawn from: its product's for a size, its own otherwise, and only a pack the shop holds.
	 */
	public function test_a_part_is_drawn_from_its_products_pack_or_its_own_and_only_one_the_shop_holds(): void {
		$packs          = new InMemoryWheelPacks();
		$packs->packs   = array(
			4 => array(
				'wheels' => array( 31 ),
				'mixed'  => false,
			),
			7 => array(
				'wheels' => array( 32 ),
				'mixed'  => false,
			),
		);
		$packs->parents = array( 5 => 4 );
		self::assertSame(
			array(
				5 => 4,
				4 => 4,
				7 => 7,
			),
			PackOnSize::packed( $packs, array( 5, 4, 9, 7 ) )
		);
		self::assertSame(
			array(
				4 => 4,
				7 => 7,
			),
			PackOnSize::packed( new PackHoldersless( $packs ), array( 5, 4, 9, 7 ) ),
			'packs that tell no size\'s product take each part as its own'
		);
		$packs->calls = array();
		self::assertSame( array(), PackOnSize::packed( $packs, array() ) );
		self::assertSame( array(), $packs->calls, 'nothing asked for no parts' );
		self::assertSame( array(), PackOnSize::packed( new InMemoryWheelPacks(), array( 5 ) ), 'nor of a shop with no packs' );
	}
}
