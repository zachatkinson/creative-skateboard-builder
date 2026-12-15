<?php
/**
 * The Catalogue check's finding on a mixed pack whose faces fall back.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Admin\Check\FindingSentence;
use CreativeBranding\SkateboardBuilder\Service\CatalogueCheck;
use CreativeBranding\SkateboardBuilder\Service\CheckFinding;
use CreativeBranding\SkateboardBuilder\Service\PackFaces;
use CreativeBranding\SkateboardBuilder\Service\ThingsToFix;
use CreativeBranding\SkateboardBuilder\Support\PackMeta;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\LayerFiles;

/**
 * M18's L2-3: the Catalogue check lists a pack whose faces fall back, as the 3D view reads it, apart from the things
 * to fix (D-1903, D-2010).
 */
final class WheelPackCheckTest extends IntegrationTestCase {

	use \CreativeBranding\SkateboardBuilder\Tests\Support\RunsTheCheck;

	use \CreativeBranding\SkateboardBuilder\Tests\Support\MakesWheelPacks;
	use \CreativeBranding\SkateboardBuilder\Tests\Support\RunsTheCheck;

	// D-1903, and D-2010: the check asks the 3D view's own reading of each pack, so a list with one wheel drafted or
	// deleted, a listed wheel whose photo gives no face, and a tick with fewer than four gallery photos all fall back
	// as the view draws them; four listed wheels with faces, four gallery photos or a photo the split reads don't.
	public function test_the_catalogue_check_lists_a_pack_whose_faces_fall_back_apart_and_not_as_a_fix(): void {
		$faced = array();
		foreach ( array( 'Red', 'Blue', 'Green' ) as $name ) {
			$faced[ $name ] = self::product( $name . ' wheel' );
			$faced[ $name ]->set_image_id( LayerFiles::wheel() );
			$faced[ $name ]->save();
		}
		$plain   = self::product( 'Wheel with no photo' );
		$gone    = self::product( 'Gone wheel', '', 'draft' );
		$deleted = self::product( 'Deleted wheel' );
		$packs   = array();
		foreach ( array( 'Listed', 'One photo', 'Ticked', 'Plain', 'One drafted', 'One deleted', 'Two photos', 'Four photos', 'Faceless', 'Split' ) as $name ) {
			$packs[ $name ] = self::product( $name . ' pack' );
		}
		$wheels = array_map( static fn( \WC_Product $wheel ): int => $wheel->get_id(), $faced );
		// The ticked pack is a part of the kit's wheels slot too, so its finding names the kit and the slot (D-2066).
		$kit   = self::kit( array( ...array_values( $wheels ), $plain->get_id(), $gone->get_id(), $deleted->get_id(), $packs['Ticked']->get_id() ) );
		$store = static function ( \WC_Product $pack, array $wheels, bool $mixed, array $gallery = array(), int $photo = 0 ): void {
			$pack->update_meta_data(
				PackMeta::KEY,
				array(
					'wheels' => $wheels,
					'mixed'  => $mixed,
				)
			);
			$pack->set_gallery_image_ids( $gallery );
			$pack->set_image_id( $photo );
			$pack->save();
		};
		$store( $packs['Listed'], array( $wheels['Red'] ), false );
		$store( $packs['One photo'], array(), true, array( LayerFiles::wheel() ) );
		$store( $packs['Ticked'], array(), true );
		$store( $packs['Plain'], array( $gone->get_id() ), false );
		$store( $packs['One drafted'], array( ...array_values( $wheels ), $gone->get_id() ), false );
		$store( $packs['One deleted'], array( ...array_values( $wheels ), $deleted->get_id() ), false );
		$store( $packs['Two photos'], array(), true, array( LayerFiles::wheel(), LayerFiles::wheel() ) );
		$store( $packs['Four photos'], array(), true, array( LayerFiles::wheel(), LayerFiles::wheel(), LayerFiles::wheel(), LayerFiles::wheel() ) );
		$store( $packs['Faceless'], array( $wheels['Red'], $plain->get_id() ), false );
		$store( $packs['Split'], array(), true, array(), LayerFiles::wheels( array( array( 200, 30, 40 ), array( 30, 80, 200 ), array( 40, 160, 60 ), array( 230, 200, 30 ) ), 2, 2 ) );
		$deleted->delete( true );
		$listed = $packs['Listed'];
		$ticked = $packs['Ticked'];

		$found = array_values( array_filter( $this->service( CatalogueCheck::class )->run(), static fn( CheckFinding $finding ): bool => PackFaces::FALLS_BACK === $finding->code ) );
		$falls = array( 'One photo', 'Ticked', 'Plain', 'One drafted', 'One deleted', 'Two photos', 'Faceless' );
		self::assertSame( array_map( static fn( string $name ): int => $packs[ $name ]->get_id(), $falls ), array_map( static fn( CheckFinding $finding ): int => $finding->part, $found ), 'each that the 3D view draws plain, and none it draws with faces' );
		self::assertNotContains( $listed->get_id(), array_map( static fn( CheckFinding $finding ): int => $finding->part, $found ) );
		$where = array_map( static fn( CheckFinding $finding ): array => array( $finding->kit, $finding->slot ), $found );
		self::assertSame( array( $kit, 'wheels' ), $where[ array_search( 'Ticked', $falls, true ) ], 'the kit and the slot that offer the pack, as its other findings name them' );
		self::assertSame( array( 0, '' ), $where[ array_search( 'Plain', $falls, true ) ], 'none where no kit offers it' );
		self::assertSame( array(), ThingsToFix::among( $found ), 'not a thing to fix' );
		self::assertStringStartsWith( 'The 3D view finds no face for each wheel in the wheels it lists, its gallery or its own photo', FindingSentence::of( $found[0] ) );

		$page = $this->checkedPage();
		self::assertStringContainsString( '<h2 id="cbuild-packs">Plain wheel faces in 3D</h2>', $page );
		self::assertStringContainsString( 'post=' . $ticked->get_id() . '&#038;action=edit#cbuild-spec-pack-wheels">Ticked pack</a>', $page, 'a link to the pack\'s field' );
	}
}
