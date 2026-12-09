<?php
/**
 * A run's findings, sorted into the tab's lists, and each list's rows as far as the page lists them.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Check;

use CreativeBranding\SkateboardBuilder\Admin\Check\Findings;
use CreativeBranding\SkateboardBuilder\Admin\Check\PackList;
use CreativeBranding\SkateboardBuilder\Service\CatalogueCheck;
use CreativeBranding\SkateboardBuilder\Service\CheckFinding;
use CreativeBranding\SkateboardBuilder\Service\PackFaces;
use CreativeBranding\SkateboardBuilder\Service\WheelFaceFindings;
use PHPUnit\Framework\TestCase;

/**
 * C-59: Findings says each finding's list and each list's shown rows; the table and the screen derive neither again.
 */
final class FindingsTest extends TestCase {

	public function test_each_list_is_named_and_shown_as_far_as_the_page_lists_it(): void {
		$fix    = static fn( int $part ): CheckFinding => new CheckFinding( CatalogueCheck::DISAGREE, $part );
		$found  = Findings::of( array( $fix( 1 ), $fix( 2 ), new CheckFinding( CatalogueCheck::LAYER_MISSING, 3 ), $fix( 4 ), new CheckFinding( CatalogueCheck::NOT_OFFERED, 5 ), new CheckFinding( PackFaces::FALLS_BACK, 6 ) ) );
		$asked  = array();
		$listed = $found->listed(
			static function ( array $findings ) use ( &$asked ): array {
				$asked[] = array_map( static fn( CheckFinding $finding ): int => $finding->part, $findings );
				return array_map( static fn( CheckFinding $finding ): array => array( 'part' => $finding->part ), $findings );
			},
			2
		);
		self::assertSame( array( Findings::FIXES, Findings::LAYERS, Findings::SCENES, Findings::LOOKS, Findings::OUT, PackList::NAME ), array_keys( $listed ) );
		self::assertSame(
			array(
				'rows' => array( array( 'part' => 1 ), array( 'part' => 2 ) ),
				'more' => 1,
			),
			$listed[ Findings::FIXES ],
			'the first two, and how many more'
		);
		self::assertSame( 0, $listed[ Findings::LAYERS ]['more'] );
		self::assertSame( array(), $listed[ Findings::SCENES ]['rows'] );
		self::assertSame( array( array( 1, 2 ), array( 3 ), array(), array(), array( 5 ), array( 6 ) ), $asked, 'only the rows listed are made' );
		self::assertSame( array( 1, 2, 4 ), array_map( static fn( CheckFinding $finding ): int => $finding->part, $found->lists()[ Findings::FIXES ] ) );
		self::assertSame( array( 1, 2, 4, 3, 5, 6 ), array_map( static fn( CheckFinding $finding ): int => $finding->part, $found->all() ), 'in the lists\' order' );
	}

	/**
	 * The 1.7.0 mutation run on #218: each list is a list, in the order the check found it, so the table numbers its
	 * rows from the first.
	 */
	public function test_each_list_is_a_list_in_the_order_found(): void {
		$found = Findings::of(
			array(
				new CheckFinding( CatalogueCheck::DISAGREE, 1 ),
				new CheckFinding( CatalogueCheck::LAYER_MISSING, 2 ),
				new CheckFinding( CatalogueCheck::LOOK_SHARED, 3 ),
				new CheckFinding( CatalogueCheck::LAYER_MISSING, 4 ),
				new CheckFinding( CatalogueCheck::NOT_OFFERED, 5 ),
				new CheckFinding( CatalogueCheck::LOOK_SHARED, 6 ),
				new CheckFinding( CatalogueCheck::NOT_OFFERED, 7 ),
			)
		);
		self::assertSame( array( 2, 4 ), self::parts( $found->layers ) );
		self::assertSame( array( 3, 6 ), self::parts( $found->looks ) );
		self::assertSame( array( 5, 7 ), self::parts( $found->out ) );
		foreach ( $found->lists() as $name => $list ) {
			self::assertTrue( array_is_list( $list ), $name );
		}
	}

	/**
	 * F52 (D-633): a part a kit's slot offers with sizes only the 3D view assumes is one finding, naming each size it
	 * leaves out once, with what the check said of it; another part, kit or slot is another finding.
	 */
	public function test_a_parts_sizes_only_the_3d_view_assumes_are_one_finding_naming_each_size_once(): void {
		$scene = static fn( int $part, int $kit, string $slot, string $spec ): CheckFinding => new CheckFinding(
			CatalogueCheck::ASSUMED,
			$part,
			$kit,
			$slot,
			$spec,
			array(
				'note'  => CatalogueCheck::SCENE_ASSUMED,
				'value' => '52',
			)
		);
		$found = Findings::of(
			array(
				$scene( 8, 1, 'wheels', 'wheel_diameter' ),
				new CheckFinding( CatalogueCheck::DISAGREE, 9 ),
				$scene( 8, 1, 'wheels', 'wheel_width' ),
				$scene( 8, 2, 'wheels', 'wheel_diameter' ),
				$scene( 8, 1, 'wheels', 'wheel_diameter' ),
			)
		);
		self::assertTrue( array_is_list( $found->scenes ) );
		self::assertCount( 2, $found->scenes );
		self::assertInstanceOf( CheckFinding::class, $found->scenes[0] );
		self::assertSame( array( 8, 1, 'wheels', 'wheel_diameter' ), array( $found->scenes[0]->part, $found->scenes[0]->kit, $found->scenes[0]->slot, $found->scenes[0]->spec ) );
		self::assertSame(
			array(
				'note'  => CatalogueCheck::SCENE_ASSUMED,
				'value' => '52',
				'specs' => 'wheel_diameter,wheel_width',
			),
			$found->scenes[0]->values
		);
		self::assertSame( 2, $found->scenes[1]->kit );
		self::assertSame( 'wheel_diameter', $found->scenes[1]->values['specs'] );
		self::assertSame( array( 9 ), self::parts( $found->fixes ) );
	}

	public function test_each_part_kit_and_slot_is_a_finding_of_its_own_whatever_their_digits(): void {
		$scene = static fn( int $part, int $kit, string $slot ): CheckFinding => new CheckFinding( CatalogueCheck::ASSUMED, $part, $kit, $slot, 'wheel_width', array( 'note' => CatalogueCheck::SCENE_ASSUMED ) );
		$found = Findings::of( array( $scene( 1, 12, 'wheels' ), $scene( 11, 2, 'wheels' ), $scene( 3, 12, 'wheels' ), $scene( 1, 12, 'bearings' ) ) );
		self::assertSame(
			array( array( 1, 12, 'wheels' ), array( 11, 2, 'wheels' ), array( 3, 12, 'wheels' ), array( 1, 12, 'bearings' ) ),
			array_map( static fn( CheckFinding $finding ): array => array( $finding->part, $finding->kit, $finding->slot ), $found->scenes )
		);
	}

	/**
	 * The parts of findings, in order.
	 *
	 * @param list<CheckFinding> $findings The findings.
	 * @return list<int>
	 */
	private static function parts( array $findings ): array {
		return array_map( static fn( CheckFinding $finding ): int => $finding->part, $findings );
	}

	/**
	 * CI's Infection at 351b76ea left four mutants alive at `Findings.php:175`, each `+` in `others()` made a `-`: no
	 * test had a finding in every list that is not a fix.
	 */
	public function test_others_counts_every_list_but_the_fixes(): void {
		$found = Findings::of(
			array(
				new CheckFinding( CatalogueCheck::DISAGREE, 1 ),
				new CheckFinding( CatalogueCheck::LAYER_MISSING, 2 ),
				new CheckFinding( CatalogueCheck::ASSUMED, 3, 1, 'wheels', 'wheel_diameter', array( 'note' => CatalogueCheck::SCENE_ASSUMED, 'value' => '52' ) ),
				new CheckFinding( CatalogueCheck::LOOK_SHARED, 4 ),
				new CheckFinding( CatalogueCheck::NOT_OFFERED, 5 ),
				new CheckFinding( WheelFaceFindings::REFUSED, 7 ),
				new CheckFinding( PackFaces::FALLS_BACK, 6 ),
			)
		);
		self::assertSame( array( 1, 1, 1, 1, 2 ), array( count( $found->layers ), count( $found->scenes ), count( $found->looks ), count( $found->out ), count( $found->packs ) ), 'one finding in each list, and the wheel with the packs' );
		self::assertSame( array( 7, 6 ), array_map( static fn( CheckFinding $finding ): int => $finding->part, $found->packs ), 'in the order found (#266, D-2197)' );
		self::assertSame( 6, $found->others() );
		self::assertSame( array( 1 ), array_map( static fn( CheckFinding $finding ): int => $finding->part, $found->fixes ), 'a wheel with a plain face is no fix' );
	}

	public function test_the_table_and_the_screen_derive_no_list_again(): void {
		$table = (string) file_get_contents( __DIR__ . '/../../../../src/Admin/Check/FindingsTable.php' );
		foreach ( array( 'isSceneOnly', 'LAYER_MISSING', 'LOOK_SHARED', 'NOT_OFFERED' ) as $partition ) {
			self::assertStringNotContainsString( $partition, $table, 'the table names each finding\'s kind by its list' );
		}
		$screen = (string) file_get_contents( __DIR__ . '/../../../../src/Admin/CheckScreen.php' );
		self::assertSame( 1, substr_count( $screen, '$found->listed(' ), 'the screen asks once' );
		self::assertStringNotContainsString( 'array_slice(', $screen );
	}

	/**
	 * TEST-1 (D-2140): the parts with no layer image are counted once each, however many kits' slots they are missing in.
	 */
	public function test_the_parts_with_no_layer_image_are_counted_once_each(): void {
		$found = Findings::of(
			array(
				new CheckFinding( CatalogueCheck::LAYER_MISSING, 2, 1, 'deck' ),
				new CheckFinding( CatalogueCheck::LAYER_MISSING, 2, 4, 'deck' ),
				new CheckFinding( CatalogueCheck::LAYER_MISSING, 3, 1, 'grip' ),
				new CheckFinding( CatalogueCheck::DISAGREE, 5 ),
			)
		);
		self::assertSame( 2, $found->unlaid() );
	}
}
