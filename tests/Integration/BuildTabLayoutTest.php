<?php
/**
 * The picture and layout sections of the kit's Build tab.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\BuildTabCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\KitFactory;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab;

/**
 * Spec, The picture and Layout: the layer order, where the trucks sit and the wheelbase's range, the stage's side,
 * the board's size, the search, and the builder page that holds the kit's block.
 *
 * Through the tab, {@see BuildTab}; from BuildTabTest, split by job (D-3466).
 */
final class BuildTabLayoutTest extends BuildTabCase {

	/**
	 * The layer a slot's select has chosen in the tab, or null where the tab has no such select.
	 *
	 * @param string $panel The tab.
	 * @param string $slot  The slot's key.
	 */
	private static function layer( string $panel, string $slot ): ?string {
		if ( 1 !== preg_match( '#<select[^>]*name="cbuild_kit\[picture\]\[layers\]\[' . $slot . '\]".*?</select>#s', $panel, $select ) ) {
			return null;
		}
		return 1 === preg_match( '#<option value="(\d+)"\s+selected=\'selected\'>#', $select[0], $chosen ) ? $chosen[1] : '';
	}

	/**
	 * Spec, Admin, Milestone 7: "On the kit's Build tab, a Picture section sets the slots' layer order and any anchor
	 * the kit needs to move." D-192.
	 */
	public function test_the_picture_section_sets_the_layer_order_and_where_the_trucks_sit_on_a_deck_with_no_wheelbase(): void {
		$this->signedInAs( 'shop_manager' );
		$kit   = KitFactory::kit();
		$panel = $this->panel( $kit );
		self::assertStringContainsString( 'id="cbuild-kit-picture"', $panel );
		// Cowork's M7 review, M5: no group is announced without a name. One with no legend is a plain box.
		self::assertMatchesRegularExpression( '#<div id="cbuild-kit-picture-fields" class="cbuild-kit-group">#', $panel );
		preg_match_all( '#<fieldset[^>]*>\s*(<\w+)#', $panel, $opened );
		self::assertNotSame( array(), $opened[1] );
		self::assertSame( array( '<legend' ), array_values( array_unique( $opened[1] ) ), 'each fieldset opens with its legend' );
		self::assertSame(
			array( '1', '2', '3', '4', null, null, null ),
			array_map( static fn( string $slot ): ?string => self::layer( $panel, $slot ), array( 'deck', 'grip', 'trucks', 'wheels', 'risers', 'bearings', 'hardware' ) ),
			'a kit saved before 0.7.0: the usual order, and a layer only for the slots the picture draws'
		);
		self::assertStringContainsString( '<option value="1"  selected=\'selected\'>1, the bottom</option>', $panel );
		self::assertMatchesRegularExpression( '#<label for="cbuild-kit-picture-wheelbase">Wheelbase where a deck gives none \(in\)</label>\s*<input[^>]*name="cbuild_kit\[picture\]\[wheelbase\]"\s+value=""#s', $panel );

		$sent                    = self::form();
		$sent['picture']['layers'] = array(
			'deck'   => '2',
			'grip'   => '1',
			'trucks' => '3',
			'wheels' => '3',
		);
		$sent['picture']['wheelbase'] = '14 1/4';
		$this->send( $kit, $sent );
		self::assertSame( array(), self::notices() );
		self::assertSame(
			array(
				'schema_version' => 1,
				'order'          => array( 'grip', 'deck', 'trucks', 'wheels' ),
				'wheelbase'      => '14.25',
			),
			self::stored( $kit->get_id() )[ Options::META_KIT_PICTURE ],
			'equal layers keep the order sent; a fraction is written as a decimal'
		);
		$panel = $this->panel( $kit );
		self::assertSame( array( '2', '1' ), array( self::layer( $panel, 'deck' ), self::layer( $panel, 'grip' ) ) );
		self::assertLessThan( strpos( $panel, '[layers][deck]' ), strpos( $panel, '[layers][grip]' ), 'drawn in the order in force' );
		self::assertMatchesRegularExpression( '#name="cbuild_kit\[picture\]\[wheelbase\]"\s+value="14.25"#', $panel );
		$read = $this->service( \CreativeBranding\SkateboardBuilder\Port\Kits::class )->kit( $kit->get_id() );
		self::assertSame( array( 'grip', 'deck', 'trucks', 'wheels' ), $read?->picture->order, 'the kit the builder reads' );
		self::assertSame( 142500, $read?->picture->wheelbase?->tenThousandths );
	}

	// Spec (configurator): Settings (D-255): the Build tab's Layout section, kept in `_cbuild_layout`.
	public function test_the_layout_section_sets_the_stage_side_the_board_size_and_the_search(): void {
		$this->signedInAs( 'shop_manager' );
		$kit   = KitFactory::kit();
		$panel = $this->panel( $kit );
		self::assertStringContainsString( 'id="cbuild-kit-layout"', $panel );
		foreach ( array( 'stage_side' => 'left', 'board_size' => 'large', 'search' => 'creative_search', 'motion' => 'playful' ) as $key => $default ) {
			self::assertMatchesRegularExpression( '#name="cbuild_kit\[layout\]\[' . $key . '\]".*?<option value="' . $default . '"\s+selected#s', $panel, $key . ': a kit saved before 1.0.0 shows the default' );
		}

		$sent           = self::form();
		$sent['layout'] = array(
			'stage_side'   => 'right',
			'board_size'   => 'balanced',
			'search'       => 'own',
			'motion'       => 'subtle',
			'show_presets' => '1',
		);
		$this->send( $kit, $sent );
		self::assertSame( array(), self::notices() );
		self::assertSame( array( 'schema_version' => 1, 'stage_side' => 'right', 'board_size' => 'balanced', 'search' => 'own', 'motion' => 'subtle', 'show_presets' => true ), self::stored( $kit->get_id() )[ Options::META_KIT_LAYOUT ] );
		$read = $this->service( \CreativeBranding\SkateboardBuilder\Port\Kits::class )->kit( $kit->get_id() );
		self::assertSame( array( 'right', 'balanced', 'own', 'subtle' ), array( $read?->layout->stageSide, $read?->layout->boardSize, $read?->layout->search, $read?->layout->motion ), 'the kit the builder reads' );

		$sent['layout']['stage_side'] = 'top';
		$this->send( $kit, $sent );
		self::assertStringContainsString( 'The kit&#039;s layout was not saved.', implode( '', self::notices() ) );
		self::assertSame( 'right', self::stored( $kit->get_id() )[ Options::META_KIT_LAYOUT ]['stage_side'], 'the layout in force stays' );
	}

	// #113: the Builder page, a select in the Layout section that lists the published pages holding this kit's Builder
	// block, the kit's own page first and chosen on a kit saved before 1.2.0. Only a page it lists is saved; one that
	// has since been taken down is shown as not in use, and kept while the owner leaves it.
	public function test_the_builder_page_lists_the_pages_that_hold_the_kits_block_and_saves_only_one_of_them(): void {
		$this->signedInAs( 'shop_manager' );
		$kit     = KitFactory::kit();
		$other   = KitFactory::kit( 'Cruiser complete' );
		$listed  = $this->builderPage( $kit->get_id() );
		$draft   = $this->builderPage( $kit->get_id(), array( 'post_status' => 'draft', 'post_title' => 'Draft board' ) );
		$theirs  = $this->builderPage( $other->get_id(), array( 'post_title' => 'Cruiser board' ) );
		$without = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'About us',
			)
		);
		$select  = static function ( string $panel ): string {
			self::assertSame( 1, preg_match( '#<select[^>]*id="cbuild-kit-settings-builder_page"[^>]*>.*?</select>#s', $panel, $found ), 'the select' );
			return $found[0];
		};
		$panel = $this->panel( $kit );
		self::assertMatchesRegularExpression( '#id="cbuild-kit-layout".*?<label for="cbuild-kit-settings-builder_page">Builder page</label>#s', $panel, 'labelled, in the Layout section' );
		self::assertMatchesRegularExpression( '#id="cbuild-kit-settings-builder_page"[^>]*aria-describedby="cbuild-kit-settings-builder_page-note"#s', $panel, 'and described' );
		$shown = $select( $panel );
		self::assertMatchesRegularExpression( '#<option value=""\s+selected=\'selected\'>The kit&\#039;s own page</option>#', $shown, 'a kit saved before 1.2.0: its own page' );
		self::assertStringContainsString( '<option value="' . $listed . '" >Build a board ' . $kit->get_id() . '</option>', $shown );
		foreach ( array( $draft, $theirs, $without ) as $page ) {
			self::assertStringNotContainsString( 'value="' . $page . '"', $shown, 'only published pages holding this kit\'s block' );
		}

		$sent                           = self::form();
		$sent['settings']['builder_page'] = (string) $listed;
		$this->send( $kit, $sent );
		self::assertSame( array(), self::notices() );
		self::assertSame( $listed, self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ]['builder_page'] );
		$read = $this->service( \CreativeBranding\SkateboardBuilder\Port\Kits::class )->kit( $kit->get_id() );
		self::assertSame( $listed, $read?->settings->builderPage, 'the kit the builder reads' );
		self::assertMatchesRegularExpression( '#<option value="' . $listed . '"\s+selected=\'selected\'>#', $select( $this->panel( $kit ) ) );

		foreach ( array( $draft, $theirs, $without, $other->get_id() ) as $page ) {
			$sent['settings']['builder_page'] = (string) $page;
			$this->send( $kit, $sent );
			self::assertStringContainsString( 'Builder page: choose one of the pages listed, or the kit&#039;s own page.', implode( '', self::notices() ), 'refused: ' . $page );
			self::assertSame( $listed, self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ]['builder_page'], 'the page in force stays' );
			\WC_Admin_Meta_Boxes::$meta_box_errors = array();
			$this->panel( $kit );
		}
		$sent['settings']['builder_page'] = '<b>about-us</b>';
		$this->send( $kit, $sent );
		self::assertStringContainsString( '<a href="#cbuild-kit-settings-builder_page">The kit&#039;s Builder page was not saved. The Build tab shows it as you chose it, with what to put right.</a>', implode( '', self::notices() ), 'what is no page is refused, and named alone (D-385)' );
		\WC_Admin_Meta_Boxes::$meta_box_errors = array();
		$this->panel( $kit );

		// Taken down after it was chosen: the tab says so, and saving the tab as it is keeps it.
		wp_update_post(
			array(
				'ID'          => $listed,
				'post_status' => 'draft',
			)
		);
		self::assertMatchesRegularExpression( '#<option value="' . $listed . '"\s+selected=\'selected\'>Build a board ' . $kit->get_id() . ' \(not in use now\)</option>#', $select( $this->panel( $kit ) ) );
		$sent['settings']['builder_page'] = (string) $listed;
		$this->send( $kit, $sent );
		self::assertSame( array(), self::notices() );
		self::assertSame( $listed, self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ]['builder_page'], 'kept, and used again once it is published' );

		$sent['settings']['builder_page'] = '';
		$this->send( $kit, $sent );
		self::assertSame( array(), self::notices() );
		self::assertArrayNotHasKey( 'builder_page', self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ], 'the kit\'s own page' );
		self::assertNull( $this->service( \CreativeBranding\SkateboardBuilder\Port\Kits::class )->kit( $kit->get_id() )?->settings->builderPage );
	}

	public function test_a_wheelbase_outside_what_a_deck_has_is_not_saved_and_the_notice_says_the_range(): void {
		$this->signedInAs( 'shop_manager' );
		$kit                          = KitFactory::kit();
		$sent                         = self::form();
		$sent['picture']['wheelbase'] = '25';
		$sent['assembly']['fee']      = '9';
		$this->send( $kit, $sent );
		self::assertSame(
			array(
				'<a href="#cbuild-kit-picture-wheelbase">The kit&#039;s picture settings were not saved. The Build tab shows them as you typed them, with what to put right.</a>',
				'<a href="#cbuild-kit-picture-wheelbase">Wheelbase where a deck gives none: type a wheelbase from 10 to 20 in, or leave it empty.</a>',
			),
			self::notices()
		);
		$stored = self::stored( $kit->get_id() );
		self::assertNull( $stored[ Options::META_KIT_PICTURE ], 'nothing saved in its place' );
		self::assertSame( '9', $stored[ Options::META_KIT_ASSEMBLY ]['fee'], 'the rest of the kit saved' );
		self::assertMatchesRegularExpression( '#name="cbuild_kit\[picture\]\[wheelbase\]"\s+value="25"#', $this->panel( $kit ), 'shown as typed' );

		$sent['picture']['wheelbase'] = 'long';
		\WC_Admin_Meta_Boxes::$meta_box_errors = array();
		$this->send( $kit, $sent );
		self::assertContains( '<a href="#cbuild-kit-picture-wheelbase">Wheelbase where a deck gives none: type a number, such as 0.25.</a>', self::notices() );
	}
}
