<?php
/**
 * Items sorted by a rank worked out once each.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Look;

use CreativeBranding\SkateboardBuilder\Domain\Look\RankedOnce;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 rotation's ROT-D-3: the shelf's sort worked out both cards' ranks on every comparison.
 */
final class RankedOnceTest extends TestCase {

	public function test_each_rank_is_worked_out_once_and_ties_keep_their_order(): void {
		$items  = array( 'b1', 'a1', 'c1', 'a2', 'b2', 'a3' );
		$worked = 0;
		$rank   = static function ( string $item ) use ( &$worked ): array {
			++$worked;
			return array( $item[0] );
		};
		self::assertSame( array( 'a1', 'a2', 'a3', 'b1', 'b2', 'c1' ), RankedOnce::sorted( $items, $rank ) );
		self::assertSame( count( $items ), $worked );
		self::assertSame( array(), RankedOnce::sorted( array(), $rank ) );
	}

	public function test_a_rank_compares_as_php_compares_two_arrays(): void {
		$rank = static fn( array $item ): array => $item;
		self::assertSame( array( array( false, 9 ), array( true, 1 ), array( true, 2 ) ), RankedOnce::sorted( array( array( true, 2 ), array( false, 9 ), array( true, 1 ) ), $rank ) );
	}

	public function test_the_shelf_sorts_its_cards_by_ranks_worked_out_once(): void {
		self::assertSame( array(), SourceCode::matching( '/\$rank\(\s*\$\w+\s*\)\s*<=>\s*\$rank\(/' ) );
		self::assertContains( 'Domain/Look/Shelf.php', SourceCode::holding( 'RankedOnce::sorted(' ) );
	}
}
