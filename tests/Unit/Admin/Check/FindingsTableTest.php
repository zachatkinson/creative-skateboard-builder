<?php
/**
 * The Catalogue check's table: each finding a row of its kind, filtered by kit, slot and kind, the parts kept out
 * picked to be offered again.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Check;

use CreativeBranding\SkateboardBuilder\Admin\Check\FindingRows;
use CreativeBranding\SkateboardBuilder\Admin\Check\Findings;
use CreativeBranding\SkateboardBuilder\Admin\Check\FindingsTable;
use CreativeBranding\SkateboardBuilder\Service\CatalogueCheck;
use CreativeBranding\SkateboardBuilder\Service\CheckFinding;
use CreativeBranding\SkateboardBuilder\Service\PackFaces;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2018, D-2140). The rows' own words are FindingRows' and FindingSentence's; this is what the table makes
 * of them. Each finding is about no product here, so no product is read.
 */
#[CoversClass( FindingsTable::class )]
final class FindingsTableTest extends TestCase {

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_titles'] );
	}

	public function test_each_finding_is_a_row_of_the_kind_its_list_or_its_code_says(): void {
		$table = self::table()->toArray();
		self::assertSame(
			array(
				array( 'f0', 'disagree', 'Zed kit', 'Wheels' ),
				array( 'f1', 'assumed', 'Alpha kit', 'Deck' ),
				array( 'f2', 'out', '', '' ),
				array( 'f3', 'layer', '', '' ),
				array( 'f4', 'scene', 'Zed kit', 'Wheels' ),
				array( 'f5', 'shared', '', '' ),
				array( '0', 'kept', '', '' ),
				array( 'f7', 'pack', '', '' ),
			),
			array_map( static fn( array $row ): array => array( $row['id'], $row['kind'], $row['kit'], $row['slot'] ), $table['rows'] ),
			'a part kept out is picked by its ID, any other row by its place'
		);
		self::assertSame( array( 'id', 'part', 'sku', 'kit', 'slot', 'kind', 'says', 'link' ), array_keys( $table['rows'][0] ) );
		self::assertSame( 'The kit\'s slots', $table['rows'][0]['part'] );
		self::assertSame( 'The kit\'s Build tab', $table['rows'][1]['part'] );
	}

	public function test_the_kits_and_the_slots_found_are_the_filters_in_their_names_order(): void {
		$columns = array_column( self::table()->toArray()['columns'], null, 'id' );
		self::assertSame(
			array(
				array(
					'value' => 'Alpha kit',
					'label' => 'Alpha kit',
				),
				array(
					'value' => 'Zed kit',
					'label' => 'Zed kit',
				),
			),
			$columns['kit']['elements']
		);
		self::assertSame(
			array(
				array(
					'value' => 'Deck',
					'label' => 'Deck',
				),
				array(
					'value' => 'Wheels',
					'label' => 'Wheels',
				),
			),
			$columns['slot']['elements']
		);
		self::assertSame( array_keys( FindingsTable::kinds() ), array_column( $columns['kind']['elements'], 'value' ) );
		self::assertSame( array( 'out', 'disagree', 'assumed' ), $columns['kind']['shown'], 'what to fix is shown first' );
		self::assertSame( array( 'assumed' ), $columns['kind']['added'] ?? null, '1.8.0\'s kind, which a view kept from 1.7.0 shows too (#258, D-2172)' );
		self::assertSame( 'link', $columns['part']['link'] );
		self::assertTrue( $columns['part']['search'] );
		self::assertTrue( $columns['sku']['search'] );
		self::assertSame( array( 'Part', 'SKU', 'Kit', 'Slot', 'Kind', 'What to fix' ), array_column( self::table()->toArray()['columns'], 'label' ) );
	}

	/**
	 * The 1.10.0 audit's ALL-I-10: the view is kept under the plugin's scope of core's preferences, which the
	 * uninstaller takes out, named in full by the server, so the script keeps no copy of it.
	 */
	public function test_the_view_is_kept_under_the_plugins_scope_the_uninstaller_takes_out(): void {
		self::assertSame( Options::PREFERENCES_SCOPE . '/check', self::table()->toArray()['kept'] ?? null );
	}

	public function test_the_table_is_drawn_and_its_parts_kept_out_are_offered_again(): void {
		$table = self::table()->toArray();
		self::assertSame( 'cbuild-findings', $table['id'] );
		self::assertSame( 'What it found', $table['label'] );
		self::assertSame(
			array(
				'column' => 'part',
				'label'  => 'Fix',
				'named'  => 'Fix %s',
			),
			$table['opens']
		);
		self::assertSame(
			array(
				'title'       => 'part',
				'description' => 'sku',
			),
			$table['titled']
		);
		self::assertSame(
			array(
				'says' => array(
					'minWidth' => '16rem',
					'maxWidth' => '24rem',
				),
			),
			$table['sized']
		);
		self::assertSame(
			array(
				'title'       => 'part',
				'description' => 'says',
				'columns'     => array( 'kind' ),
			),
			$table['narrow']
		);
		self::assertSame( 'Search by name or SKU', $table['search'] );
		self::assertSame(
			array(
				'name'   => 'cbuild_parts[]',
				'submit' => FindingsTable::OFFER,
				'column' => 'kind',
				'values' => array( FindingsTable::KIND_KEPT ),
				'words'  => array(
					'label'   => 'Offer in the builder again',
					'lead'    => 'Not offered in the builder is unticked on the parts picked, or on their product, and each kit whose slots take them offers them again.',
					'count'   => 'Parts picked: %s',
					'confirm' => 'Offer them again',
					'cancel'  => 'Cancel',
				),
			),
			$table['picked']
		);
		self::assertSame( Options::PREFERENCES_SCOPE . '/check', $table['kept'] );
		self::assertSame( 50, $table['perPage'] );
		self::assertSame( 'No finding matches. Change the filters to see the others.', $table['empty'] );
	}

	public function test_each_kind_has_its_name(): void {
		self::assertSame(
			array(
				'out'      => 'Keeps a part out',
				'disagree' => 'Sources disagree',
				'assumed'  => 'Offered with a usual value assumed',
				'layer'    => 'No layer image',
				'scene'    => 'Sizes the 3D view assumes',
				'shared'   => 'Shares a card',
				'kept'     => 'Kept out on purpose',
				'pack'     => 'Plain wheel faces in 3D',
			),
			FindingsTable::kinds()
		);
	}

	/**
	 * A finding of every kind, two kits and two slots out of their names' order.
	 */
	private static function table(): \CreativeBranding\SkateboardBuilder\Admin\Form\Table {
		$GLOBALS['cbuild_test_titles'] = array( 4 => 'Alpha kit' );
		$rows                          = new FindingRows(
			array(
				3 => array(
					'name' => 'Zed kit',
					'kit'  => KitDocuments::kit(),
				),
			),
			'https://shop.test/back'
		);
		$found                         = Findings::of(
			array(
				new CheckFinding( CatalogueCheck::DISAGREE, 0, 3, 'wheels' ),
				new CheckFinding( CatalogueCheck::ASSUMED, 0, 4, 'Deck' ),
				new CheckFinding( CatalogueCheck::PRESET ),
				new CheckFinding( CatalogueCheck::LAYER_MISSING ),
				new CheckFinding( CatalogueCheck::ASSUMED, 0, 3, 'wheels', 'wheel_diameter', array( 'note' => CatalogueCheck::SCENE_ASSUMED, 'value' => '52' ) ),
				new CheckFinding( CatalogueCheck::LOOK_SHARED ),
				new CheckFinding( CatalogueCheck::NOT_OFFERED ),
				new CheckFinding( PackFaces::FALLS_BACK ),
			)
		);
		return FindingsTable::of( $found, $rows );
	}
}
