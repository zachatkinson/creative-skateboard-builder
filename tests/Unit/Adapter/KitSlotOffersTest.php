<?php
/**
 * A kit's slots' offered parts, read together.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Adapter;

use CreativeBranding\SkateboardBuilder\Adapter\KeptPartFacts;
use CreativeBranding\SkateboardBuilder\Adapter\KitSlotOffers;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Specs;
use CreativeBranding\SkateboardBuilder\Port\PriceContext;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\SlotSources;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\AskedPartFacts;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The 1.10.0 audit's PERF-6 (D-3228): a kit's slots' kept parts are read in one query, each slot offers its own, and a
 * slot is taken from what was read only where its sources are the ones read.
 */
#[CoversClass( KitSlotOffers::class )]
final class KitSlotOffersTest extends TestCase {

	/**
	 * The kept rows: every part asked for, fresh; each question asked.
	 *
	 * @var AskedPartFacts
	 */
	private AskedPartFacts $facts;

	private KitSlotOffers $offers;

	protected function setUp(): void {
		$this->facts  = new AskedPartFacts();
		$prices       = new class() implements PriceContext {
			public function key(): string {
				return 'retail';
			}
		};
		$this->offers = new KitSlotOffers( new KeptPartFacts( $this->facts ), new FakeClock(), $prices, static fn( array $ids ): array => array() );
	}


	public function test_the_slots_kept_parts_are_read_once_and_each_slot_offers_its_own(): void {
		$deck   = SlotSources::slot( 'deck', array( 'products' => array( 20, 10 ) ) );
		$trucks = SlotSources::slot( 'trucks', array( 'products' => array( 30, 20 ) ) );
		$wheels = SlotSources::slot( 'wheels', array() );
		$read   = $this->offers->of( array( $deck, $trucks, $wheels ) );
		self::assertSame( array( 'retail 20,10,30' ), $this->facts->asked, 'one read, each part once' );
		self::assertSame( array( 'deck', 'trucks', 'wheels' ), array_keys( $read ) );
		self::assertSame( array( 10, 20 ), SlotSources::ids( $read['deck'][1] ) );
		self::assertSame( array( 20, 30 ), SlotSources::ids( $read['trucks'][1] ) );
		self::assertSame( array(), $read['wheels'][1], 'a slot that finds nothing offers nothing' );
		self::assertSame( $deck->sources, $read['deck'][0], 'with the sources it was read for' );
		self::assertSame( array( 10, 20 ), SlotSources::ids( KitSlotOffers::taken( $read['deck'], $deck, static fn(): array => array() ) ) );
	}

	public function test_slots_that_find_nothing_read_nothing(): void {
		self::assertSame( array(), $this->offers->of( array( SlotSources::slot( 'deck', array() ) ) ) );
		self::assertSame( array(), $this->offers->of( array() ) );
		self::assertSame( array(), $this->facts->asked );
	}

	public function test_a_slot_nothing_was_read_for_is_read_alone(): void {
		self::assertSame( array( 'alone' ), KitSlotOffers::taken( null, SlotSources::slot( 'deck', array( 'products' => array( 20 ) ) ), static fn(): array => array( 'alone' ) ) );
	}

	/**
	 * @return array<string, array{array<string, mixed>}>
	 */
	public static function others(): array {
		return array(
			'another category'  => array( array( 'categories' => array( 4 ) ) ),
			'another brand'     => array( array( 'brands' => array( 5 ) ) ),
			'another product'   => array( array( 'products' => array( 21 ) ) ),
			'another attribute' => array(
				array(
					'attributes' => array(
						array(
							'taxonomy' => 'pa_size',
							'terms'    => array( 5 ),
						),
					),
				),
			),
		);
	}

	/**
	 * A slot whose sources differ from those read in any one field, as a draft's, is read alone.
	 *
	 * @param array<string, mixed> $sources The draft's sources.
	 */
	#[DataProvider( 'others' )]
	public function test_a_slot_with_other_sources_is_not_taken_from_what_was_read( array $sources ): void {
		$stored = SlotSources::slot( 'deck', array( 'products' => array( 20 ) ) );
		$read   = array( $stored->sources, array( new Part( 20, '', Specs::fromIndex( array() ), 100, true, null, null ) ) );
		$alone = static fn(): array => array( 'alone' );
		self::assertSame( array( 'alone' ), KitSlotOffers::taken( $read, SlotSources::slot( 'deck', $sources + array( 'products' => array( 20 ) ) ), $alone ) );
		self::assertSame( $read[1], KitSlotOffers::taken( $read, SlotSources::slot( 'deck', array( 'products' => array( 20 ) ) ), $alone ) );
	}
}
