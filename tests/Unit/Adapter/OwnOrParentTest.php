<?php
/**
 * A part's own value, or its product's.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Adapter;

use CreativeBranding\SkateboardBuilder\Adapter\OwnOrParent;
use CreativeBranding\SkateboardBuilder\Domain\Kit\KeptOut;
use CreativeBranding\SkateboardBuilder\Domain\Picture\DrawnLayer;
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

	// The 1.14.0 whole read's SRV-40: the batch read restates the domain's "own, else its product's; below 1 is none"
	// on purpose (D-3907), so it is held equal to `DrawnLayer::inUse()` and `KeptOut::of()` for every case.
	public function test_the_batch_read_chooses_as_the_domain_does(): void {
		foreach ( array( -1, 0, 5 ) as $own ) {
			foreach ( array( null, -2, 0, 7 ) as $parent ) {
				$read = OwnOrParent::of(
					array( 1 ),
					static fn( int $part ): array => array( $own, null === $parent ? 0 : 9 ),
					static function ( array $products ): void {},
					static fn( int $product ): int => (int) $parent
				);
				self::assertSame( DrawnLayer::inUse( $own, $parent ), $read[1][0] ?? 0, "own {$own}, parent " . var_export( $parent, true ) );
			}
		}
		foreach ( array( true, false ) as $own ) {
			foreach ( array( true, false ) as $product ) {
				$read = OwnOrParent::of(
					array( 1 ),
					static fn( int $part ): array => array( (int) $own, 9 ),
					static function ( array $products ): void {},
					static fn( int $id ): int => (int) $product
				);
				self::assertSame( KeptOut::of( $own, $product ), isset( $read[1] ) );
			}
		}
	}
}
