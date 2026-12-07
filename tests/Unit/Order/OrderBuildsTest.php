<?php
/**
 * An order's builds, read plainly.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Order;

use CreativeBranding\SkateboardBuilder\Order\OrderBuilds;
use CreativeBranding\SkateboardBuilder\Service\OrderedBuild;
use CreativeBranding\SkateboardBuilder\Service\OrderedPick;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2141): the build a kit's item holds, where it reads, and the parts its picture is drawn from.
 */
#[CoversClass( OrderBuilds::class )]
final class OrderBuildsTest extends TestCase {

	private static function build( int $item, int $kit = 900, bool $read = true ): OrderedBuild {
		return new OrderedBuild(
			'b-' . $item,
			$item,
			$kit,
			1,
			true,
			array(
				'deck'   => new OrderedPick( 'deck', 'Deck', 'Deck 8.0', 'D8', 101, 1, array(), 0 ),
				'trucks' => new OrderedPick( 'trucks', 'Trucks', 'Indy', 'T1', 149, 2, array(), 0 ),
			),
			$read
		);
	}

	public function test_a_kits_item_holds_the_build_named_for_it_where_its_snapshot_reads_and_names_its_kit(): void {
		$builds = array( self::build( 5 ), self::build( 6 ), self::build( 7, 1 ), self::build( 8, 0 ), self::build( 9, 900, false ) );
		self::assertSame( 'b-6', OrderBuilds::held( $builds, 6 )?->id );
		self::assertSame( 'b-7', OrderBuilds::held( $builds, 7 )?->id, 'kit 1' );
		self::assertNull( OrderBuilds::held( $builds, 8 ), 'no kit' );
		self::assertNull( OrderBuilds::held( $builds, 9 ), 'not read' );
		self::assertNull( OrderBuilds::held( $builds, 4 ), 'none' );
		self::assertNull( OrderBuilds::held( array( self::build( 8, 0 ), self::build( 8 ) ), 8 ), 'the first named for the item' );
	}

	public function test_a_builds_parts_are_its_picks_parts_by_slot(): void {
		self::assertSame(
			array(
				'deck'   => 101,
				'trucks' => 149,
			),
			OrderBuilds::parts( self::build( 5 ) )
		);
	}
}
