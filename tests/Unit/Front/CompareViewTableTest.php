<?php
/**
 * My builds' compare: the table of two or three of the customer's builds, side by side.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Front\CompareView;
use CreativeBranding\SkateboardBuilder\Front\Delivery;
use CreativeBranding\SkateboardBuilder\Front\MyBuildsView;
use CreativeBranding\SkateboardBuilder\Front\PageRenderer;
use CreativeBranding\SkateboardBuilder\Front\ShareCard;
use CreativeBranding\SkateboardBuilder\Front\ShippingWords;
use CreativeBranding\SkateboardBuilder\Front\StateAnswer;
use CreativeBranding\SkateboardBuilder\Port\ProductMeta;
use CreativeBranding\SkateboardBuilder\Service\BuildState;
use CreativeBranding\SkateboardBuilder\Service\ComposedPictures;
use CreativeBranding\SkateboardBuilder\Service\LayerArtwork;
use CreativeBranding\SkateboardBuilder\Service\SavedBuilds;
use CreativeBranding\SkateboardBuilder\Service\ShopFit;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\CountingUuids;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeMoney;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeQueue;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeShippingZones;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryLayerImages;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryLayerRenditions;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPartCards;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPictureFiles;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemorySavedBuilds;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryShopSettings;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2140): the compare's table, decided with no WordPress (spec: Compare saved builds, #136). CompareBuildsTest
 * draws it in wp-env.
 */
final class CompareViewTableTest extends TestCase {

	private const int KIT = 900;

	private const int ANA = 7;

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

	private FakeMoney $pricing;

	private SavedBuilds $saved;

	private InMemoryPartCards $cards;

	/**
	 * What the meta was asked to read.
	 *
	 * @var list<list<int>>
	 */
	public array $primed = array();

	protected function setUp(): void {
		$this->kits    = new InMemoryKits();
		$this->money   = new FakeMoney();
		$this->pricing = new FakeMoney();
		$this->cards   = new InMemoryPartCards();
		$this->kits->add( self::KIT, Shop::kit(), Shop::parts() );
		$this->saved = new SavedBuilds( new InMemorySavedBuilds(), $this->state(), new CountingUuids(), new FakeClock(), new FakeLogger(), $this->money, $this->kits );
	}

	private function state(): BuildState {
		return new BuildState( $this->kits, new InMemoryShopSettings(), new FakeLogger(), $this->pricing, new ShopFit() );
	}

	private function compare(): CompareView {
		$pictures = new ComposedPictures( $this->kits, $this->state(), new LayerArtwork( new InMemoryLayerImages(), new InMemoryLayerRenditions() ), new InMemoryPictureFiles(), new FakeQueue(), new FakeClock(), new FakeLogger() );
		$view     = new MyBuildsView( $this->saved, $this->state(), $this->kits, $this->money, new ShareCard( $pictures, $this->cards ), $pictures );
		$answer   = new StateAnswer( $this->cards, $this->money, new Delivery( $this->kits, new FakeShippingZones(), new ShippingWords( $this->money ) ), new PageRenderer() );
		$test     = $this;
		$meta     = new class( $test ) implements ProductMeta {
			public function __construct( private CompareViewTableTest $test ) {}

			public function prime( int ...$products ): void {}

			public function primeWithParents( int ...$products ): void {
				$this->test->primed[] = $products;
			}
		};
		return new CompareView( $this->saved, $this->state(), $this->kits, $this->money, $this->cards, $answer, $view, $meta );
	}

	/**
	 * A build saved for the customer.
	 *
	 * @param array<string, int> $changes The picks changed from the complete build's.
	 */
	private function save( array $changes = array(), bool $assembly = false, string $name = '', int $user = self::ANA ): string {
		$saved = $this->saved->save( $user, self::KIT, array_replace( self::COMPLETE, $changes ), $assembly, $name );
		self::assertIsString( $saved['uuid'] ?? null );
		return $saved['uuid'];
	}

	/**
	 * The table in short: each row's label, whether it differs, and each cell as "name | price | notes".
	 *
	 * @param array<string, mixed> $table The table.
	 * @return array<string, mixed>
	 */
	private static function brief( array $table ): array {
		$rows = array();
		foreach ( $table['rows'] as $row ) {
			self::assertIsBool( $row['differs'] );
			$rows[ ( $row['differs'] ? '* ' : '' ) . $row['label'] ] = array_map( static fn( array $cell ): string => trim( $cell['name'] . ' | ' . $cell['price'] . ' | ' . implode( ' / ', $cell['notes'] ) ), $row['cells'] );
		}
		return array(
			'names'  => array_column( $table['builds'], 'name' ),
			'rows'   => $rows,
			'totals' => array_map( static fn( array $total ): string => trim( $total['total'] . ' | ' . implode( ' / ', $total['notes'] ) ), $table['totals'] ),
			'gaps'   => array_map( static fn( array $gap ): string => $gap['text'] . ( $gap['lowest'] ? ' (lowest)' : '' ), $table['gaps'] ),
			'more'   => $table['more'],
		);
	}

	/**
	 * Each slot's row of builds whose parts are all the same, but for the wheels.
	 *
	 * @param list<string> $wheels Each build's wheels cell.
	 * @param list<string> $risers Each build's risers cell.
	 * @param list<string> $trucks Each build's trucks cell.
	 * @param list<string> $hardware Each build's hardware cell, the first build's by default.
	 * @return array<string, list<string>>
	 */
	private static function rows( array $wheels, array $risers, array $trucks, int $count, array $hardware = array() ): array {
		$hardware = array() === $hardware ? array_fill( 0, $count, 'Part 601 | $4.00 |' ) : $hardware;
		return array(
			'Deck'                                       => array_fill( 0, $count, 'Part 103 | $70.00 |' ),
			'Trucks'                                     => $trucks,
			self::differs( $wheels ) . 'Wheels'          => $wheels,
			self::differs( $risers ) . 'Risers'          => $risers,
			'Bearings'                                   => array_fill( 0, $count, 'Part 501 | $15.00 |' ),
			self::differs( $hardware ) . 'Hardware'      => $hardware,
			'Grip'                                       => array_fill( 0, $count, 'Part 701 | $8.00 |' ),
		);
	}

	/**
	 * A row's mark where its cells show different parts.
	 *
	 * @param list<string> $cells The cells.
	 */
	private static function differs( array $cells ): string {
		return count( array_unique( array_map( static fn( string $cell ): string => strstr( $cell, '|', true ) ?: '', $cells ) ) ) > 1 ? '* ' : '';
	}

	public function test_each_slot_is_a_row_of_parts_prices_and_what_changed_and_each_build_its_total_and_its_gap(): void {
		$one   = $this->save( array(), false, 'Street' );
		$two   = $this->save( array( SlotKey::WHEELS => 301, SlotKey::RISERS => 401, SlotKey::HARDWARE => 602 ), true );
		$three = $this->save( array(), false, 'Same' );

		$parts                    = Shop::parts();
		$parts[ SlotKey::WHEELS ] = array_map( static fn( Part $part ): Part => 302 === $part->id ? Shop::priced( $part, $part->price, false, 0 ) : $part, $parts[ SlotKey::WHEELS ] );
		$parts[ SlotKey::TRUCKS ] = array_map( static fn( Part $part ): Part => 149 === $part->id ? Shop::priced( $part, 5900 ) : $part, $parts[ SlotKey::TRUCKS ] );
		$this->kits->add( self::KIT, Shop::kit(), $parts );

		$sold   = 'Part 301 | $30.00 | Wheels: Part 302 is sold out. / Closest fit: Part 301';
		$priced = 'Part 149 | $59.00 | Part 149: $54.00 when you saved, $59.00 now';
		$table  = $this->compare()->table( self::ANA, array( $one, $two, $three ) );
		self::assertSame(
			array(
				'names'  => array( 'Street', '8.5″ complete: Part 103, Independent 8.5″ and Part 301', 'Same' ),
				'rows'   => self::rows( array( $sold, 'Part 301 | $30.00 |', $sold ), array( '|  |', 'Part 401 | $5.00 |', '|  |' ), array( $priced, $priced, $priced ), 3, array( 'Part 601 | $4.00 |', 'Part 602 | $4.50 |', 'Part 601 | $4.00 |' ) ) + array(
					'* Assembly' => array( 'Not assembled |  |', 'Assembled | $15.00 |', 'Not assembled |  |' ),
				),
				'totals' => array(
					'$186.00 | Total: $183.00 when you saved, $186.00 now',
					'$206.50 | Total: $201.50 when you saved, $206.50 now',
					'$186.00 | Total: $183.00 when you saved, $186.00 now',
				),
				'gaps'   => array( 'Lowest total (lowest)', '$20.50 more than the lowest', 'Lowest total (lowest)' ),
				'more'   => false,
			),
			self::brief( $table )
		);
		self::assertSame( array( $one, $two, $three ), array_column( $table['builds'], 'uuid' ) );
		self::assertSame( array( 'uuid', 'name', 'open' ), array_keys( $table['builds'][0] ) );
		self::assertStringContainsString( 'cbuild_saved=' . $one, (string) $table['builds'][0]['open'] );
		self::assertSame( array( 'rows', 'totals', 'gaps', 'more' ), array_slice( array_keys( $table ), 1 ) );
		self::assertSame( array( 'label', 'differs', 'cells' ), array_keys( $table['rows'][0] ) );
		self::assertSame( array( 'name', 'price', 'notes' ), array_keys( $table['rows'][0]['cells'][0] ) );
		self::assertSame( array( 'total', 'notes' ), array_keys( $table['totals'][0] ) );
		self::assertSame( array( array( 'Wheels: Part 302 is sold out.', 'Closest fit: Part 301' ), array() ), array( $table['rows'][2]['cells'][0]['notes'], $table['rows'][2]['cells'][1]['notes'] ) );
		self::assertSame( array( array( 900, 103, 149, 302, 501, 601, 701, 900, 103, 149, 301, 401, 501, 602, 701, 900, 103, 149, 302, 501, 601, 701 ) ), $this->primed, 'the builds\' parts read together' );
		self::assertSame( array( 103, 149, 301, 501, 601, 701, 401, 602 ), end( $this->cards->asked ), 'the rows\' names read at once, each part once' );
	}

	public function test_the_same_builds_compare_at_the_same_total_and_only_the_customers_own_are_compared_three_at_most(): void {
		$one   = $this->save( array(), false, 'One' );
		$two   = $this->save( array(), false, 'Two' );
		$three = $this->save( array(), false, 'Three' );
		$four  = $this->save( array(), false, 'Four' );
		$ben   = $this->save( array(), false, 'Ben', 8 );
		$same  = $this->compare()->table( self::ANA, array( $one, $ben, 'a0000000-0000-4000-8000-000000000009', $two ) );
		self::assertSame(
			array(
				'names'  => array( 'One', 'Two' ),
				'rows'   => self::rows( array_fill( 0, 2, 'Part 302 | $32.00 |' ), array_fill( 0, 2, '|  |' ), array_fill( 0, 2, 'Part 149 | $54.00 |' ), 2 ) + array(
					'Assembly' => array_fill( 0, 2, 'Not assembled |  |' ),
				),
				'totals' => array_fill( 0, 2, '$183.00 |' ),
				'gaps'   => array_fill( 0, 2, 'Same total' ),
				'more'   => false,
			),
			self::brief( $same )
		);
		$most = $this->compare()->table( self::ANA, array( $four, $one, $two, $three ) );
		self::assertTrue( $most['more'] );
		self::assertSame( array( 'Four', 'One', 'Two' ), array_column( $most['builds'], 'name' ), 'the first three asked for, in the order asked' );
		self::assertFalse( $this->compare()->table( self::ANA, array( $one, $two, $three ) )['more'] );
	}

	public function test_a_build_with_no_total_says_why_and_leaves_nothing_to_compare(): void {
		$one  = $this->save( array(), false, 'One' );
		$two  = $this->save( array(), true, 'Two' );
		$gone = array( SlotKey::BEARINGS => array() ) + Shop::parts();
		$this->kits->add( self::KIT, Shop::kit(), $gone );
		$changed = $this->compare()->table( self::ANA, array( $one, $two ) );
		self::assertSame(
			array( '| Total: $183.00 when you saved, $168.00 now / A part has changed since you saved it. Open the build to see which.', '| Total: $198.00 when you saved, $183.00 now / A part has changed since you saved it. Open the build to see which.' ),
			self::brief( $changed )['totals']
		);
		self::assertSame( array( 'No total to compare', 'No total to compare' ), self::brief( $changed )['gaps'] );

		$this->kits->add( self::KIT, Shop::kit(), Shop::parts() );
		$three                   = $this->save( array( SlotKey::HARDWARE => 602 ), false, 'Three' );
		$this->pricing->decimals = 99;
		self::assertSame( array( 'Lowest total (lowest)', 'No total to compare', '$0.50 more than the lowest' ), self::brief( $this->compare()->table( self::ANA, array( $one, $two, $three ) ) )['gaps'], 'two totals of three' );
		$unpriced                = self::brief( $this->compare()->table( self::ANA, array( $one, $two ) ) );
		self::assertSame( array( '$183.00 |', '| This build cannot be priced at the moment.' ), $unpriced['totals'] );
		self::assertSame( array( 'No total to compare', 'No total to compare' ), $unpriced['gaps'], 'one total alone' );
		self::assertSame( array( 'Part 103 | $70.00 |', '|  |' ), $unpriced['rows']['* Deck'] );
		self::assertSame( array( 'Not assembled |  |', '|  |' ), $unpriced['rows']['* Assembly'] );

		unset( $this->kits->kits[ self::KIT ] );
		self::assertSame(
			array(
				'names'  => array( 'One', 'Two' ),
				'rows'   => array( 'Assembly' => array( '|  |', '|  |' ) ),
				'totals' => array( '| The shop no longer sells this kit.', '| The shop no longer sells this kit.' ),
				'gaps'   => array( 'No total to compare', 'No total to compare' ),
				'more'   => false,
			),
			self::brief( $this->compare()->table( self::ANA, array( $one, $two ) ) )
		);
	}

	public function test_assembly_the_shop_does_for_nothing_is_free(): void {
		$one = $this->save( array(), true, 'One' );
		$two = $this->save( array(), false, 'Two' );
		$this->kits->add( self::KIT, KitDocuments::kit( null, null, array( 'schema_version' => 1, 'presets' => array() ) ), Shop::parts() );
		$table = self::brief( $this->compare()->table( self::ANA, array( $one, $two ) ) );
		self::assertSame( array( 'Free |  |', 'Not assembled |  |' ), $table['rows']['* Assembly'] );
		self::assertSame( array( 'Same total', 'Same total' ), $table['gaps'], 'free' );
	}

	public function test_builds_assembled_at_different_fees_differ(): void {
		$this->kits->add( 901, KitDocuments::kit( null, null, array( 'schema_version' => 1, 'presets' => array() ) ), Shop::parts() );
		$one = $this->save( array(), true, 'One' );
		$two = $this->saved->save( self::ANA, 901, self::COMPLETE, true, 'Two' )['uuid'] ?? '';
		self::assertIsString( $two );
		$three = $this->save( array(), true, 'Three' );
		$table = self::brief( $this->compare()->table( self::ANA, array( $one, $two, $three ) ) );
		self::assertSame( array( 'Assembled | $15.00 |', 'Free |  |', 'Assembled | $15.00 |' ), $table['rows']['* Assembly'] );
		self::assertSame( array( 'Assembled | $15.00 |', 'Assembled | $15.00 |' ), self::brief( $this->compare()->table( self::ANA, array( $one, $three ) ) )['rows']['Assembly'], 'the same fee' );
		$cent = KitDocuments::assembly();
		$cent['fee'] = '0.01';
		$this->kits->add( 902, KitDocuments::kit( null, null, array( 'schema_version' => 1, 'presets' => array() ), $cent ), Shop::parts() );
		$four = $this->saved->save( self::ANA, 902, self::COMPLETE, true, 'Four' )['uuid'] ?? '';
		self::assertIsString( $four );
		self::assertSame( array( 'Assembled | $15.00 |', 'Assembled | $0.01 |' ), self::brief( $this->compare()->table( self::ANA, array( $one, $four ) ) )['rows']['* Assembly'], 'a fee of a cent' );
	}

	public function test_the_builds_asked_for_are_the_customers_uuids_each_once(): void {
		$before = $_GET;
		try {
			$_GET = array();
			self::assertNull( CompareView::asked() );
			$_GET[ CompareView::PARAM ] = 'a0000000-0000-4000-8000-000000000001';
			self::assertSame( array(), CompareView::asked(), 'not a list' );
			$_GET[ CompareView::PARAM ] = array( 'a0000000-0000-4000-8000-000000000001', 'nope', 7, 'a0000000-0000-4000-8000-000000000001', 'a0000000-0000-4000-8000-000000000002' );
			self::assertSame( array( 'a0000000-0000-4000-8000-000000000001', 'a0000000-0000-4000-8000-000000000002' ), CompareView::asked() );
		} finally {
			$_GET = $before;
		}
	}
}
