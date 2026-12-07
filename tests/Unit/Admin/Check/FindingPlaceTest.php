<?php
/**
 * Where the Catalogue check sends a finding to be put right, from plain values.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Check;

use CreativeBranding\SkateboardBuilder\Admin\Check\FindingPlace;
use CreativeBranding\SkateboardBuilder\Admin\ImportScreen;
use CreativeBranding\SkateboardBuilder\Domain\Spec\StoredSpecs;
use CreativeBranding\SkateboardBuilder\Port\PartsKeptOut;
use CreativeBranding\SkateboardBuilder\Service\CatalogueCheck;
use CreativeBranding\SkateboardBuilder\Service\CheckFinding;
use CreativeBranding\SkateboardBuilder\Service\PackFaces;
use CreativeBranding\SkateboardBuilder\Service\WheelFaceFindings;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2141): what FindingRows asks once it has read the part through WooCommerce's CRUD.
 */
#[CoversClass( FindingPlace::class )]
final class FindingPlaceTest extends TestCase {

	public function test_a_part_is_named_with_its_sku_in_brackets_where_it_has_one(): void {
		self::assertSame(
			array(
				'about' => 'Street deck (DK-1)',
				'name'  => 'Street deck',
				'sku'   => 'DK-1',
				'link'  => 'https://shop.test/edit#x',
			),
			FindingPlace::named( 'Street deck', 'DK-1', 'https://shop.test/edit#x' )
		);
		self::assertSame( 'Street deck', FindingPlace::named( 'Street deck', '', '' )['about'] );
	}

	/**
	 * Each finding about a product that edits itself, and the anchor that fixes it.
	 *
	 * @return array<string, array{CheckFinding, string}>
	 */
	public static function anchors(): array {
		return array(
			'a broken preset, on the stock'      => array( new CheckFinding( CatalogueCheck::PRESET, 9 ), '#cbuild_stock' ),
			'no layer image'                     => array( new CheckFinding( CatalogueCheck::LAYER_MISSING, 9, 0, '', 'width' ), '#cbuild-spec-layer' ),
			'not offered'                        => array( new CheckFinding( CatalogueCheck::NOT_OFFERED, 9, 0, '', 'width' ), '#cbuild-spec-not-offered' ),
			'a pack with plain faces'            => array( new CheckFinding( PackFaces::FALLS_BACK, 9, 0, '', 'width' ), '#cbuild-spec-pack-wheels' ),
			'a wheel whose photo gives no face'  => array( new CheckFinding( WheelFaceFindings::REFUSED, 9, 0, '', 'width' ), '#postimagediv' ),
			'a chart gone'                       => array( new CheckFinding( 'part_out', 9, 0, '', 'width', array( 'reason' => StoredSpecs::TABLE_MISSING ) ), '#cbuild-spec-chart' ),
			'a size the chart lacks'             => array( new CheckFinding( 'part_out', 9, 0, '', 'width', array( 'reason' => StoredSpecs::SIZE_MISSING ) ), '#cbuild-spec-chart' ),
			'a spec, by its field'               => array( new CheckFinding( 'part_out', 9, 0, '', 'wheel_size', array( 'reason' => 'other' ) ), '#cbuild-spec-wheel-size' ),
			'nothing more said'                  => array( new CheckFinding( 'part_out', 9 ), '#cbuild_part_specs' ),
			'kept out by its own product, as is' => array( new CheckFinding( CatalogueCheck::NOT_OFFERED, 9, 0, '', '', array( 'from' => PartsKeptOut::PRODUCT ) ), '#cbuild-spec-not-offered' ),
		);
	}

	#[DataProvider( 'anchors' )]
	public function test_a_finding_about_a_product_leads_to_the_field_that_fixes_it( CheckFinding $finding, string $anchor ): void {
		self::assertSame( $anchor, FindingPlace::anchor( $finding, 9, 9 ) );
	}

	public function test_a_variation_is_reached_by_its_row_unless_its_products_box_keeps_it_out(): void {
		self::assertSame( '#cbuild_variation_12', FindingPlace::anchor( new CheckFinding( CatalogueCheck::LAYER_MISSING, 12 ), 9, 12 ) );
		self::assertSame(
			'#cbuild-spec-not-offered',
			FindingPlace::anchor( new CheckFinding( CatalogueCheck::NOT_OFFERED, 12, 0, '', '', array( 'from' => PartsKeptOut::PRODUCT ) ), 9, 12 )
		);
	}

	public function test_variations_that_share_a_card_lead_to_the_first_of_them(): void {
		self::assertSame( '#cbuild_variation_14', FindingPlace::anchor( new CheckFinding( CatalogueCheck::LOOK_SHARED, 12, 0, '', '', array( 'parts' => '14, 15' ) ), 9, 12 ) );
		self::assertSame( '#cbuild_part_specs', FindingPlace::anchor( new CheckFinding( CatalogueCheck::LOOK_SHARED, 12, 0, '', '', array( 'parts' => '' ) ), 9, 12 ) );
		self::assertSame( '#cbuild_part_specs', FindingPlace::anchor( new CheckFinding( CatalogueCheck::LOOK_SHARED, 12 ), 9, 12 ) );
		self::assertSame( '#cbuild_part_specs', FindingPlace::anchor( new CheckFinding( CatalogueCheck::LOOK_SHARED, 12, 0, '', '', array( 'parts' => 'x, 15' ) ), 9, 12 ) );
	}

	public function test_a_finding_with_no_product_that_reads_names_what_it_is_about(): void {
		self::assertSame(
			array(
				'about' => 'Product 31',
				'name'  => '',
				'sku'   => '',
				'link'  => '',
			),
			FindingPlace::unread( new CheckFinding( 'part_out', 31, 3 ), 'https://shop.test/kit', 'https://shop.test/back' )
		);
		self::assertSame(
			array(
				'about' => 'The kit\'s slots',
				'name'  => '',
				'sku'   => '',
				'link'  => 'https://shop.test/kit#cbuild-kit-slots',
			),
			FindingPlace::unread( new CheckFinding( 'slot_empty', 0, 3 ), 'https://shop.test/kit', 'https://shop.test/back' )
		);
	}

	public function test_failed_background_work_leads_to_where_it_is_started_again(): void {
		$back = 'https://shop.test/back';
		self::assertSame(
			array(
				'about' => 'Background work',
				'name'  => '',
				'sku'   => '',
				'link'  => $back . '#cbuild-reindex',
			),
			FindingPlace::unread( new CheckFinding( CatalogueCheck::REINDEX_FAILED ), '', $back )
		);
		self::assertSame( ImportScreen::url(), FindingPlace::unread( new CheckFinding( CatalogueCheck::IMPORT_FAILED ), '', $back )['link'] );
		self::assertSame(
			admin_url( 'admin.php?page=wc-status&tab=action-scheduler&status=failed' ),
			FindingPlace::unread( new CheckFinding( 'job_failed' ), '', $back )['link']
		);
	}
}
