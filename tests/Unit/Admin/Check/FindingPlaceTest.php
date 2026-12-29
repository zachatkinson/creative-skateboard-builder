<?php
/**
 * Where the Catalogue check sends a finding to be put right, from plain values.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Check;

use CreativeBranding\SkateboardBuilder\Admin\Check\FindingPlace;
use CreativeBranding\SkateboardBuilder\Admin\Check\ReindexButton;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\Codes;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Cards;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\PanelPlaces;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\StockPlace;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\PackForm;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\Inputs;
use CreativeBranding\SkateboardBuilder\Admin\ImportScreen;
use CreativeBranding\SkateboardBuilder\Domain\Spec\StoredSpecs;
use CreativeBranding\SkateboardBuilder\Port\PartsKeptOut;
use CreativeBranding\SkateboardBuilder\Service\CatalogueCheck;
use CreativeBranding\SkateboardBuilder\Service\CheckFinding;
use CreativeBranding\SkateboardBuilder\Service\PackFaces;
use CreativeBranding\SkateboardBuilder\Service\SpecWriter;
use CreativeBranding\SkateboardBuilder\Service\WheelFaceFindings;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2141): what FindingRows asks once it has read the part through WooCommerce's CRUD.
 */
#[CoversClass( FindingPlace::class )]
final class FindingPlaceTest extends TestCase {

	// The 1.11.0 audit's ALL-A-10 (D-3318): the name and its SKU are joined by a translatable pattern, as a language may
	// order them or space the brackets otherwise.
	public function test_the_name_and_its_sku_are_joined_as_the_language_writes_them(): void {
		$GLOBALS['cbuild_test_translated'] = array( 'a part\'s name and its SKU' => array( '%1$s (%2$s)' => "%1\$s\u{a0}(%2\$s)" ) );
		try {
			self::assertSame( "Deck\u{a0}(DK-1)", FindingPlace::named( 'Deck', 'DK-1', '' )['about'] );
		} finally {
			unset( $GLOBALS['cbuild_test_translated'] );
		}
	}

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
				'link'  => $back . '#' . ReindexButton::ID,
			),
			FindingPlace::unread( new CheckFinding( CatalogueCheck::REINDEX_FAILED ), '', $back )
		);
		self::assertSame( ImportScreen::url(), FindingPlace::unread( new CheckFinding( CatalogueCheck::IMPORT_FAILED ), '', $back )['link'] );
		self::assertSame(
			admin_url( 'admin.php?page=wc-status&tab=action-scheduler&status=failed' ),
			FindingPlace::unread( new CheckFinding( 'job_failed' ), '', $back )['link']
		);
	}

	/**
	 * The 1.9.0 release audit's COH-B-10 (D-2345): each anchor is the place the screen draws, by the producer's own
	 * name for it, so the two cannot drift; the literals above pin what the browser reads.
	 */
	public function test_each_anchor_is_the_place_its_screen_draws(): void {
		$inputs = Inputs::product();
		self::assertSame( '#' . $inputs->id( 'layer' ), FindingPlace::anchor( new CheckFinding( CatalogueCheck::LAYER_MISSING, 9 ), 9, 9 ) );
		self::assertSame( '#' . $inputs->id( 'not_offered' ), FindingPlace::anchor( new CheckFinding( CatalogueCheck::NOT_OFFERED, 9 ), 9, 9 ) );
		self::assertSame( '#' . $inputs->id( PackForm::WHEELS ), FindingPlace::anchor( new CheckFinding( PackFaces::FALLS_BACK, 9 ), 9, 9 ) );
		self::assertSame( '#' . $inputs->id( SpecWriter::TABLE ), FindingPlace::anchor( new CheckFinding( 'part_out', 9, 0, '', 'width', array( 'reason' => StoredSpecs::TABLE_MISSING ) ), 9, 9 ) );
		self::assertSame( '#' . $inputs->id( 'wheel_size' ), FindingPlace::anchor( new CheckFinding( 'part_out', 9, 0, '', 'wheel_size' ), 9, 9 ) );
		self::assertSame( '#' . PanelPlaces::PANEL, FindingPlace::anchor( new CheckFinding( 'part_out', 9 ), 9, 9 ) );
		self::assertSame( '#' . PanelPlaces::variation( 12 ), FindingPlace::anchor( new CheckFinding( CatalogueCheck::LAYER_MISSING, 12 ), 9, 12 ) );
		self::assertSame( '#' . Cards::IDS . '-' . Codes::SLOTS, FindingPlace::unread( new CheckFinding( 'slot_empty', 0, 5 ), '', '' )['link'] );

		$root = dirname( __DIR__, 4 );
		self::assertStringContainsString( "PANEL = '" . PanelPlaces::PANEL . "'", (string) file_get_contents( $root . '/assets/src/admin/part-kit.ts' ) );
		self::assertStringContainsString( '#' . PanelPlaces::VARIATION . '(', (string) file_get_contents( $root . '/assets/src/admin/part-link.ts' ) );
		foreach ( array( 'PartSpecsPanel.php', 'PartSpecs/RefusalNotice.php', 'Check/FindingPlace.php', 'Check/FindingRows.php' ) as $file ) {
			$code = (string) file_get_contents( $root . '/src/Admin/' . $file );
			foreach ( array( "'cbuild_part_specs'", "'cbuild_variation_'", "'#cbuild_variation_'", "'#cbuild-kit-", "'#cbuild_build'", "'#cbuild-spec-" ) as $copy ) {
				self::assertStringNotContainsString( $copy, $code, $file . ' writes ' . $copy );
			}
		}
		// The 1.11.0 audit's ALL-A-4 (D-3314): the panel's template prints the ID it is opened by from its home too.
		self::assertStringNotContainsString( 'id="' . PanelPlaces::PANEL . '"', (string) file_get_contents( $root . '/templates/admin/part-specs.php' ), 'the template writes the panel\'s ID' );
		// Its stock half, ALL-H-3 (D-3501): the stock's anchor has one home in PHP, which the screen's script is held to.
		foreach ( array( 'PartSpecsPanel.php', 'PartSpecs/RefusalNotice.php', 'Check/FindingPlace.php', 'Check/FindingRows.php' ) as $file ) {
			self::assertStringNotContainsString( "'#cbuild_stock'", (string) file_get_contents( $root . '/src/Admin/' . $file ), $file . ' writes the stock\'s anchor' );
		}
		self::assertSame( '#' . StockPlace::ANCHOR, FindingPlace::anchor( new CheckFinding( CatalogueCheck::PRESET, 9 ), 9, 9 ) );
		self::assertStringContainsString( "STOCK = '" . StockPlace::ANCHOR . "'", (string) file_get_contents( $root . '/assets/src/admin/part-link.ts' ) );
	}

	// The 1.14.0 audit's ADM-210: the reindex button's id is written once, which the template and the link read.
	public function test_the_reindex_buttons_id_is_written_once(): void {
		self::assertSame( 'cbuild-reindex', ReindexButton::ID );
		$found = array();
		foreach ( array_merge( SourceCode::files(), SourceCode::files( 'templates' ) ) as $file ) {
			if ( str_contains( SourceCode::code( $file ), 'cbuild-reindex' ) ) {
				$found[] = $file;
			}
		}
		self::assertSame( array( 'src/Admin/Check/ReindexButton.php' ), $found );
	}

	// The 1.14.0 audit's ADM-610: Part specs' script reaches a field the Catalogue check's link names by the pattern in
	// part-link.ts, which reads the panel's prefix, Inputs' `cbuild-spec`. Each field anchor here is one it reaches.
	public function test_each_fields_anchor_is_one_the_panels_script_reaches(): void {
		$script = SourceCode::code( 'assets/src/admin/part-link.ts' );
		self::assertSame( 1, preg_match( '#hash\.match\( /(\^\#\(cbuild-spec-[^/]+)/ \)#', $script, $found ), 'part-link.ts reads the prefix' );
		$pattern = '/' . $found[1] . '/';
		self::assertStringStartsWith( 'cbuild-spec-', Inputs::product()->id( 'deck_width' ) );
		foreach ( self::anchors() as $name => [ , $anchor ] ) {
			if ( str_starts_with( $anchor, '#cbuild-spec-' ) ) {
				self::assertSame( 1, preg_match( $pattern, $anchor ), $name );
			}
		}
	}
}
