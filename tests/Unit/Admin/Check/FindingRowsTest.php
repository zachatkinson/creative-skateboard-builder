<?php
/**
 * A finding about no product as the Catalogue check's row: its kit, where to fix it, and its sentence.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Check;

use CreativeBranding\SkateboardBuilder\Admin\Check\FindingRows;
use CreativeBranding\SkateboardBuilder\Admin\Check\FindingSentence;
use CreativeBranding\SkateboardBuilder\Service\CatalogueCheck;
use CreativeBranding\SkateboardBuilder\Service\CheckFinding;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2018, D-2140). A finding about a product is named and linked from the product itself, through
 * WooCommerce's CRUD (about(), left out of Infection; FindingPlace places it from 1.9.0), which CheckFindingsTest proves in wp-env.
 */
#[CoversClass( FindingRows::class )]
final class FindingRowsTest extends TestCase {

	private FindingRows $rows;

	protected function setUp(): void {
		$GLOBALS['cbuild_test_titles'] = array( 4 => 'Alpha kit' );
		$this->rows                    = new FindingRows(
			array(
				3 => array(
					'name' => 'Street kit',
					'kit'  => KitDocuments::kit(),
				),
			),
			'https://shop.test/back'
		);
	}

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_titles'], $GLOBALS['cbuild_test_gone_posts'] );
	}

	// The release audit's ALL-A-6 (D-3025): the page asks for a finding's row twice, and it is built once.
	public function test_a_findings_row_is_built_once(): void {
		$finding = new CheckFinding( CatalogueCheck::KIT_UNREAD, 0, 4 );
		$first   = $this->rows->of( array( $finding ) );
		self::assertSame( 'Alpha kit', $first[0]['kit'] );
		$GLOBALS['cbuild_test_titles'] = array( 4 => 'Named since' );
		self::assertSame( $first, $this->rows->of( array( $finding ) ), 'the row as it was built' );
		self::assertSame( 'Named since', $this->rows->of( array( new CheckFinding( CatalogueCheck::KIT_UNREAD, 0, 4 ) ) )[0]['kit'], 'another finding is its own row' );
		self::assertSame( 'Alpha kit', $this->rows->of( array( $finding ) )[0]['kit'] );
	}

	public function test_a_broken_preset_leads_to_the_kits_presets_unless_its_part_is_sold_out(): void {
		$broken = new CheckFinding( CatalogueCheck::PRESET, 0, 3 );
		$sold   = new CheckFinding( CatalogueCheck::PRESET, 0, 3, '', '', array( 'problem' => 'part_sold_out' ) );
		[ $first, $second ] = $this->rows->of( array( $broken, $sold ) );
		self::assertSame(
			array(
				'kit'   => 'Street kit',
				'about' => 'The kit\'s presets',
				'name'  => 'The kit\'s presets',
				'sku'   => '',
				'link'  => 'https://shop.test/wp-admin/post.php?post=3&action=edit#cbuild-kit-presets',
				'says'  => FindingSentence::of( $broken ),
				'part'  => 0,
			),
			$first
		);
		self::assertSame( array( 'The kit\'s slots', 'https://shop.test/wp-admin/post.php?post=3&action=edit#cbuild-kit-slots' ), array( $second['about'], $second['link'] ), 'the words name where the link leads (ALL-K2-2)' );
		self::assertSame( '', $this->rows->of( array( new CheckFinding( CatalogueCheck::PRESET ) ) )[0]['sku'] );
	}

	public function test_background_work_that_failed_leads_to_where_it_is_started_again(): void {
		$links = array_column(
			$this->rows->of( array( new CheckFinding( CatalogueCheck::REINDEX_FAILED ), new CheckFinding( CatalogueCheck::IMPORT_FAILED ), new CheckFinding( CatalogueCheck::PRESET ) ) ),
			'link',
			null
		);
		self::assertSame(
			array(
				'https://shop.test/back#cbuild-reindex',
				'https://shop.test/wp-admin/admin.php?page=cbuild&tab=import',
				'https://shop.test/wp-admin/admin.php?page=wc-status&tab=action-scheduler&status=failed',
			),
			$links
		);
		$row = $this->rows->of( array( new CheckFinding( CatalogueCheck::REINDEX_FAILED ) ) )[0];
		self::assertSame( array( '', 'Background work', 'Background work' ), array( $row['kit'], $row['about'], $row['name'] ) );
	}

	public function test_a_kit_the_check_has_no_name_for_is_named_by_its_title_and_leads_to_its_build_tab(): void {
		$finding = new CheckFinding( CatalogueCheck::DISAGREE, 0, 4, 'deck' );
		self::assertSame(
			array(
				'kit'   => 'Alpha kit',
				'about' => 'The kit\'s Build tab',
				'name'  => 'The kit\'s Build tab',
				'sku'   => '',
				'link'  => 'https://shop.test/wp-admin/post.php?post=4&action=edit#cbuild_build',
				'says'  => FindingSentence::of( $finding, 'deck' ),
				'part'  => 0,
			),
			$this->rows->of( array( $finding ) )[0]
		);
	}

	public function test_a_kit_that_does_not_read_is_named_in_plain_text_as_one_that_does(): void {
		$GLOBALS['cbuild_test_titles'][5] = 'Tom&#8217;s &amp; <em>Co</em>';
		self::assertSame( 'Tom’s & Co', $this->rows->of( array( new CheckFinding( CatalogueCheck::DISAGREE, 0, 5, 'deck' ) ) )[0]['kit'] );
	}

	public function test_a_slot_is_named_by_its_kits_label_or_else_by_its_key(): void {
		self::assertSame( 'Deck', $this->rows->slot( new CheckFinding( 'x', 0, 3, 'deck' ) ) );
		self::assertSame( 'tail', $this->rows->slot( new CheckFinding( 'x', 0, 3, 'tail' ) ), 'a slot the kit has not' );
		self::assertSame( 'deck', $this->rows->slot( new CheckFinding( 'x', 0, 9, 'deck' ) ), 'a kit the check has not' );
		self::assertSame( '', $this->rows->slot( new CheckFinding( 'x', 0, 3 ) ) );
		$finding = new CheckFinding( CatalogueCheck::DISAGREE, 0, 3, 'deck' );
		self::assertSame( FindingSentence::of( $finding, 'Deck' ), $this->rows->of( array( $finding ) )[0]['says'], 'said with the slot\'s label' );
	}

	public function test_a_kit_that_is_gone_leads_to_no_page(): void {
		$GLOBALS['cbuild_test_gone_posts'] = array( 4 );
		$row                               = $this->rows->of( array( new CheckFinding( CatalogueCheck::PRESET, 0, 4 ) ) )[0];
		self::assertSame( '#cbuild_build', $row['link'], 'no presets link with no address' );
	}
}
