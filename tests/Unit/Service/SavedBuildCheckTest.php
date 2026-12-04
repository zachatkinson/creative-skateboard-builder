<?php
/**
 * A saved build against the shop as it is now.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedBuild;
use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedPrices;
use CreativeBranding\SkateboardBuilder\Service\BuildState;
use CreativeBranding\SkateboardBuilder\Service\SavedBuildCheck;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeMoney;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryShopSettings;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;

/**
 * The cohesion review's C-109 (D-1133): what changed in a saved build, and the build priced today, have one home.
 */
final class SavedBuildCheckTest extends TestCase {

	private const int KIT = 900;

	private const array COMPLETE = array(
		SlotKey::DECK     => 103,
		SlotKey::TRUCKS   => 149,
		SlotKey::WHEELS   => 302,
		SlotKey::BEARINGS => 501,
		SlotKey::HARDWARE => 601,
		SlotKey::GRIP     => 701,
	);

	private InMemoryKits $kits;

	private FakeMoney $money;

	private SavedBuildCheck $check;

	protected function setUp(): void {
		$this->kits  = new InMemoryKits();
		$this->money = new FakeMoney();
		$this->kits->add( self::KIT, Shop::kit(), Shop::parts() );
		$this->check = new SavedBuildCheck( new BuildState( $this->kits, new InMemoryShopSettings(), new FakeLogger(), $this->money, new \CreativeBranding\SkateboardBuilder\Service\ShopFit() ), $this->money );
	}

	public function test_the_build_is_priced_today_at_its_review_and_none_where_the_currency_cannot_price_it(): void {
		$state = $this->check->priced( self::KIT, self::COMPLETE, false );
		self::assertNotNull( $state );
		self::assertSame( State::REVIEW, $state->step );
		self::assertTrue( $state->ready() );
		self::assertNull( $this->check->priced( 404, self::COMPLETE, false ), 'no such kit' );
		$this->money->decimals = 99;
		self::assertNull( $this->check->priced( self::KIT, self::COMPLETE, true ), 'more decimals than money is counted in, with the fee' );
	}

	public function test_a_new_price_is_named_then_and_now_and_an_unchanged_build_is_none(): void {
		$state = $this->check->priced( self::KIT, self::COMPLETE, true );
		self::assertNotNull( $state );
		$lines = array();
		foreach ( $state->quote->lines as $line ) {
			$lines[ $line->slot ] = $line->total;
		}
		$at    = new DateTimeImmutable( '2026-11-01', new DateTimeZone( 'UTC' ) );
		$build = new SavedBuild( 'a0000000-0000-4000-8000-000000000001', 7, self::KIT, self::COMPLETE, true, '', $at, $at, new SavedPrices( 'CAD', $lines, $state->quote->total ) );
		self::assertNull( $this->check->changed( $build ), 'nothing changed' );

		$parts                    = Shop::parts();
		$parts[ SlotKey::TRUCKS ] = array_map( static fn( Part $part ): Part => 149 === $part->id ? Shop::priced( $part, 5900 ) : $part, $parts[ SlotKey::TRUCKS ] );
		$this->kits->add( self::KIT, Shop::kit(), $parts );
		$reopened = $this->check->changed( $build );
		self::assertNotNull( $reopened );
		self::assertSame( array( array( SlotKey::TRUCKS, $lines[ SlotKey::TRUCKS ], 5900 ) ), array_map( static fn( array $price ): array => array( $price['slot'], $price['then'], $price['now'] ), $reopened->prices ) );
		self::assertSame( $state->quote->total, $reopened->then );

		$this->money->decimals = 99;
		self::assertNull( $this->check->changed( $build ), 'a build the currency cannot price reopens into nothing' );
	}
}
