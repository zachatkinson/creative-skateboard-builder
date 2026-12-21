<?php
/**
 * A build's place among its kit's builds in the cart.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Cart;

use CreativeBranding\SkateboardBuilder\Cart\BuildCount;
use CreativeBranding\SkateboardBuilder\Words\BuildCountWords;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Cowork's 1.12.0 review, #388 (D-3845).
 */
#[CoversClass( BuildCount::class )]
#[CoversClass( BuildCountWords::class )]
final class BuildCountTest extends TestCase {

	private const array KITS = array(
		'a'    => 7,
		'part' => 0,
		'b'    => 9,
		'c'    => 7,
		'd'    => 7,
	);

	public function test_each_build_is_placed_among_its_kits_in_the_carts_order(): void {
		self::assertSame( array( 1, 3 ), BuildCount::of( self::KITS, 'a' ) );
		self::assertSame( array( 2, 3 ), BuildCount::of( self::KITS, 'c' ) );
		self::assertSame( array( 3, 3 ), BuildCount::of( self::KITS, 'd' ) );
		self::assertSame( array( 1, 1 ), BuildCount::of( self::KITS, 'b' ), 'the only build of its kit' );
	}

	public function test_a_line_that_is_no_kits_or_not_in_the_cart_is_one_of_one(): void {
		self::assertSame( array( 1, 1 ), BuildCount::of( self::KITS, 'part' ) );
		self::assertSame( array( 1, 1 ), BuildCount::of( self::KITS, 'gone' ) );
		self::assertSame( array( 1, 1 ), BuildCount::of( array( 3 => 0, 4 => 0 ), 3 ), 'two lines of no kit are not counted together' );
	}

	public function test_the_words_name_the_place_only_where_there_are_two_or_more(): void {
		self::assertSame( 'Complete (2 of 3)', BuildCountWords::named( 'Complete', 2, 3 ) );
		self::assertSame( 'Complete (1 of 2)', BuildCountWords::named( 'Complete', 1, 2 ) );
		self::assertSame( 'Complete', BuildCountWords::named( 'Complete', 1, 1 ) );
		self::assertSame( '2 of 3', BuildCountWords::place( 2, 3 ) );
	}
}
