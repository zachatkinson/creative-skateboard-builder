<?php
/**
 * A kit line's place among its kit's builds in the cart.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Cart;

use CreativeBranding\SkateboardBuilder\Cart\BuildLine;
use CreativeBranding\SkateboardBuilder\Cart\KitPlace;
use CreativeBranding\SkateboardBuilder\Cart\LineShown;
use CreativeBranding\SkateboardBuilder\Service\Build;
use CreativeBranding\SkateboardBuilder\Support\Options;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass( KitPlace::class )]
final class KitPlaceTest extends TestCase {

	/**
	 * Two builds of kit 900 around a part's line, and one of kit 901.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private static function items(): array {
		$build = static fn( string $id, int $kit ): array => array( Options::CART_BUILD => ( new Build( $id, $kit, array( 'deck' => 103 ), array( 'deck' => 1 ), false ) )->toArray() );
		return array(
			'k1' => $build( 'b-1', 900 ),
			'p1' => array( 'quantity' => 1 ),
			'k2' => $build( 'b-2', 901 ),
			'k3' => $build( 'b-3', 900 ),
		);
	}

	// #412 (D-4083): each of a kit's builds by its place among them, its name with it; one build of a kit, or a line not
	// in the cart, is one of one and named alone.
	// The 1.14.0 whole read's SRV-64: both carts' LineShown is made here, so it is the carts' to ask.
	public function test_what_the_carts_show_of_a_line_is_made_for_them(): void {
		self::assertInstanceOf( LineShown::class, KitPlace::shown( new BuildLine( static fn(): array => array() ) ) );
	}

	public function test_a_kit_lines_place_and_name_are_counted_among_its_kits_builds(): void {
		$items = self::items();
		self::assertSame( array( 2, 2 ), KitPlace::of( array( 'key' => 'k3' ), $items ) );
		self::assertSame( array( 1, 1 ), KitPlace::of( array( 'key' => 'k2' ), $items ) );
		self::assertSame( array( 1, 1 ), KitPlace::of( array( 'key' => 7 ), $items ), 'a key that is no cart key' );
		self::assertSame( array( 1, 1 ), KitPlace::of( array(), $items ) );
		self::assertSame( 'Complete (1 of 2)', KitPlace::named( 'Complete', array( 'key' => 'k1' ), $items ) );
		self::assertSame( 'Street', KitPlace::named( 'Street', array( 'key' => 'k2' ), $items ) );
	}
}
