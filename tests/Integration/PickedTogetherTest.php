<?php
/**
 * A page that reads many builds reads each part once.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotPicks;
use CreativeBranding\SkateboardBuilder\Tests\Support\CartTestCase;

/**
 * My builds' view checks every build as the builder would (D-3745): a build's parts are read from the shop as they are
 * now (issue #26), and a page of a hundred builds that share their parts read each of them a hundred times, 1.5 ms a
 * build. Inside work done together a part is read once; outside it each call reads the shop again.
 */
final class PickedTogetherTest extends CartTestCase {

	/**
	 * How many times the shop is asked whether a part can be bought, one a part read, while the work runs.
	 *
	 * @param callable(): void $work The work.
	 */
	private static function reads( callable $work ): int {
		$reads  = 0;
		$count  = static function ( mixed $purchasable ) use ( &$reads ): mixed {
			++$reads;
			return $purchasable;
		};
		add_filter( 'woocommerce_is_purchasable', $count );
		$work();
		remove_filter( 'woocommerce_is_purchasable', $count );
		return $reads;
	}

	/**
	 * What a build asks of the shop: its seven parts, each with its slot.
	 *
	 * @return array<int|string, array{\CreativeBranding\SkateboardBuilder\Domain\Kit\Slot, int}>
	 */
	private function asked(): array {
		$kit = $this->service( Kits::class )->kit( $this->kit );
		self::assertNotNull( $kit );
		return SlotPicks::asked( $kit->slots, $this->parts );
	}

	public function test_a_part_is_read_once_inside_work_done_together(): void {
		$kits  = $this->service( Kits::class );
		$asked = $this->asked();
		self::assertCount( 7, $asked );
		$once = self::reads( static fn() => $kits->picked( $asked ) );
		self::assertGreaterThanOrEqual( 7, $once, 'a build\'s seven parts are each read' );

		$together = self::reads(
			static function () use ( $kits, $asked ): void {
				$kits->together(
					static function () use ( $kits, $asked ): void {
						for ( $n = 0; $n < 5; $n++ ) {
							self::assertCount( 7, $kits->picked( $asked ) );
						}
					}
				);
			}
		);
		self::assertSame( $once, $together, 'five builds with the same parts read them once' );
	}

	public function test_outside_work_done_together_each_call_reads_the_shop_again(): void {
		$kits  = $this->service( Kits::class );
		$asked = $this->asked();
		$once  = self::reads( static fn() => $kits->picked( $asked ) );
		$twice = self::reads(
			static function () use ( $kits, $asked ): void {
				$kits->picked( $asked );
				$kits->picked( $asked );
			}
		);
		self::assertSame( 2 * $once, $twice, 'a part changed between two calls is read as it is (issue #26)' );
	}

	public function test_a_kit_is_read_once_inside_work_done_together_and_each_time_outside_it(): void {
		$kits = $this->service( Kits::class );
		self::assertNotSame( $kits->kit( $this->kit ), $kits->kit( $this->kit ), 'outside the work, each call reads the kit' );
		$kits->together(
			function () use ( $kits ): void {
				$first = $kits->kit( $this->kit );
				self::assertNotNull( $first );
				self::assertSame( $first, $kits->kit( $this->kit ), 'a hundred builds of one kit read its documents once' );
				self::assertTrue( $kits->isPublic( $this->kit ) );
				self::assertNull( $kits->kit( $this->parts['deck'] ), 'a product that is no kit is none, held as none' );
				self::assertFalse( $kits->isPublic( $this->parts['deck'] ) );
			}
		);
		self::assertNotSame( $kits->kit( $this->kit ), $kits->kit( $this->kit ), 'what was held is let go with the work' );
	}
}
