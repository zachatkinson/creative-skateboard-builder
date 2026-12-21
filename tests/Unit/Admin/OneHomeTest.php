<?php
/**
 * The admin's labels, configs and sentences, each with one home.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Cards;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\PositiveIds;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\PresetLegend;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\SlotLabel;
use CreativeBranding\SkateboardBuilder\Admin\ProductSearch;
use CreativeBranding\SkateboardBuilder\Admin\SlotKinds;
use CreativeBranding\SkateboardBuilder\Admin\SpecTables\ChartWords;
use CreativeBranding\SkateboardBuilder\Admin\SpecTables\DeckRangeWords;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\Codes;
use CreativeBranding\SkateboardBuilder\Service\SpecTableEditor;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.13.0 release audit's minors ADM-7, ADM-9 and ADM-14 to ADM-18 (D-3899): what the admin wrote in two or more
 * places now has one, and what it says is what it said.
 */
final class OneHomeTest extends TestCase {

	public function test_the_slot_kinds_are_named_once(): void {
		self::assertSame( array( 'Admin/SlotKinds.php' ), SourceCode::holding( "__( 'Grip tape', 'creative-skateboard-builder' )" ), 'ADM-16' );
		self::assertSame( SlotKinds::labels(), Cards::kinds(), 'ADM-7: 1.12.0\'s call answers as it did' );
		self::assertSame( 'Deck', SlotKinds::labels()['deck'] );
	}

	public function test_a_slots_label_has_its_own_class(): void {
		$shown = array( Codes::SLOTS => array( 'slots' => array( array( 'key' => 'deck', 'label' => 'Board' ), array( 'key' => 'wheels' ) ) ) );
		self::assertSame( 'Board', SlotLabel::of( $shown, 'deck' ) );
		self::assertSame( 'wheels', SlotLabel::of( $shown, 'wheels' ) );
		self::assertSame( SlotLabel::of( $shown, 'deck' ), Cards::slotLabel( $shown, 'deck' ) );
		self::assertSame( array(), SourceCode::holding( 'Cards::slotLabel(' ), 'ADM-7: this release asks SlotLabel' );
		self::assertSame( array(), SourceCode::holding( 'Cards::kinds(' ), 'ADM-7: this release asks SlotKinds' );
	}

	public function test_the_common_width_is_named_by_its_key(): void {
		self::assertStringNotContainsString( "'common_width'", SourceCode::code( 'src/Admin/BuildTab/Refusals.php' ), 'ADM-9' );
	}

	public function test_the_product_search_is_described_once(): void {
		self::assertSame( array( 'Admin/ProductSearch.php' ), SourceCode::holding( 'woocommerce_json_search_products_and_variations' ), 'ADM-14' );
		self::assertStringNotContainsString( 'woocommerce_json_search_products_and_variations', SourceCode::code( 'templates/admin/part-specs.php' ), 'ADM-14' );
		self::assertSame(
			array(
				'class'    => 'wc-product-search',
				'multiple' => true,
				'data'     => array(
					'action'      => 'woocommerce_json_search_products_and_variations',
					'placeholder' => 'Search for a product',
				),
			),
			ProductSearch::attributes( 'Search for a product', false, true )
		);
		self::assertSame(
			array(
				'class' => 'wc-product-search',
				'data'  => array(
					'action'      => 'woocommerce_json_search_products_and_variations',
					'allow_clear' => 'true',
					'placeholder' => 'None',
				),
			),
			ProductSearch::attributes( 'None', true )
		);
		self::assertSame(
			array(
				'class' => 'wc-product-search',
				'data'  => array(
					'action'      => 'woocommerce_json_search_products_and_variations',
					'placeholder' => 'One',
				),
			),
			ProductSearch::attributes( 'One' ),
			'by default, one product and no clearing'
		);
	}

	public function test_a_presets_legend_is_said_once(): void {
		self::assertSame( array( 'Admin/BuildTab/PresetLegend.php' ), SourceCode::holding( "'Preset %s'" ), 'ADM-15' );
		self::assertSame( 'Preset 2', PresetLegend::of( 1 ) );
	}

	public function test_a_crossed_deck_range_is_said_once(): void {
		self::assertSame( array( 'Admin/SpecTables/DeckRangeWords.php' ), SourceCode::holding( 'The narrowest deck is wider than the widest deck.' ), 'ADM-17' );
		self::assertSame( 'The narrowest deck is wider than the widest deck. Check the two figures on this row.', ChartWords::figure( 'Deck range', '9-8', SpecTableEditor::RANGE ) );
		self::assertSame( 'The narrowest deck is wider than the widest deck.', DeckRangeWords::crossed() );
	}

	public function test_the_packs_move_buttons_are_the_kits(): void {
		self::assertStringNotContainsString( "'Move up'", SourceCode::code( 'src/Admin/PartSpecs/PackCard.php' ), 'ADM-18' );
	}

	public function test_the_product_screen_is_checked_once(): void {
		self::assertSame( array( 'Admin/ProductScreen.php' ), array_values( array_filter( SourceCode::holding( '\'product\' === $screen->id' ), static fn( string $file ): bool => str_starts_with( $file, 'Admin/' ) ) ), 'ADM-24' );
		self::assertSame( array( 3, 7 ), PositiveIds::of( array( 0, 3, -1, '4', 7, null ) ), 'ADM-24' );
	}
}
