<?php
/**
 * Which slots take a part, and what is kept of the kits' parts, each in a class of its own.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Adapter\Products;
use CreativeBranding\SkateboardBuilder\Adapter\WooKitCache;
use CreativeBranding\SkateboardBuilder\Adapter\WooKits;
use CreativeBranding\SkateboardBuilder\Adapter\WooPartSlots;
use CreativeBranding\SkateboardBuilder\Port\KitCache;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\PartSlots;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\KitFactory;

/**
 * The release audit's ALL-E4 (D-2982): `WooKits` read the kits, kept their parts' rows and said which slots take a
 * part. The last two are `WooPartSlots` and `WooKitCache`; `WooKits` passes each on and still answers the three
 * ports, as 1.9.0's container binds them. `WooKitsTest`, `PartsTableTest` and `KeptLooksTest`, unchanged, hold what
 * each does through `WooKits`.
 */
final class WooPartSlotsTest extends IntegrationTestCase {

	private static function part( string $name ): int {
		$product = new \WC_Product_Simple();
		$product->set_name( $name );
		$product->set_status( 'publish' );
		$product->set_regular_price( '50' );
		$product->save();
		return $product->get_id();
	}

	public function test_a_parts_slots_are_the_same_asked_of_the_new_class_and_of_the_kits(): void {
		$named                        = self::part( 'A deck' );
		$other                        = self::part( 'Another' );
		$slots                        = KitDocuments::slots();
		$slots['slots'][0]['sources'] = array( 'products' => array( $named ) );
		$id                           = KitFactory::kit( 'Complete', array( Options::META_KIT_SLOTS => $slots ) )->get_id();
		$kits                         = $this->service( Kits::class );
		$kit                          = $kits->kit( $id );
		self::assertNotNull( $kit );
		self::assertInstanceOf( WooKits::class, $kits );
		self::assertInstanceOf( PartSlots::class, $kits, 'the port is still the kits\' (D-208)' );
		$asked   = new WooPartSlots( $this->service( Products::class ) );
		$sources = $kit->slots->all()[0]->sources;

		self::assertSame( array( 'deck' ), $asked->slotsOf( $named, $kit ) );
		self::assertSame( array(), $asked->slotsOf( $other, $kit ) );
		self::assertSame( array(), $asked->slotsOf( $named ), 'no kit, nothing loaded' );
		self::assertSame( $kits->slotsOf( $named, $kit ), $asked->slotsOf( $named, $kit ) );
		self::assertSame(
			array(
				$named => array( 'deck' ),
				$other => array(),
			),
			$asked->slotsOfEach( array( $named, $other ), $kit )
		);
		self::assertSame( $kits->slotsOfEach( array( $named, $other ), $kit ), $asked->slotsOfEach( array( $named, $other ), $kit ) );
		self::assertSame( array( $named ), $asked->found( $sources ) );
		self::assertSame( $kits->found( $sources ), $asked->found( $sources ) );
		self::assertSame( array( true ), $asked->takenBy( $named, $sources ) );
		self::assertSame( array( false ), $asked->takenBy( $other, $sources ) );
		self::assertSame( array( false ), $asked->takenBy( 0, $sources ), 'no such product' );
		self::assertSame( $kits->takenBy( $named, $sources ), $asked->takenBy( $named, $sources ) );
	}

	public function test_the_kits_hold_no_lookup_and_no_cache_step_of_their_own(): void {
		$kits = new \ReflectionClass( WooKits::class );
		$own  = array_map( static fn( \ReflectionMethod $method ): string => $method->getName(), $kits->getMethods( \ReflectionMethod::IS_PRIVATE ) );
		sort( $own );
		self::assertSame( array( 'cache', 'offering' ), $own, 'what the kits build, and nothing they work out' );
		self::assertFalse( $kits->hasProperty( 'finds' ) );
		self::assertTrue( ( new \ReflectionClass( WooKitCache::class ) )->implementsInterface( KitCache::class ) );
		self::assertInstanceOf( WooKits::class, $this->service( KitCache::class ), 'the port is still the kits\' (D-208)' );
	}
}
