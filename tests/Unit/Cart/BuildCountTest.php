<?php
/**
 * A build's place among its kit's builds in the cart.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Cart;

use CreativeBranding\SkateboardBuilder\Cart\BuildCount;
use CreativeBranding\SkateboardBuilder\Port\CartLine;
use CreativeBranding\SkateboardBuilder\Service\Build;
use CreativeBranding\SkateboardBuilder\Service\CartRefusal;
use CreativeBranding\SkateboardBuilder\Service\Verdict;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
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

	// The 1.13.0 release audit's SRV-9: LineHooks, KitLineData and HeldSentences each worked the cart's lines' kits out,
	// and LineHooks and HeldSentences each wrote the refused build's row. One reader of each kind, one row.
	public function test_each_lines_kit_is_read_from_the_cart_items_or_the_cart_lines_alike(): void {
		$build = ( new Build( 'b-1', 900, array( 'deck' => 103 ), array( 'deck' => 1 ), false ) )->toArray();
		$items = array(
			'k1' => array( Options::CART_BUILD => $build ),
			'p1' => array( 'quantity' => 1 ),
			'k2' => array( Options::CART_BUILD => array( 'schema_version' => 99 ) ),
		);
		self::assertSame( array( 'k1' => 900, 'p1' => 0, 'k2' => 0 ), BuildCount::items( $items ) );
		$lines = array(
			'k1' => new CartLine( 'k1', 900, 1, $build, array(), '', '' ),
			'p1' => new CartLine( 'p1', 103, 1, null, array(), 'k1', 'deck' ),
		);
		self::assertSame( array( 'k1' => 900, 'p1' => 0 ), BuildCount::lines( $lines ) );
	}

	public function test_a_refused_builds_row_is_its_verdict_its_kit_and_its_name_with_its_place(): void {
		$verdict = Verdict::refused( CartRefusal::BuildRefused, array() );
		self::assertSame( array( $verdict, 7, 'Complete (2 of 3)' ), BuildCount::refused( $verdict, self::KITS, 'c', 'Complete' ) );
		self::assertSame( array( $verdict, 9, 'Other' ), BuildCount::refused( $verdict, self::KITS, 'b', 'Other' ), 'the only build of its kit' );
		self::assertSame( array( $verdict, 0, 'Gone' ), BuildCount::refused( $verdict, self::KITS, 'gone', 'Gone' ), 'a line not in the cart' );
	}

	public function test_the_cart_reads_the_kits_and_the_row_here_and_nowhere_else(): void {
		foreach ( array( 'LineHooks', 'KitLineData', 'HeldSentences' ) as $class ) {
			$code = SourceCode::code( 'src/Cart/' . $class . '.php' );
			self::assertSame( 0, preg_match( '/array_map\([^;]*->kit \?\? 0/', $code ), $class . ' reads the lines\' kits itself' );
			self::assertStringNotContainsString( 'BuildCountWords::named(', $code, $class . ' writes the row itself' );
		}
	}
}
