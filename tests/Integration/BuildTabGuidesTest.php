<?php
/**
 * The width and wheel guide sections of the kit's Build tab.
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
 * Spec, Search: the width guide's and the wheel guide's rows, the shop's kept and the plugin's restored, and a row or
 * size that is wrong not saved, its notice naming its field.
 *
 * Through the tab, {@see BuildTab}; from BuildTabTest, split by job (D-3466).
 */
final class BuildTabGuidesTest extends BuildTabCase {

	/**
	 * A width guide's row, as the tab draws its field.
	 *
	 * @param string $panel The panel.
	 * @param int    $row   The row's place, from 0.
	 * @param string $field shoe, from or to.
	 */
	private static function guideField( string $panel, int $row, string $field ): ?string {
		$found = array();
		return 1 === preg_match( '#name="cbuild_kit\[settings\]\[width_guide\]\[rows\]\[' . $row . '\]\[' . $field . '\]"\s+value="([^"]*)"#', $panel, $found ) ? $found[1] : null;
	}

	// #114: the Build tab's Width guide section. A kit saved before 1.2.0 shows the guide with the plugin's rows, which
	// the editor starts from; the shop's own rows are kept as plain text in `_cbuild_settings`, "Use the builder's rows"
	// stores none again, and unticking Show takes the guide away. All from wp-admin, with no WP-CLI.
	public function test_the_width_guide_section_keeps_the_shops_rows_restores_the_plugins_and_hides_the_guide(): void {
		$this->signedInAs( 'shop_manager' );
		$kit   = KitFactory::kit();
		$panel = $this->panel( $kit );
		self::assertMatchesRegularExpression( '#<div class="options_group" id="cbuild-kit-settings-width_guide"[^>]*>\s*<h3>Width guide</h3>#', $panel );
		self::assertMatchesRegularExpression( '/name="cbuild_kit\[settings\]\[width_guide\]\[shown\]"[^>]*checked/', $panel, 'shown, on a kit saved before 1.2.0' );
		self::assertMatchesRegularExpression( '/name="cbuild_kit\[settings\]\[width_guide\]\[plugins\]"[^>]*checked/', $panel, 'with the plugin\'s rows' );
		self::assertSame( array( '6.5 or smaller', '7', '7.75' ), array( self::guideField( $panel, 0, 'shoe' ), self::guideField( $panel, 0, 'from' ), self::guideField( $panel, 0, 'to' ) ), 'the editor starts from them' );
		self::assertSame( array( '9.5 and larger', '8.25', '' ), array( self::guideField( $panel, 3, 'shoe' ), self::guideField( $panel, 3, 'from' ), self::guideField( $panel, 3, 'to' ) ) );
		self::assertSame( '', self::guideField( $panel, 4, 'shoe' ), 'a row to add one, shown' );
		self::assertMatchesRegularExpression( '#<fieldset id="cbuild-kit-settings-width_guide-rows-4" class="cbuild-kit-group cbuild-kit-adds">#', $panel );
		self::assertMatchesRegularExpression( '#<fieldset id="cbuild-kit-settings-width_guide-rows-5" class="cbuild-kit-group cbuild-kit-adds" hidden>#', $panel, 'the rest wait for Add a row' );
		self::assertSame( 12, preg_match_all( '#id="cbuild-kit-settings-width_guide-rows-\d+-shoe"#', $panel ), 'twelve rows at most' );
		self::assertSame( 1, preg_match_all( '#<button type="button" class="button" data-cbuild-add data-cbuild-removed="%s removed. The rows after it moved up." data-cbuild-unticked="&quot;Use the builder&\#039;s rows&quot; is now unticked, so the rows you type are saved." hidden>Add a row</button>#', $panel ), 'shown by the script, with what it says' );
		self::assertSame( 1, preg_match_all( '#<button type="button" class="button" data-cbuild-remove id="cbuild-kit-settings-width_guide-rows-1-remove" hidden><span aria-hidden="true">Remove</span><span class="screen-reader-text">Remove Row 2</span></button>#', $panel ), 'each Remove named with its row, by one pattern (UX-4)' );
		self::assertMatchesRegularExpression( '#<input\s+type="text"\s+class="short"\s+id="cbuild-kit-settings-width_guide-rows-0-shoe"\s+name="[^"]+"\s+value="[^"]*"\s+autocomplete="off"\s+maxlength="40"#', $panel );

		// The shop's own rows, typed with its separator and with markup, which is kept as plain text.
		update_option( 'woocommerce_price_decimal_sep', ',' );
		$sent                          = self::form();
		$sent['settings']['width_guide'] = array(
			'shown' => '1',
			'rows'  => array(
				array( 'shoe' => '<b>EU 38</b> to 40', 'from' => '7,75', 'to' => '8' ),
				array( 'shoe' => '', 'from' => '', 'to' => '' ),
				array( 'shoe' => 'EU 41 and up', 'from' => '8 1/4', 'to' => '' ),
			),
		);
		$this->send( $kit, $sent );
		self::assertSame( array(), self::notices() );
		self::assertSame(
			array(
				'shown' => true,
				'rows'  => array(
					array( 'shoe' => 'EU 38 to 40', 'from' => '7.75', 'to' => '8' ),
					array( 'shoe' => 'EU 41 and up', 'from' => '8.25' ),
				),
			),
			self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ]['width_guide']
		);
		$read = $this->service( \CreativeBranding\SkateboardBuilder\Port\Kits::class )->kit( $kit->get_id() );
		self::assertSame( 'EU 41 and up', $read?->settings->guide->rows[1]->shoe ?? null, 'the kit the builder reads' );
		$panel = $this->panel( $kit );
		self::assertDoesNotMatchRegularExpression( '/name="cbuild_kit\[settings\]\[width_guide\]\[plugins\]"[^>]*checked/', $panel );
		self::assertSame( array( 'EU 41 and up', '8,25', '' ), array( self::guideField( $panel, 1, 'shoe' ), self::guideField( $panel, 1, 'from' ), self::guideField( $panel, 1, 'to' ) ), 'shown with the shop\'s separator' );
		self::assertMatchesRegularExpression( '#<fieldset id="cbuild-kit-settings-width_guide-rows-2" class="cbuild-kit-group cbuild-kit-adds">#', $panel );
		self::assertMatchesRegularExpression( '#<fieldset id="cbuild-kit-settings-width_guide-rows-3" class="cbuild-kit-group cbuild-kit-adds" hidden>#', $panel );

		// Hidden: its rows are kept for when it is shown again.
		unset( $sent['settings']['width_guide']['shown'] );
		$this->send( $kit, $sent );
		self::assertFalse( self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ]['width_guide']['shown'] );
		self::assertCount( 2, self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ]['width_guide']['rows'] );
		self::assertDoesNotMatchRegularExpression( '/name="cbuild_kit\[settings\]\[width_guide\]\[shown\]"[^>]*checked/', $this->panel( $kit ) );

		// Restored: the plugin's rows, stored as none, whatever the rows hold.
		$sent['settings']['width_guide'] += array(
			'shown'   => '1',
			'plugins' => '1',
		);
		$this->send( $kit, $sent );
		self::assertSame( array( 'shown' => true ), self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ]['width_guide'] );
	}

	// M12's audit: without the script, rows typed while "Use the builder's rows" is ticked are not saved, and the tab
	// says so with a link to the box. Rows sent as the tab drew them, the builder's own, say nothing.
	public function test_rows_typed_while_the_builders_rows_are_ticked_are_not_saved_and_the_tab_says_so(): void {
		$this->signedInAs( 'shop_manager' );
		update_option( 'woocommerce_price_decimal_sep', ',' );
		$kit   = KitFactory::kit();
		$panel = $this->panel( $kit );
		$rows  = array();
		for ( $at = 0; $at < 12; $at++ ) {
			$rows[] = array(
				'shoe' => (string) self::guideField( $panel, $at, 'shoe' ),
				'from' => (string) self::guideField( $panel, $at, 'from' ),
				'to'   => (string) self::guideField( $panel, $at, 'to' ),
			);
		}
		$sent                            = self::form();
		$sent['settings']['width_guide'] = array(
			'shown'   => '1',
			'plugins' => '1',
			'rows'    => $rows,
		);
		$this->send( $kit, $sent );
		self::assertSame( array(), self::notices(), 'the builder\'s rows sent back as drawn say nothing' );

		$sent['settings']['width_guide']['rows'][4] = array( 'shoe' => 'EU 46', 'from' => '9', 'to' => '' );
		$this->send( $kit, $sent );
		self::assertSame(
			array( '<a href="#cbuild-kit-settings-width_guide-plugins">Width guide: the rows you typed were not saved, since &quot;Use the builder&#039;s rows&quot; is ticked. Untick it and save again to keep them.</a>' ),
			self::notices()
		);
		self::assertSame( array( 'shown' => true ), self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ]['width_guide'], 'the builder\'s rows kept, as the box says' );
		\WC_Admin_Meta_Boxes::$meta_box_errors = array();

		$sent['settings']['width_guide']['rows'][0]['shoe'] = 'EU 38';
		unset( $sent['settings']['width_guide']['rows'][4] );
		$this->send( $kit, $sent );
		self::assertCount( 1, self::notices(), 'a row of the builder\'s changed is said too' );
	}

	// #114: a row that is wrong is named at its field, in the Width guide section, and the settings in force stay.
	public function test_a_width_guide_row_that_is_wrong_is_not_saved_and_the_notice_names_its_field(): void {
		$this->signedInAs( 'shop_manager' );
		$kit                           = KitFactory::kit();
		$sent                          = self::form();
		$sent['settings']['width_guide'] = array(
			'shown' => '1',
			'rows'  => array(
				array( 'shoe' => 'EU 38', 'from' => '7.75', 'to' => '' ),
				array( 'shoe' => 'EU 50', 'from' => '8', 'to' => '21' ),
			),
		);
		$sent['settings']['start_button'] = '';
		$sent['assembly']['fee']       = '9';
		$this->send( $kit, $sent );
		self::assertSame(
			array(
				'<a href="#cbuild-kit-settings-width_guide-rows-1-to">The kit&#039;s width guide was not saved. The Build tab shows it as you typed it, with what to put right.</a>',
				'<a href="#cbuild-kit-settings-width_guide-rows-1-to">Width guide, row 2, Deck width to: type a width from 5″ to 12″.</a>',
			),
			self::notices()
		);
		$stored = self::stored( $kit->get_id() );
		self::assertSame( array( 'schema_version' => 1, 'start_button' => false ), $stored[ Options::META_KIT_SETTINGS ], 'the rest of the settings saved, with no guide, as the kit had (D-385)' );
		self::assertSame( 'left', $stored[ Options::META_KIT_LAYOUT ]['stage_side'] ?? null, 'the layout saved: it is a document of its own (D-354)' );
		self::assertSame( '9', $stored[ Options::META_KIT_ASSEMBLY ]['fee'], 'the rest of the kit saved' );

		$panel = $this->panel( $kit );
		self::assertSame( '21', self::guideField( $panel, 1, 'to' ), 'shown as typed' );
		self::assertMatchesRegularExpression( '/id="cbuild-kit-settings-width_guide-rows-1-to"[^>]*aria-describedby="cbuild-kit-settings-width_guide-rows-1-to-note cbuild-kit-error-0"\s+aria-invalid="true"/', $panel );
		self::assertMatchesRegularExpression( '#id="cbuild-kit-settings-width_guide".*?Not saved\. This is what you typed.*?<li id="cbuild-kit-error-0"><a href="\#cbuild-kit-settings-width_guide-rows-1-to">#s', $panel, 'listed in the Width guide section' );
		self::assertDoesNotMatchRegularExpression( '#id="cbuild-kit-layout"(?:(?!id="cbuild-kit-settings-width_guide").)*cbuild-kit-error-0#s', $panel, 'and not in the Layout section' );
	}

	/**
	 * A wheel guide's field, as the tab draws it.
	 *
	 * @param string $panel The panel.
	 * @param string $style The riding style.
	 * @param string $field from or to.
	 */
	private static function wheelField( string $panel, string $style, string $field ): ?string {
		$found = array();
		return 1 === preg_match( '#name="cbuild_kit\[settings\]\[wheel_guide\]\[' . $style . '\]\[' . $field . '\]"\s+value="([^"]*)"#', $panel, $found ) ? $found[1] : null;
	}

	// #134: the Build tab's Wheel guide section, a row a riding style. A kit saved before 1.3.0 has none, so each row is
	// empty and its note says the builder's sizes; the shop's sizes are kept in `_cbuild_settings` with its separator,
	// and a row emptied again is the builder's. All from wp-admin, with no WP-CLI.
	public function test_the_wheel_guide_section_keeps_the_shops_sizes_a_style_and_the_builders_for_the_rest(): void {
		$this->signedInAs( 'shop_manager' );
		$kit   = KitFactory::kit();
		$panel = $this->panel( $kit );
		self::assertMatchesRegularExpression( '#<div class="options_group" id="cbuild-kit-settings-wheel_guide"[^>]*>\s*<h3>Wheel guide</h3>#', $panel );
		foreach ( array( 'street', 'park', 'bowl', 'cruising' ) as $style ) {
			self::assertSame( array( '', '' ), array( self::wheelField( $panel, $style, 'from' ), self::wheelField( $panel, $style, 'to' ) ), $style . ': empty on a kit saved before 1.3.0' );
		}
		self::assertMatchesRegularExpression( '#<fieldset id="cbuild-kit-settings-wheel_guide-street" class="cbuild-kit-group">\s*<legend id="cbuild-kit-settings-wheel_guide-street-legend">Street</legend>#', $panel );
		self::assertMatchesRegularExpression( '#>Cruising</legend>.*?Leave both empty for the builder&\#039;s 59\hmm to 65\hmm\.#su', $panel, 'each row says the builder\'s sizes' );

		update_option( 'woocommerce_price_decimal_sep', ',' );
		$sent                            = self::form();
		$sent['settings']['wheel_guide'] = array(
			'street'   => array( 'from' => '51', 'to' => '53,5' ),
			'park'     => array( 'from' => '', 'to' => '' ),
			'bowl'     => array( 'from' => '56', 'to' => '' ),
			'cruising' => array( 'from' => '', 'to' => '' ),
		);
		$this->send( $kit, $sent );
		self::assertSame( array(), self::notices() );
		self::assertSame(
			array(
				'rows' => array(
					array( 'style' => 'street', 'from' => '51', 'to' => '53.5' ),
					array( 'style' => 'bowl', 'from' => '56' ),
				),
			),
			self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ]['wheel_guide']
		);
		$read = $this->service( \CreativeBranding\SkateboardBuilder\Port\Kits::class )->kit( $kit->get_id() );
		self::assertSame( '53.5000', $read?->settings->wheels->span( \CreativeBranding\SkateboardBuilder\Domain\Guide\RidingStyle::Street )->to?->decimal(), 'the kit the builder reads' );
		$panel = $this->panel( $kit );
		self::assertSame( array( '51', '53,5' ), array( self::wheelField( $panel, 'street', 'from' ), self::wheelField( $panel, 'street', 'to' ) ), 'shown with the shop\'s separator' );
		self::assertSame( array( '', '' ), array( self::wheelField( $panel, 'park', 'from' ), self::wheelField( $panel, 'park', 'to' ) ) );

		// Emptied, the builder's sizes again, stored as no row.
		$sent['settings']['wheel_guide'] = array( 'street' => array( 'from' => '', 'to' => '' ) );
		$this->send( $kit, $sent );
		self::assertSame( array(), self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ]['wheel_guide'] );
	}

	// #134: a size that is wrong is named at its style's field in the Wheel guide section, and the guide alone is not
	// saved (D-385).
	public function test_a_wheel_guide_size_that_is_wrong_is_not_saved_and_the_notice_names_its_field(): void {
		$this->signedInAs( 'shop_manager' );
		$kit                              = KitFactory::kit();
		$sent                             = self::form();
		$sent['settings']['wheel_guide']  = array(
			'street'   => array( 'from' => '52' ),
			'cruising' => array( 'from' => '60', 'to' => '95' ),
		);
		$sent['settings']['start_button'] = '';
		$this->send( $kit, $sent );
		self::assertSame(
			array(
				'<a href="#cbuild-kit-settings-wheel_guide-cruising-to">The kit&#039;s wheel guide was not saved. The Build tab shows it as you typed it, with what to put right.</a>',
				'<a href="#cbuild-kit-settings-wheel_guide-cruising-to">Wheel guide, Cruising, Largest wheel: type a size from 40 mm to 90 mm.</a>',
			),
			self::notices()
		);
		self::assertSame( array( 'schema_version' => 1, 'start_button' => false ), self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ], 'the rest of the settings saved, with no guide, as the kit had' );
		$panel = $this->panel( $kit );
		self::assertSame( '95', self::wheelField( $panel, 'cruising', 'to' ), 'shown as typed' );
		self::assertSame( '52', self::wheelField( $panel, 'street', 'from' ) );
		self::assertMatchesRegularExpression( '/id="cbuild-kit-settings-wheel_guide-cruising-to"[^>]*aria-invalid="true"/', $panel );
		self::assertMatchesRegularExpression( '#id="cbuild-kit-settings-wheel_guide".*?Not saved\. This is what you typed.*?<a href="\#cbuild-kit-settings-wheel_guide-cruising-to">#s', $panel, 'listed in the Wheel guide section' );
	}
}
