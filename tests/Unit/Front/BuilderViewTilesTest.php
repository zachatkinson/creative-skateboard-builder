<?php
/**
 * The builder's view: the preset, guide and ready build tiles.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\GuideView;
use CreativeBranding\SkateboardBuilder\Tests\Support\Answers;
use CreativeBranding\SkateboardBuilder\Tests\Support\BuilderViewFixture;
use PHPUnit\Framework\TestCase;

/**
 * Spec, The tiles: what a tile names and whether its picture is drawn from the layers.
 */
final class BuilderViewTilesTest extends TestCase {

	use BuilderViewFixture;

	/**
	 * A preset as the answer has it.
	 *
	 * @param list<array<string, string>> $problems What keeps it from the cart.
	 * @return array<string, mixed>
	 */
	private static function preset( array $problems ): array {
		return array(
			'name'     => 'Street',
			'picks'    => array( array( 'slot' => 'deck', 'part' => 101 ) ),
			'problems' => $problems,
			'total'    => array( 'text' => '$184.00' ),
		);
	}

	// Spec: Presets. A part refused is named once a slot, and a slot left without its part leaves the tile no total.
	public function test_a_preset_tile_names_each_slot_once_and_has_no_total_once_a_slot_is_left_empty(): void {
		$answer = array(
			'presets' => array(
				self::preset(
					array(
						array( 'code' => 'slot_empty', 'slot' => 'wheels' ),
						array( 'code' => 'part_sold_out', 'slot' => 'trucks', 'name' => 'Indy' ),
					)
				),
				self::preset(
					array(
						array( 'code' => 'part_sold_out', 'slot' => 'trucks', 'name' => 'Indy' ),
						array( 'code' => 'part_blocked', 'slot' => 'trucks', 'name' => 'Indy' ),
						array( 'code' => 'part_short', 'slot' => 'grip', 'name' => 'Mob' ),
					)
				),
			),
		);
		$tiles  = $this->view( $answer, SlotKey::DECK )['presets']['tiles'];
		self::assertFalse( $tiles[0]['hasTotal'], 'empty wheels leave the total short' );
		self::assertSame(
			array(
				array( 'text' => 'Truck set: Indy is sold out. Choose another part.' ),
				array( 'text' => 'Grip: the shop has fewer of Mob than a build takes. Choose another part.' ),
			),
			$tiles[1]['notes'],
			'a list, as the template iterates it and the store reads it from JSON, not a map by slot'
		);
		self::assertTrue( $tiles[1]['hasTotal'], 'a part sold out still counts' );
	}

	// D-408: a build the guide recommends shows its deck's card picture, which is the deck's layer image where it has no
	// photo (D-282). That picture is marked drawn, as the card's is, so a plugin that flags the layer image alone finds
	// it; a photo is not, and a part's classes are merged either way (D-309).
	public function test_a_guide_tile_showing_a_decks_layer_image_is_marked_drawn_and_a_photo_is_not(): void {
		$state = ( Answers::buildState( $this->kits ) )->of( self::KIT, array(), null, SlotKey::DECK );
		self::assertNotNull( $state );
		$image = array(
			'src'    => 'https://shop.test/deck.png',
			'width'  => 76,
			'height' => 300,
			'srcset' => '',
			'sizes'  => '',
		);
		$build = static fn( \CreativeBranding\SkateboardBuilder\Domain\Guide\Tier $tier, int $deck, bool $drawn ): array => array(
			'tier'  => $tier,
			'picks' => array( SlotKey::DECK => $deck ),
			'total' => '$100.00',
			'image' => $image,
			'drawn' => $drawn,
		);
		$GLOBALS['cbuild_test_filters']['cbuild_part_classes'] = static fn( array $classes, int $part ): array => 31 === $part ? array( 'is-flagged' ) : $classes;
		try {
			$guide = GuideView::guide(
				$state,
				array(),
				new BuildLink(),
				self::BASE,
				array(
					'builds' => array(
						$build( \CreativeBranding\SkateboardBuilder\Domain\Guide\Tier::Budget, 31, true ),
						$build( \CreativeBranding\SkateboardBuilder\Domain\Guide\Tier::Premium, 32, false ),
					),
				)
			);
		} finally {
			unset( $GLOBALS['cbuild_test_filters'] );
		}
		self::assertSame(
			array( 'cbuild-preset__photo cbuild-preset__photo--drawn is-flagged', 'cbuild-preset__photo' ),
			array_column( $guide['tiles'], 'photoClasses' )
		);
	}

	// F41 (#164): a shop's ready build whose picture is drawn from the parts' layers is marked drawn, as a guide's tile
	// with its deck's layer image is; one with a photo is not.
	public function test_a_ready_build_tile_drawn_from_the_layers_is_marked_drawn(): void {
		$drawn          = self::preset( array() );
		$drawn['drawn'] = true;
		$tiles          = $this->view( array( 'presets' => array( $drawn, self::preset( array() ) ) ), SlotKey::DECK )['presets']['tiles'];
		self::assertSame( array( 'cbuild-preset__photo cbuild-preset__photo--drawn', 'cbuild-preset__photo' ), array_column( $tiles, 'photoClasses' ) );
	}

	// The auditor's 1.1.0 should-fix 2: the answer lists every ready build, each saying whether it is shown, and the
	// page makes a tile for those shown alone, each opening its own place among the kit's.
	public function test_a_ready_build_the_answer_does_not_show_has_no_tile(): void {
		$answer = array(
			'presets' => array(
				array( 'at' => 0, 'shown' => false, 'name' => 'Park' ) + self::preset( array() ),
				array( 'at' => 1, 'shown' => true, 'name' => 'Street' ) + self::preset( array() ),
			),
		);
		$presets = $this->view( $answer, SlotKey::DECK )['presets'];
		self::assertSame( array( 'Start from Street' ), array_column( $presets['tiles'], 'button' ) );
		self::assertContains( array( 'name' => 'cbuild[preset]', 'value' => '1' ), $presets['tiles'][0]['fields'] );
		self::assertTrue( $presets['shown'] );

		$answer['presets'][1]['shown'] = false;
		self::assertFalse( $this->view( $answer, SlotKey::DECK )['presets']['shown'], 'none shown, no section' );
	}
}
