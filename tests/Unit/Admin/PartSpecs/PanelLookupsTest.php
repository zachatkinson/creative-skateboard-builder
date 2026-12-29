<?php
/**
 * What the Part specs panel looks up, each once.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\PartSpecs;

use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\PanelLookups;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Origin;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Reading;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SourceOrder;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use CreativeBranding\SkateboardBuilder\Port\SpecTables;
use CreativeBranding\SkateboardBuilder\Service\SpecIndexer;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryShopSettings;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemorySpecIndex;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemorySpecSource;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemorySpecTables;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2141): the kits, the slots, the sources' values and the charts, each read once a request, and a page of
 * variations asked of the sources in batches, from plain IDs.
 */
#[CoversClass( PanelLookups::class )]
final class PanelLookupsTest extends TestCase {

	private InMemoryKits $kits;

	private InMemorySpecSource $fields;

	private InMemorySpecSource $attributes;

	private InMemoryShopSettings $settings;

	protected function setUp(): void {
		$this->kits       = new InMemoryKits();
		$this->fields     = new InMemorySpecSource();
		$this->attributes = new InMemorySpecSource();
		$this->settings   = new InMemoryShopSettings();
	}

	private function lookups( ?SpecTables $charts = null, ?\CreativeBranding\SkateboardBuilder\Port\Kits $kits = null ): PanelLookups {
		return new PanelLookups( new SpecIndexer( new InMemorySpecIndex(), $this->settings, new FakeClock(), $this->fields, $this->attributes ), $charts ?? new InMemorySpecTables(), $kits ?? $this->kits );
	}

	public function test_no_kits_reads_the_kits_once(): void {
		$lookups = $this->lookups();
		self::assertTrue( $lookups->noKits() );
		self::assertTrue( $lookups->noKits() );
		self::assertSame( 1, $this->kits->read );
		$this->kits->add( 9, KitDocuments::kit( presets: array( 'schema_version' => 1, 'presets' => array() ) ), array() );
		$with = $this->lookups();
		self::assertFalse( $with->noKits() );
	}

	public function test_a_parts_slots_are_asked_of_every_kit(): void {
		$kit = KitDocuments::kit( presets: array( 'schema_version' => 1, 'presets' => array() ) );
		$this->kits->add( 9, $kit, array() );
		$this->kits->add( 10, $kit, array() );
		$this->kits->slotsOf[7] = array( 'deck', 'grip' );
		$lookups                = $this->lookups();
		self::assertSame( array( 'deck', 'grip' ), $lookups->slots( 7 ) );
		self::assertSame( array(), $lookups->slots( 8 ) );
		self::assertSame( array( array( $kit, $kit ), array( $kit, $kit ) ), $this->kits->slotsAsked );
		self::assertSame( 1, $this->kits->read );
	}

	// SRV-28: kits that answer one part at a time are asked of the part alone, and its product is not read for siblings
	// none of them would be asked about.
	public function test_kits_that_answer_a_part_at_a_time_read_no_product_for_its_siblings(): void {
		$kit = KitDocuments::kit( presets: array( 'schema_version' => 1, 'presets' => array() ) );
		$this->kits->add( 9, $kit, array() );
		$this->kits->slotsOf[7] = array( 'deck' );
		$read                   = new \ArrayObject();
		$GLOBALS['cbuild_test_wc_products'] = new class( $read ) implements \ArrayAccess {
			public function __construct( private \ArrayObject $read ) {}
			public function offsetExists( mixed $offset ): bool {
				$this->read->append( $offset );
				return false;
			}
			public function offsetGet( mixed $offset ): mixed {
				return null;
			}
			public function offsetSet( mixed $offset, mixed $value ): void {}
			public function offsetUnset( mixed $offset ): void {}
		};
		try {
			self::assertSame( array( 'deck' ), $this->lookups()->slots( 7 ) );
			self::assertSame( array(), $read->getArrayCopy() );
		} finally {
			unset( $GLOBALS['cbuild_test_wc_products'] );
		}
	}

	// The 1.11.0 audit's ALL-A-7 (D-3315): one draw asks for a part's slots about five times; the kits are asked once
	// a part until a save.
	public function test_a_parts_slots_are_asked_once_until_a_save(): void {
		$kit = KitDocuments::kit( presets: array( 'schema_version' => 1, 'presets' => array() ) );
		$this->kits->add( 9, $kit, array() );
		$this->kits->slotsOf[7] = array( 'deck' );
		$lookups                = $this->lookups();
		foreach ( range( 1, 5 ) as $time ) {
			self::assertSame( array( 'deck' ), $lookups->slots( 7 ), 'time ' . $time );
		}
		self::assertCount( 1, $this->kits->slotsAsked );
		$this->kits->slotsOf[7] = array( 'grip' );
		$lookups->forget();
		self::assertSame( array( 'grip' ), $lookups->slots( 7 ), 'a save may move the part' );
		self::assertCount( 2, $this->kits->slotsAsked );
	}

	public function test_each_parts_slots_are_kept_beside_the_others(): void {
		$this->kits->add( 9, KitDocuments::kit( presets: array( 'schema_version' => 1, 'presets' => array() ) ), array() );
		$this->kits->slotsOf[7] = array( 'deck' );
		$this->kits->slotsOf[8] = array( 'grip' );
		$lookups                = $this->lookups();
		self::assertSame( array( 'deck' ), $lookups->slots( 7 ) );
		self::assertSame( array( 'grip' ), $lookups->slots( 8 ) );
		self::assertSame( array( 'deck' ), $lookups->slots( 7 ), 'the first part\'s still kept' );
		self::assertCount( 2, $this->kits->slotsAsked );
	}

	public function test_kits_that_say_several_parts_slots_together_are_asked_for_the_part(): void {
		$this->kits->add( 9, KitDocuments::kit( presets: array( 'schema_version' => 1, 'presets' => array() ) ), array() );
		$kits           = new \CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPartSlotKits( $this->kits );
		$kits->slots[7] = array( 'deck' );
		$lookups        = $this->lookups( null, $kits );
		self::assertSame( array( 'deck' ), $lookups->slots( 7 ) );
		self::assertSame( array(), $lookups->slots( 8 ) );
		self::assertSame( array( 'deck' ), $lookups->slots( 7 ), 'kept beside the second' );
		self::assertSame( array( array( 'slotsOfEach', array( array( 7 ), 1 ) ), array( 'slotsOfEach', array( array( 8 ), 1 ) ) ), $kits->calls, 'a part with no siblings alone, and once' );
	}

	public function test_a_part_is_in_sets_where_a_slot_it_fits_takes_more_than_one(): void {
		$this->kits->add( 9, KitDocuments::kit( presets: array( 'schema_version' => 1, 'presets' => array() ) ), array() );
		$lookups = $this->lookups();
		self::assertFalse( $lookups->inSets( array() ) );
		self::assertFalse( $lookups->inSets( array( 'deck', 'grip' ) ), 'a slot of one' );
		self::assertTrue( $lookups->inSets( array( 'deck', 'trucks' ) ), 'trucks come in twos' );
		self::assertTrue( $lookups->inSets( array( 'hardware' ) ) );
		self::assertFalse( $lookups->inSets( array( 'nose' ) ) );
	}

	public function test_with_no_kits_nothing_is_in_sets(): void {
		self::assertFalse( $this->lookups()->inSets( array( 'trucks' ) ) );
	}

	public function test_what_a_part_is_sourced_from_is_read_once_until_forgotten(): void {
		$this->fields->says[7] = array( Reading::of( SpecKey::DeckWidth, Measure::inches( 85000 ), Origin::Field ) );
		$lookups               = $this->lookups();
		$first                 = $lookups->sourced( 7 );
		self::assertSame( $first, $lookups->sourced( 7 ) );
		self::assertSame( array( array( 7 ) ), $this->fields->asked );
		self::assertSame( SpecKey::DeckWidth, $first->resolution->kept[0]->key );
		$lookups->forget();
		$lookups->sourced( 7 );
		self::assertSame( array( array( 7 ), array( 7 ) ), $this->fields->asked );
	}

	public function test_a_part_not_saved_yet_has_nothing_in_use_and_asks_nothing(): void {
		$lookups = $this->lookups();
		$never   = static fn(): array => self::fail( 'no siblings for an unsaved part' );
		self::assertSame( array(), $lookups->kept( 0, $never ) );
		self::assertSame( array(), $lookups->kept( -3, $never ) );
		self::assertSame( array(), $this->fields->asked );
	}

	public function test_a_variation_is_asked_with_its_batch_of_siblings_and_its_siblings_then_read_from_it(): void {
		$this->attributes->says[75] = array( Reading::of( SpecKey::DeckWidth, Measure::inches( 82500 ), Origin::Attribute, 'pa_width' ) );
		$lookups                    = $this->lookups();
		$asked                      = 0;
		$siblings                   = static function () use ( &$asked ): array {
			++$asked;
			return range( 1, 120 );
		};
		self::assertSame( array( 'deck_width' ), array_keys( $lookups->kept( 75, $siblings ) ) );
		self::assertSame( array( range( 51, 100 ) ), $this->fields->asked, 'the second batch of fifty' );
		self::assertSame( array(), $lookups->kept( 51, $siblings ), 'read from the batch' );
		self::assertSame( array(), $lookups->kept( 100, $siblings ) );
		self::assertSame( 1, $asked );
		self::assertCount( 1, $this->fields->asked );
		self::assertSame( array(), $lookups->kept( 120, $siblings ) );
		self::assertSame( range( 101, 120 ), $this->fields->asked[1], 'the last batch, short' );
		$lookups->kept( 1, $siblings );
		self::assertSame( range( 1, 50 ), $this->fields->asked[2] );
	}

	public function test_a_part_with_no_siblings_or_none_that_hold_it_is_asked_alone(): void {
		$lookups = $this->lookups();
		$lookups->kept( 7, static fn(): array => array() );
		$lookups->kept( 8, static fn(): array => array( 1, 2, 3 ) );
		self::assertSame( array( array( 7 ), array( 8 ) ), $this->fields->asked );
	}

	public function test_in_use_is_each_spec_kept_but_the_parts_own_field_by_its_key(): void {
		$this->fields->says[7]     = array(
			Reading::of( SpecKey::DeckWidth, Measure::inches( 85000 ), Origin::Field ),
			Reading::of( SpecKey::DeckLength, Measure::inches( 320000 ), Origin::Field, 'parent' ),
		);
		$this->attributes->says[7] = array( Reading::of( SpecKey::Wheelbase, Measure::inches( 140000 ), Origin::Attribute, 'pa_wheelbase' ) );
		$kept                      = $this->lookups()->kept( 7, static fn(): array => array() );
		self::assertSame( array( 'deck_length', 'wheelbase' ), array_keys( $kept ) );
		self::assertSame( 'parent', $kept['deck_length']->ref );
		self::assertSame( Origin::Attribute, $kept['wheelbase']->origin );
	}

	public function test_a_batch_asked_keeps_the_parts_sourced_before_it(): void {
		$lookups = $this->lookups();
		$alone   = $lookups->sourced( 5 );
		$lookups->kept( 7, static fn(): array => array( 7, 8 ) );
		self::assertSame( $alone, $lookups->sourced( 5 ) );
		self::assertSame( array( array( 5 ), array( 7, 8 ) ), $this->fields->asked );
	}

	public function test_a_part_sourced_alone_is_not_asked_again_with_its_siblings(): void {
		$lookups = $this->lookups();
		$lookups->sourced( 7 );
		$lookups->kept( 7, static fn(): array => self::fail( 'already sourced' ) );
		self::assertSame( array( array( 7 ) ), $this->fields->asked );
	}

	public function test_the_order_is_the_shops_and_the_charts_are_read_once(): void {
		$this->settings->order = SourceOrder::standard();
		$charts                = $this->createMock( SpecTables::class );
		$charts->expects( self::once() )->method( 'all' )->willReturn( array() );
		$lookups = $this->lookups( $charts );
		self::assertSame( $this->settings->order, $lookups->order() );
		self::assertSame( array(), $lookups->tables() );
		self::assertSame( array(), $lookups->tables() );
	}
}
