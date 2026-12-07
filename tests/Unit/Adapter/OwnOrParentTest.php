<?php
/**
 * A part's own value, or its product's.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Adapter;

use CreativeBranding\SkateboardBuilder\Adapter\OwnOrParent;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2141): a variation with no value of its own takes its product's, the products read together after the
 * parts, and a part WooCommerce does not have is left out.
 */
#[CoversClass( OwnOrParent::class )]
final class OwnOrParentTest extends TestCase {

	public function test_own_values_come_first_then_the_products_and_parts_with_none_are_left_out(): void {
		$own     = array(
			1 => array( 0, 10 ),
			2 => array( 7, 20 ),
			3 => array( 0, 0 ),
			4 => array( 0, 40 ),
			5 => array( 0, 50 ),
			6 => array( 1, 0 ),
		);
		$parents = array(
			10 => 3,
			40 => 0,
			50 => 1,
		);
		$primed  = array();

		$found = OwnOrParent::of(
			array( 1, 2, 3, 4, 9, 5, 6 ),
			static fn( int $part ): ?array => $own[ $part ] ?? null,
			static function ( array $products ) use ( &$primed ): void {
				$primed[] = $products;
			},
			static fn( int $product ): int => $parents[ $product ] ?? self::fail( 'asked ' . $product )
		);

		self::assertSame(
			array(
				2 => array( 7, false ),
				6 => array( 1, false ),
				1 => array( 3, true ),
				5 => array( 1, true ),
			),
			$found
		);
		self::assertSame( array( array( 10, 40, 50 ) ), $primed, 'once, as a list' );
	}

	public function test_no_part_primes_an_empty_list(): void {
		$primed = array();

		self::assertSame(
			array(),
			OwnOrParent::of(
				array(),
				static fn(): ?array => null,
				static function ( array $products ) use ( &$primed ): void {
					$primed[] = $products;
				},
				static fn(): int => 1
			)
		);
		self::assertSame( array( array() ), $primed );
	}
}
