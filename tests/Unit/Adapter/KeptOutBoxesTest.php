<?php
/**
 * The boxes to untick to offer parts again.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Adapter;

use CreativeBranding\SkateboardBuilder\Adapter\KeptOutBoxes;
use CreativeBranding\SkateboardBuilder\Port\PartsKeptOut;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2141): a part's own box, or its product's, each once.
 */
#[CoversClass( KeptOutBoxes::class )]
final class KeptOutBoxesTest extends TestCase {

	public function test_a_parts_own_box_or_its_products_each_once_in_order(): void {
		$parents = array(
			11 => 10,
			12 => 10,
			21 => 20,
		);

		self::assertSame(
			array( 5, 10, 21, 0 ),
			KeptOutBoxes::of(
				array(
					5  => PartsKeptOut::OWN,
					11 => PartsKeptOut::PRODUCT,
					12 => PartsKeptOut::PRODUCT,
					21 => PartsKeptOut::OWN,
					31 => PartsKeptOut::PRODUCT,
				),
				static fn( int $part ): int => $parents[ $part ] ?? 0
			)
		);
		self::assertSame( array(), KeptOutBoxes::of( array(), static fn(): int => self::fail( 'asked' ) ) );
	}
}
