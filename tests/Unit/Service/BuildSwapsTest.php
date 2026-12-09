<?php
/**
 * The swaps a build is offered.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Port\PartRanks;
use CreativeBranding\SkateboardBuilder\Service\BuildState;
use CreativeBranding\SkateboardBuilder\Service\BuildSwaps;
use CreativeBranding\SkateboardBuilder\Service\ShopFit;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeMoney;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryShopSettings;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2018): StateAnswerTest asks for swaps only where a slot is asked about; asked of a step with none, the
 * swaps look nothing up.
 */
final class BuildSwapsTest extends TestCase {

	public function test_a_step_with_no_pick_is_offered_nothing_and_looks_no_rank_up(): void {
		$kits = new InMemoryKits();
		$kits->add( 900, Shop::kit(), Shop::parts() );
		$state = ( new BuildState( $kits, new InMemoryShopSettings(), new FakeLogger(), new FakeMoney(), new ShopFit() ) )->of( 900, array(), null, SlotKey::DECK, null );
		self::assertNotNull( $state );
		$ranks = new class() implements PartRanks {
			public int $asked = 0;

			public function of( Part ...$parts ): array {
				++$this->asked;
				return array();
			}
		};
		self::assertSame( array(), ( new BuildSwaps( $ranks, new ShopFit() ) )->of( $state, 2 ) );
		self::assertSame( 0, $ranks->asked );
	}
}
