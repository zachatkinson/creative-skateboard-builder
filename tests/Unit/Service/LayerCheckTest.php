<?php
/**
 * The layer image check the Layer image field and the specs CSV share.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Picture\ImageFacts;
use CreativeBranding\SkateboardBuilder\Domain\Picture\LayerImage;
use CreativeBranding\SkateboardBuilder\Domain\Picture\Layout;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Origin;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Reading;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Specs;
use CreativeBranding\SkateboardBuilder\Service\LayerCheck;
use CreativeBranding\SkateboardBuilder\Service\LayerColumn;
use CreativeBranding\SkateboardBuilder\Service\LayerNeeds;
use CreativeBranding\SkateboardBuilder\Service\SpecImport;
use CreativeBranding\SkateboardBuilder\Service\SpecIndexer;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryLayerImages;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPartLayers;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryShopSettings;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemorySpecIndex;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemorySpecSource;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Parts;
use PHPUnit\Framework\TestCase;

/**
 * Cowork's 1.0.0 request (D-287): an image set from the CSV is checked by the Layer image field's rules.
 */
final class LayerCheckTest extends TestCase {

	private InMemoryLayerImages $images;

	private InMemoryKits $kits;

	private InMemorySpecSource $source;

	private LayerCheck $check;

	private LayerNeeds $needs;

	protected function setUp(): void {
		$this->images = new InMemoryLayerImages();
		$this->kits   = new InMemoryKits();
		$this->source = new InMemorySpecSource();
		$indexer      = new SpecIndexer( new InMemorySpecIndex(), new InMemoryShopSettings(), new FakeClock(), $this->source );
		$this->check  = new LayerCheck( $this->images, $indexer, $this->kits );
		$this->needs  = new LayerNeeds( $indexer, $this->kits );
		$this->kits->add( 5, KitDocuments::kit(), array() );
		$this->kits->slotsOf[7] = array( 'trucks', 'deck' );
		$this->source->says     = array(
			7 => array(
				Reading::of( SpecKey::DeckWidth, Parts::inches( '8.25' ), Origin::Field ),
				Reading::of( SpecKey::DeckLength, Parts::inches( '32' ), Origin::Field ),
			),
		);
	}

	public function test_a_part_is_drawn_at_the_size_of_the_first_slot_it_fills_that_the_picture_draws(): void {
		$deck = Layout::drawn( 'deck', Specs::fromIndex( array( 'deck_width' => '8.2500', 'deck_length' => '32.0000' ) ) );
		self::assertNotNull( $deck );
		self::assertSame( $deck, $this->check->size( 7 ) );
		self::assertEquals( array( KitDocuments::kit() ), $this->kits->slotsAsked[0] );
		$this->kits->add( 6, KitDocuments::kit(), array() );
		$this->check->size( 7 );
		self::assertCount( 2, $this->kits->slotsAsked[1], 'a kit made since is seen' );
		self::assertNull( $this->check->size( 8 ), 'a part no kit draws' );
		self::assertNull( $this->check->size( 0 ) );
	}

	// The 1.6.0 audit's S2-4: an import's parts are asked about together, the kits read once and each part's slots
	// worked out once, with the answers size() and cutOut() give one part at a time.
	public function test_the_needs_of_many_parts_read_the_kits_once_and_each_parts_slots_once(): void {
		$this->kits->slotsOf[8] = array( 'grip' );
		$this->kits->read       = 0;
		$needs                  = $this->needs->of( 7, 8, 9, 0 );
		self::assertSame( 1, $this->kits->read, 'the kits once' );
		self::assertCount( 4, $this->kits->slotsAsked, 'each part\'s slots once' );
		self::assertSame(
			array(
				7 => array(
					'size'   => $this->check->size( 7 ),
					'cutOut' => true,
				),
				8 => array(
					'size'   => $this->check->size( 8 ),
					'cutOut' => false,
				),
				9 => array(
					'size'   => null,
					'cutOut' => true,
				),
				0 => array(
					'size'   => null,
					'cutOut' => true,
				),
			),
			$needs
		);
		self::assertNotNull( $needs[7]['size'] );
		self::assertSame( array(), $this->needs->of(), 'no part, no answer' );
		$this->kits->slotsOf[10] = array( 'hardware', SlotKey::WHEELS );
		self::assertSame( Layout::drawn( SlotKey::WHEELS, Specs::fromIndex( array() ) ), $this->needs->of( 10 )[10]['size'], 'drawn at the first slot the picture draws, wherever it is in the list' );
	}

	// The auditor's 1.1.0 minor 4: one rule for a cut-out, which the Part specs panel and the CSV both ask (F18, #103).
	public function test_a_layer_is_a_cut_out_unless_the_first_drawn_slot_the_part_fills_is_the_grip(): void {
		self::assertTrue( LayerCheck::cutOutIn( array() ), 'a part in no slot is held to the cut-out\'s rule' );
		self::assertTrue( LayerCheck::cutOutIn( array( 'risers', 'hardware' ) ), 'nor in a slot the picture draws' );
		self::assertFalse( LayerCheck::cutOutIn( array( 'risers', 'grip' ) ), 'a grip is its whole sheet' );
		self::assertTrue( LayerCheck::cutOutIn( array( 'grip', 'deck' ) ), 'the deck is drawn first' );
		self::assertFalse( LayerCheck::cutOutIn( array( 'wheels', 'grip' ) ), 'the grip is drawn before the wheels' );

		self::assertTrue( $this->check->cutOut( 7 ), 'trucks and a deck' );
		$this->kits->slotsOf[8] = array( 'grip' );
		self::assertFalse( $this->check->cutOut( 8 ) );
		self::assertTrue( $this->check->cutOut( 9 ), 'a part no kit takes' );
	}

	public function test_an_image_is_checked_by_the_fields_rules_at_the_parts_size(): void {
		$needs = LayerImage::needs( (array) $this->check->size( 7 ) );
		$this->images->images = array(
			11 => new ImageFacts( 'image/png', $needs[0], $needs[1], true ),
			12 => new ImageFacts( 'image/png', 40, 160, true ),
			13 => new ImageFacts( 'image/jpeg', 4000, 16000, null ),
			14 => new ImageFacts( 'image/png', $needs[0], $needs[1], false ),
		);
		self::assertSame( array(), $this->check->problems( 11, $this->check->size( 7 ) ) );
		self::assertSame(
			array(
				array(
					'code' => 'layer_too_small',
					'text' => "image/png\t" . $needs[0] . "\t" . $needs[1],
				),
			),
			$this->check->problems( 12, $this->check->size( 7 ) )
		);
		self::assertSame( array( 'layer_wrong_type' ), array_column( $this->check->problems( 13, $this->check->size( 7 ) ), 'code' ) );
		self::assertSame( array( 'layer_opaque' ), array_column( $this->check->problems( 14, $this->check->size( 7 ) ), 'code' ) );
		self::assertSame( array(), $this->check->problems( 12, null ), 'no size to hold a part no kit draws to' );
		self::assertSame(
			array(
				array(
					'code' => LayerCheck::NOT_IMAGE,
					'text' => '99',
				),
			),
			$this->check->problems( 99, null )
		);
		self::assertSame( array( LayerCheck::NOT_IMAGE ), array_column( $this->check->problems( 0, null ), 'code' ) );
	}

	// D-287: every problem an image has is said, and with no size to hold it to, the sentence's sizes are 0.
	public function test_each_problem_of_an_image_is_said_and_with_no_size_it_needs_none(): void {
		$needs                = LayerImage::needs( (array) $this->check->size( 7 ) );
		$this->images->images = array(
			12 => new ImageFacts( 'image/png', 40, 160, false ),
			13 => new ImageFacts( 'image/jpeg', 4000, 16000, null ),
		);
		self::assertSame(
			array(
				array(
					'code' => 'layer_opaque',
					'text' => "image/png\t" . $needs[0] . "\t" . $needs[1],
				),
				array(
					'code' => 'layer_too_small',
					'text' => "image/png\t" . $needs[0] . "\t" . $needs[1],
				),
			),
			$this->check->problems( 12, $this->check->size( 7 ) )
		);
		self::assertSame(
			array(
				array(
					'code' => 'layer_wrong_type',
					'text' => "image/jpeg\t0\t0",
				),
			),
			$this->check->problems( 13, null )
		);
	}

	// Attachment 0 is no image, whatever the Media Library answers for it (get_post( 0 ) is the current post).
	public function test_attachment_0_is_no_image_and_part_0_is_drawn_at_no_size(): void {
		$this->images->images = array( 0 => new ImageFacts( 'image/png', 4000, 16000, true ) );
		self::assertSame( array( LayerCheck::NOT_IMAGE ), array_column( $this->check->problems( 0, null ), 'code' ) );
		$this->kits->slotsOf[0]  = array( 'deck' );
		$this->source->says[0]   = $this->source->says[7];
		self::assertNull( $this->check->size( 0 ) );
	}

	// Zach's call (D-287): a file name that names more than one image is refused, and the images are named.
	public function test_a_cell_names_an_image_by_its_id_or_its_file_name_which_must_be_one_images(): void {
		$layers        = new InMemoryPartLayers();
		$layers->files = array(
			11 => 'deck-katie.png',
			12 => 'deck-kelly.webp',
			14 => 'deck-kelly.webp',
		);
		self::assertSame( array( 40, array() ), LayerCheck::named( '40', $layers ), 'digits are an ID, checked after' );
		self::assertSame( array( 0, array() ), LayerCheck::named( '040', $layers ), 'digits with a leading zero are no ID (COH-5): no image, checked after' );
		self::assertSame( array( 0, array() ), LayerCheck::named( '99999999999999999999', $layers ), 'nor are twenty digits' );
		self::assertSame( array( 11, array() ), LayerCheck::named( 'deck-katie.png', $layers ) );
		self::assertSame(
			array(
				0,
				array(
					array(
						'code' => LayerCheck::NOT_FOUND,
						'text' => 'deck-katy.png',
					),
				),
			),
			LayerCheck::named( 'deck-katy.png', $layers )
		);
		self::assertSame(
			array(
				0,
				array(
					array(
						'code' => LayerCheck::AMBIGUOUS,
						'text' => "deck-kelly.webp\t12, 14",
					),
				),
			),
			LayerCheck::named( 'deck-kelly.webp', $layers )
		);
	}

	// D-1178: SpecImport makes one column a page from the same column, so a page's reads are its own.
	public function test_a_pages_column_reads_its_own_parts_and_leaves_the_column_it_came_from_as_it_was(): void {
		$layers      = new InMemoryPartLayers();
		$layers->own = array( 7 => 70 );
		$column      = new LayerColumn( $this->check, $layers );

		$page = $column->page( array( 7 ), array( '' ), array( 7 ) );
		self::assertSame( array( 'own' => 70, 'variation' => false ), $page->own( 7 ) );
		self::assertNull( $column->own( 7 ), 'the next page starts from nothing read' );
	}

	// The 1.6.0 audit's S2-4: a sheet's names are looked up together, and each cell is answered from that look-up.
	public function test_a_cell_named_in_a_sheets_look_up_is_answered_from_it_not_asked_again(): void {
		$layers        = new InMemoryPartLayers();
		$layers->files = array( 11 => 'deck-katie.png' );
		self::assertSame( array( 12, array() ), LayerCheck::named( 'deck-katie.png', $layers, array( 12 ) ), 'as the sheet found it' );
		self::assertSame( LayerCheck::NOT_FOUND, LayerCheck::named( 'deck-katie.png', $layers, array() )[1][0]['code'] ?? null, 'the sheet found none of the name' );
	}

	// The 1.8.0 release audit's TEST-1: a column built without LayerNeeds, as 1.6.0's import built it (D-1352), asks
	// the check part by part, and answers as one built with it.
	public function test_a_column_without_the_pages_needs_asks_the_check_and_answers_alike(): void {
		$layers      = new InMemoryPartLayers();
		$layers->own = array(
			7 => 70,
			8 => 80,
		);
		$this->kits->slotsOf[8] = array( 'deck' );
		$this->source->says[8]  = $this->source->says[7];
		$with                   = ( new LayerColumn( $this->check, $layers, $this->needs ) )->page( array( 7, 8 ), array( '71', '81' ), array( 7, 8 ) );
		$without                = ( new LayerColumn( $this->check, $layers ) )->page( array( 7, 8 ), array( '71', '81' ), array( 7, 8 ) );

		foreach ( array( 7 => '71', 8 => '81' ) as $part => $cell ) {
			self::assertNotSame( array( SpecImport::KEEP_LAYER, array() ), $with->asked( $cell, $part ), 'the image is checked' );
			self::assertSame( $with->asked( $cell, $part ), $without->asked( $cell, $part ), 'part ' . $part );
		}
	}
}
