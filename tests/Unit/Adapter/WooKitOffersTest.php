<?php
/**
 * A slot's offer, held for a piece of work.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Adapter;

use CreativeBranding\SkateboardBuilder\Adapter\KeptPartFacts;
use CreativeBranding\SkateboardBuilder\Adapter\Products;
use CreativeBranding\SkateboardBuilder\Adapter\WooKitOffers;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Slot;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Slots;
use CreativeBranding\SkateboardBuilder\Port\DocumentSchemas;
use CreativeBranding\SkateboardBuilder\Port\PartFact;
use CreativeBranding\SkateboardBuilder\Port\PartFacts;
use CreativeBranding\SkateboardBuilder\Port\PriceContext;
use CreativeBranding\SkateboardBuilder\Port\SpecIndex;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * TEST-1 (D-2140): a slot's parts are read from the kept rows, once for each kit, slot and price context while a piece
 * of work holds them, and every time otherwise. What the shop says of a part that is not kept is WooCommerce's
 * (WooShopFacts, the integration suite's WooKitsTest).
 */
#[CoversClass( WooKitOffers::class )]
final class WooKitOffersTest extends TestCase {

	/**
	 * The kept rows: every part asked for, fresh; each question asked.
	 *
	 * @var PartFacts&object{asked: list<string>}
	 */
	private PartFacts $facts;

	/**
	 * The price context, its key changed by a test.
	 *
	 * @var PriceContext&object{key: string}
	 */
	private PriceContext $prices;

	private WooKitOffers $offers;

	protected function setUp(): void {
		$this->facts  = new class() implements PartFacts {
			/** @var list<string> */
			public array $asked = array();

			public function of( string $context, int ...$ids ): array {
				$this->asked[] = $context . ' ' . implode( ',', $ids );
				$facts         = array();
				foreach ( $ids as $id ) {
					$facts[ $id ] = new PartFact( $id, 0, true, '', 100, true, null, array(), array(), 1_800_000_000 );
				}
				return $facts;
			}

			public function replace( string $context, array $ids, array $facts ): void {}

			public function forget( int ...$ids ): void {}

			public function forgetAll(): void {}

			public function kept( string $context, int ...$ids ): array {
				return array();
			}

			public function keep( string $context, string $column, array $values ): void {}

			public function clear( int ...$ids ): void {}
		};
		$this->prices = new class() implements PriceContext {
			public string $key = 'retail';

			public function key(): string {
				return $this->key;
			}
		};
		$this->offers = new WooKitOffers( new Products(), $this->createStub( DocumentSchemas::class ), $this->createStub( SpecIndex::class ), new KeptPartFacts( $this->facts ), new FakeClock(), $this->prices, null );
	}

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_taxonomies'], $GLOBALS['cbuild_test_term_objects'], $GLOBALS['cbuild_test_objects_asked'] );
	}

	/**
	 * A slot whose sources are these.
	 *
	 * @param string               $key     The slot.
	 * @param array<string, mixed> $sources Its `sources` object.
	 */
	private static function slot( string $key, array $sources ): Slot {
		$document = KitDocuments::slots();
		foreach ( $document['slots'] as $at => $slot ) {
			if ( $key === $slot['key'] ) {
				$document['slots'][ $at ]['sources'] = $sources;
			}
		}
		return Slots::fromDocument( $document )->get( $key ) ?? self::fail( 'no ' . $key );
	}

	/**
	 * Each part's id.
	 *
	 * @param list<Part> $parts The parts.
	 * @return list<int>
	 */
	private static function ids( array $parts ): array {
		return array_map( static fn( Part $part ): int => $part->id, $parts );
	}

	public function test_a_slot_offers_what_it_finds_and_what_it_lists_each_read_once(): void {
		$GLOBALS['cbuild_test_taxonomies']    = array( 'product_cat' => false );
		$GLOBALS['cbuild_test_term_objects'] = array( 'product_cat' => array( 3 => array( 10, 20 ) ) );
		$slot                                = self::slot(
			'deck',
			array(
				'categories' => array( 3 ),
				'products'   => array( 20, 30 ),
			)
		);

		self::assertSame( array( 10, 20, 30 ), self::ids( $this->offers->offered( 5, $slot ) ) );
		self::assertSame( array( 'retail 10,20,30' ), $this->facts->asked );
	}

	public function test_a_slot_that_finds_and_lists_nothing_offers_nothing_and_reads_nothing(): void {
		self::assertSame( array(), $this->offers->offered( 5, self::slot( 'deck', array() ) ) );
		self::assertSame( array(), $this->facts->asked );
	}

	public function test_outside_a_piece_of_work_each_offer_is_read_again_and_dropping_holds_nothing(): void {
		$slot = self::slot( 'deck', array( 'products' => array( 20 ) ) );
		$this->offers->drop();
		self::assertSame( array( 20 ), self::ids( $this->offers->offered( 5, $slot ) ) );
		self::assertSame( array( 20 ), self::ids( $this->offers->offered( 5, $slot ) ) );
		self::assertCount( 2, $this->facts->asked );
	}

	public function test_a_piece_of_work_holds_each_kits_slots_offer_in_its_price_context_until_it_ends(): void {
		$deck   = self::slot( 'deck', array( 'products' => array( 20 ) ) );
		$trucks = self::slot( 'trucks', array( 'products' => array( 30 ) ) );
		$said   = $this->offers->together(
			function () use ( $deck, $trucks ): string {
				$this->offers->offered( 5, $deck );
				$this->offers->offered( 5, $deck );
				self::assertCount( 1, $this->facts->asked, 'held' );
				self::assertSame( array( 20 ), self::ids( $this->offers->offered( 5, $deck ) ), 'the held offer is the one read' );
				$this->offers->offered( 6, $deck );
				$this->offers->offered( 5, $trucks );
				self::assertCount( 3, $this->facts->asked, 'another kit, another slot' );
				$this->prices->key = 'wholesale';
				$this->offers->offered( 5, $deck );
				self::assertSame( 'wholesale 20', $this->facts->asked[3], 'another price context' );
				$inner = $this->offers->together(
					function () use ( $deck ): int {
						$this->offers->offered( 5, $deck );
						return 7;
					}
				);
				self::assertSame( 7, $inner, 'work inside work is done, and its answer given' );
				$this->offers->offered( 5, $deck );
				self::assertCount( 4, $this->facts->asked, 'and what the outer work holds is held still' );
				$this->offers->drop();
				$this->offers->offered( 5, $deck );
				self::assertCount( 5, $this->facts->asked, 'dropped' );
				return 'done';
			}
		);
		self::assertSame( 'done', $said );
		$this->offers->offered( 5, $deck );
		self::assertCount( 6, $this->facts->asked, 'nothing held once the work ends' );
	}

	public function test_work_that_fails_holds_nothing_after(): void {
		$deck = self::slot( 'deck', array( 'products' => array( 20 ) ) );
		try {
			$this->offers->together(
				function () use ( $deck ): never {
					$this->offers->offered( 5, $deck );
					throw new RuntimeException( 'failed' );
				}
			);
		} catch ( RuntimeException ) {
			// The work failed.
		}
		$this->offers->offered( 5, $deck );
		$this->offers->offered( 5, $deck );
		self::assertCount( 3, $this->facts->asked );
	}

	/**
	 * PERF-6 (D-3228): inside work done together, the kit is read once for its slots read together, whatever slots of
	 * it are asked after; outside, it is not read for that at all.
	 */
	public function test_inside_work_a_kit_is_read_once_for_its_slots_together(): void {
		$GLOBALS['cbuild_test_product_queries'] = array();
		$deck                                   = self::slot( 'deck', array( 'products' => array( 20 ) ) );
		$trucks                                 = self::slot( 'trucks', array( 'products' => array( 30 ) ) );
		$this->offers->offered( 5, $deck );
		self::assertSame( array(), $GLOBALS['cbuild_test_product_queries'], 'outside, no kit is read' );
		$this->offers->together(
			function () use ( $deck, $trucks ): void {
				$this->offers->offered( 5, $deck );
				$this->offers->offered( 5, $trucks );
				self::assertCount( 1, $GLOBALS['cbuild_test_product_queries'], 'the kit once' );
				$this->offers->offered( 6, $deck );
				self::assertCount( 2, $GLOBALS['cbuild_test_product_queries'], 'and another kit once' );
			}
		);
		unset( $GLOBALS['cbuild_test_product_queries'] );
	}
}
