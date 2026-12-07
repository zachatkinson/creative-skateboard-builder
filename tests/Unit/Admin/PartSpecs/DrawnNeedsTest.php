<?php
/**
 * What the picture needs of a part's layer image.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\PartSpecs;

use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\DrawnNeeds;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\PanelLookups;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Origin;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Reading;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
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
 * TEST-1 (D-2141): the size from the first drawn slot a part fills and its specs in use, and whether its image is a
 * cut-out, from the part's ID.
 */
#[CoversClass( DrawnNeeds::class )]
final class DrawnNeedsTest extends TestCase {

	private InMemoryKits $kits;

	private InMemorySpecSource $fields;

	protected function setUp(): void {
		$this->kits = new InMemoryKits();
		$this->kits->add( 9, Kit::fromDocuments( KitDocuments::slots(), KitDocuments::rules(), array( 'schema_version' => 1, 'presets' => array() ), KitDocuments::assembly() ), array() );
		$this->fields = new InMemorySpecSource(
			array(
				7 => array(
					Reading::of( SpecKey::DeckWidth, Measure::inches( 85000 ), Origin::Field ),
					Reading::of( SpecKey::DeckLength, Measure::inches( 320000 ), Origin::Field ),
					Reading::of( SpecKey::AxleWidth, Measure::inches( 80000 ), Origin::Field ),
				),
			)
		);
	}

	private function needs(): DrawnNeeds {
		return new DrawnNeeds( new PanelLookups( new SpecIndexer( new InMemorySpecIndex(), new InMemoryShopSettings(), new FakeClock(), $this->fields ), new InMemorySpecTables(), $this->kits ) );
	}

	public function test_the_size_is_the_first_drawn_slots_from_the_specs_in_use(): void {
		$this->kits->slotsOf[7] = array( 'bearings', 'trucks', 'deck' );
		self::assertSame( array( 2159000, 8128000 ), $this->needs()->size( 7 ), 'the deck, drawn before the trucks' );
		$this->kits->slotsOf[7] = array( 'trucks', 'bearings' );
		self::assertSame( 2032000, $this->needs()->size( 7 )[0] ?? null, 'the trucks, the only drawn slot' );
	}

	public function test_no_drawn_slot_or_no_saved_part_has_no_size_and_asks_no_source(): void {
		$this->kits->slotsOf[7] = array( 'bearings' );
		$this->kits->slotsOf[0] = array( 'deck' );
		self::assertNull( $this->needs()->size( 7 ) );
		self::assertNull( $this->needs()->size( 0 ) );
		self::assertNull( $this->needs()->size( 8 ) );
		self::assertSame( array(), $this->fields->asked );
	}

	public function test_a_part_without_the_spec_its_size_comes_from_has_none(): void {
		$this->kits->slotsOf[8] = array( 'deck' );
		self::assertNull( $this->needs()->size( 8 ) );
		self::assertSame( array( array( 8 ) ), $this->fields->asked );
	}

	public function test_a_grips_sheet_is_no_cut_out_and_a_part_in_no_drawn_slot_is(): void {
		$this->kits->slotsOf[7] = array( 'grip' );
		$this->kits->slotsOf[8] = array( 'deck' );
		$needs                  = $this->needs();
		self::assertFalse( $needs->cutOut( 7 ) );
		self::assertTrue( $needs->cutOut( 8 ) );
		self::assertTrue( $needs->cutOut( 9 ) );
	}
}
