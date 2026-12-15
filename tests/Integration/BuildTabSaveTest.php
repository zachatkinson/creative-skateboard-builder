<?php
/**
 * Who sees and saves the kit's Build tab, and what a save says.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab;
use CreativeBranding\SkateboardBuilder\Admin\BuildTabHooks;
use CreativeBranding\SkateboardBuilder\Admin\PartlySaved;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Port\ShopSettings;
use CreativeBranding\SkateboardBuilder\Service\KitEditor;
use CreativeBranding\SkateboardBuilder\Service\UnsavedTypes;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\BuildTabCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphics;
use CreativeBranding\SkateboardBuilder\Tests\Support\KitFactory;

/**
 * Spec, Admin, The kit's Build tab: a product data tab on kit products alone, drawn and saved only for who may
 * manage the shop, through the product's own CRUD and WooCommerce's nonce; each setting checked, one that fails not
 * saved while the rest are, and a notice for each problem with a link to its field. Audit, Security and
 * Accessibility.
 *
 * Through the tab, {@see BuildTab}; from BuildTabTest, split by job (D-3466).
 */
final class BuildTabSaveTest extends BuildTabCase {

	public function test_the_tab_is_on_the_product_data_box_and_shows_on_kits_alone(): void {
		$this->signedInAs( 'shop_manager' );
		$this->hooks()->register();
		$tabs = apply_filters( 'woocommerce_product_data_tabs', array() );
		self::assertSame( 'Build', $tabs[ BuildTab::PANEL ]['label'] );
		self::assertSame( 'cbuild_build', $tabs[ BuildTab::PANEL ]['target'] );
		self::assertSame( array( 'show_if_cbuild_kit' ), $tabs[ BuildTab::PANEL ]['class'] );
		self::assertSame( 'not tabs', apply_filters( 'woocommerce_product_data_tabs', 'not tabs' ), 'what is not a list of tabs is left alone' );
		self::assertNotFalse( has_action( 'woocommerce_product_data_panels' ) );
		self::assertNotFalse( has_action( 'woocommerce_admin_process_product_object' ) );
	}

	public function test_a_product_that_is_not_a_kit_gets_no_fields_so_its_form_grows_by_nothing(): void {
		$this->signedInAs( 'shop_manager' );
		$simple = new \WC_Product_Simple();
		$simple->set_name( 'Deck' );
		$simple->save();

		$panel = $this->panel( $simple );
		self::assertStringContainsString( 'id="cbuild_build"', $panel );
		self::assertStringContainsString( 'Save the product as a Builder kit', $panel );
		self::assertStringNotContainsString( 'name="', $panel, 'issue #23: no field of the tab is in another product\'s form' );

		// And fields sent for one are not read.
		$this->send( $simple, self::form() );
		self::assertSame( '', get_post_meta( $simple->get_id(), Options::META_KIT_SLOTS, true ) );
		self::assertSame( array(), self::notices() );
	}

	public function test_a_shop_manager_saves_each_section_through_the_kits_own_crud(): void {
		$this->signedInAs( 'shop_manager' );
		update_option( 'woocommerce_price_decimal_sep', ',' );
		$kit  = KitFactory::kit();
		$sent = self::form(
			array(
				'assembly' => array(
					'fee'            => '15,50',
					'lead_time'      => 'Ready in 2 days',
					'returns_notice' => "Built boards\ncannot be returned.",
				),
			)
		);
		$sent['slots'][1]['label']             = 'Trucks \\ "pair" <b>bold</b>';
		$sent['slots'][1]['help']              = "Two lines\nof help";
		$sent['rules']['r1']['axle_fit']       = '3/8';
		$sent['rules']['r1']['axle_warn']      = '0,75';
		$sent['rules']['r6']['check_length']   = '';
		$sent['rules']['r2']                   = array();
		$this->send( $kit, $sent );

		self::assertSame( array(), self::notices() );
		$stored = self::stored( $kit->get_id() );
		self::assertSame( 'Trucks \\ "pair" bold', $stored[ Options::META_KIT_SLOTS ]['slots'][1]['label'], 'plain text: a quote and a backslash are kept, markup is not' );
		self::assertSame( "Two lines\nof help", $stored[ Options::META_KIT_SLOTS ]['slots'][1]['help'] );
		self::assertSame( '0.375', $stored[ Options::META_KIT_RULES ]['r1']['axle_fit'], 'a fraction is a measure' );
		self::assertSame( '0.75', $stored[ Options::META_KIT_RULES ]['r1']['axle_warn'], 'and so is the shop\'s decimal comma' );
		self::assertFalse( $stored[ Options::META_KIT_RULES ]['r2']['enabled'], 'a box left empty is off' );
		self::assertFalse( $stored[ Options::META_KIT_RULES ]['r6']['check_length'] );
		self::assertSame(
			array(
				'schema_version' => 1,
				'default_on'     => false,
				'fee'            => '15.50',
				'lead_time'      => 'Ready in 2 days',
				'returns_notice' => "Built boards\ncannot be returned.",
			),
			$stored[ Options::META_KIT_ASSEMBLY ]
		);
		self::assertSame( '15.50', wc_get_product( $kit->get_id() )->get_price(), 'the fee is the kit\'s price' );

		// Drawn again, each field shows what is stored, escaped, with the shop's separator.
		$panel = $this->panel( $kit );
		self::assertStringContainsString( 'value="Trucks \\ &quot;pair&quot; bold"', $panel );
		self::assertMatchesRegularExpression( '/name="cbuild_kit\[rules\]\[r1\]\[axle_fit\]"\s+value="0,375"/', $panel );
		self::assertMatchesRegularExpression( '/name="cbuild_kit\[assembly\]\[fee\]"\s+value="15,5"/', $panel );
		self::assertStringContainsString( "Built boards\ncannot be returned.</textarea>", $panel );
		self::assertStringNotContainsString( 'name="cbuild_kit[slots][1][kind]"', $panel, 'a saved slot keeps its key' );
		self::assertStringContainsString( 'name="cbuild_kit[slots][7][kind]"', $panel, 'the new slot\'s row asks its kind' );
	}

	public function test_only_who_may_manage_the_shop_saves_a_kit(): void {
		$kit    = KitFactory::kit();
		$before = self::stored( $kit->get_id() );
		$sent   = self::form( array( 'assembly' => array( 'fee' => '99' ) ) );

		// May edit products, and may not manage the shop.
		$user = new \WP_User( $this->signedInAs( 'author' ) );
		$user->add_cap( 'edit_products' );
		$user->add_cap( 'edit_others_products' );
		$this->send( $kit, $sent );
		self::assertSame( $before, self::stored( $kit->get_id() ) );

		wp_set_current_user( 0 );
		$this->send( $kit, $sent );
		self::assertSame( $before, self::stored( $kit->get_id() ) );

		$this->signedInAs( 'shop_manager' );
		// What is not a product, and a tab that was not sent, change nothing.
		$this->hooks()->save( 'not a product' );
		unset( $_POST[ BuildTab::FIELD ] );
		$this->hooks()->save( $kit );
		$kit->save();
		self::assertSame( $before, self::stored( $kit->get_id() ) );

		$this->send( $kit, $sent );
		self::assertSame( '99', self::stored( $kit->get_id() )[ Options::META_KIT_ASSEMBLY ]['fee'] );
	}

	// The walkthrough of M15, finding 7: a fee of "abc". The section's sentence led to its hidden server section, so its
	// link did nothing; the refusal was listed twice, in WooCommerce's notice and in the kit's summary under another
	// label; and WordPress's "Product updated." said the save had all gone through (D-772).
	public function test_a_refused_fee_is_named_once_its_sections_link_leads_to_it_and_the_update_is_said_to_be_partial(): void {
		$this->signedInAs( 'shop_manager' );
		$this->hooks()->register();
		$kit = KitFactory::kit();
		$this->send( $kit, self::form( array( 'assembly' => array( 'fee' => 'abc' ) ) ) );

		self::assertSame(
			array(
				'<a href="#cbuild-kit-assembly-fee">The kit&#039;s assembly settings were not saved. The Build tab shows them as you typed them, with what to put right.</a>',
				'<a href="#cbuild-kit-assembly-fee">Fee ($): type a number, such as 0.25.</a>',
			),
			self::notices()
		);
		// The kit's summary is kept for its links, which lead the notice's to DataForm's control, and not shown.
		$summary = self::summary( $this->panel( $kit ) );
		self::assertSame( '-1', $summary->get_attribute( 'tabindex' ) );
		self::assertTrue( $summary->get_attribute( 'hidden' ) );
		// WordPress's message after the redirect says the product was updated in part.
		$location = (string) apply_filters( 'redirect_post_location', 'post.php?post=' . $kit->get_id() . '&action=edit&message=1', $kit->get_id() );
		self::assertStringContainsString( 'message=' . PartlySaved::MESSAGE, $location );
		$messages = apply_filters( 'post_updated_messages', array( 'product' => array( 1 => 'Product updated.' ) ) );
		self::assertSame( 'Product updated, apart from what the notice above says was not saved.', $messages['product'][ PartlySaved::MESSAGE ] );
		self::assertSame( 'Product updated.', $messages['product'][1], "WooCommerce's own are left" );
	}

	public function test_a_save_with_nothing_refused_leaves_wordpress_message_as_it_is(): void {
		$this->signedInAs( 'shop_manager' );
		$this->hooks()->register();
		$kit = KitFactory::kit();
		$this->send( $kit, self::form( array( 'assembly' => array( 'fee' => '12' ) ) ) );
		self::assertSame( array(), self::notices() );
		self::assertSame( 'post.php?post=7&action=edit&message=1', apply_filters( 'redirect_post_location', 'post.php?post=7&action=edit&message=1', 7 ) );
		self::assertStringNotContainsString( 'cbuild-form__summary', $this->panel( $kit ) );
	}

	public function test_a_section_that_fails_is_not_saved_the_rest_is_and_each_problem_links_to_its_field(): void {
		$this->signedInAs( 'shop_manager' );
		$kit    = KitFactory::kit();
		$before = self::stored( $kit->get_id() );
		$sent   = self::form( array( 'assembly' => array( 'fee' => '12' ) ) );
		$sent['slots'][2]['units']           = 'four';
		$sent['slots'][2]['label']           = 'Wheels <i>typed</i>';
		$sent['rules']['r3']['limits']['low'] = 'tall';
		$this->send( $kit, $sent );

		$stored = self::stored( $kit->get_id() );
		self::assertSame( $before[ Options::META_KIT_SLOTS ], $stored[ Options::META_KIT_SLOTS ], 'the slots are as they were' );
		self::assertSame( $before[ Options::META_KIT_RULES ], $stored[ Options::META_KIT_RULES ], 'and the rules' );
		self::assertSame( '12', $stored[ Options::META_KIT_ASSEMBLY ]['fee'], 'the rest of the kit saved' );

		self::assertSame(
			array(
				'<a href="#cbuild-kit-slots-2-units">The kit&#039;s slots were not saved. The Build tab shows them as you typed them, with what to put right.</a>',
				'<a href="#cbuild-kit-rules-r3-limits-low">The kit&#039;s rules were not saved. The Build tab shows them as you typed them, with what to put right.</a>',
				'<a href="#cbuild-kit-slots-2-units">The Wheels typed slot, Units per build: this is not a value the field takes.</a>',
				// The rule named by what it checks, not R3 (D-609).
				'<a href="#cbuild-kit-rules-r3-limits-low">Wheels clear the trucks, Largest wheel on a low truck: type a number, such as 0.25.</a>',
			),
			self::notices()
		);

		// The tab shows the refused sections as typed, each wrong field marked and tied to its sentence.
		$panel = $this->panel( $kit );
		self::assertMatchesRegularExpression( '/name="cbuild_kit\[slots\]\[2\]\[units\]"\s+value="four"/', $panel );
		self::assertMatchesRegularExpression( '/id="cbuild-kit-slots-2-units"[^>]*aria-describedby="cbuild-kit-slots-2-units-note cbuild-kit-error-0"\s+aria-invalid="true"/', $panel );
		self::assertStringContainsString( '<li id="cbuild-kit-error-0"><a href="#cbuild-kit-slots-2-units">The Wheels typed slot, Units per build: this is not a value the field takes.</a></li>', $panel );
		self::assertMatchesRegularExpression( '/id="cbuild-kit-rules-r3-limits-low"[^>]*aria-describedby="cbuild-kit-rules-r3-limits-low-note cbuild-kit-error-1"\s+aria-invalid="true"/', $panel );
		self::assertSame( 2, substr_count( $panel, 'aria-invalid="true"' ), 'only the fields that were wrong' );
		self::assertSame( 2, substr_count( $panel, 'Not saved. This is what you typed' ) );

		// Once shown it is let go: the tab is the stored kit again.
		$panel = $this->panel( $kit );
		self::assertStringNotContainsString( 'aria-invalid', $panel );
		self::assertMatchesRegularExpression( '/name="cbuild_kit\[slots\]\[2\]\[units\]"\s+value="4"/', $panel );
	}

	public function test_what_one_person_typed_is_shown_to_that_person_alone(): void {
		$this->signedInAs( 'shop_manager' );
		$kit                       = KitFactory::kit();
		$sent                      = self::form();
		$sent['slots'][0]['units'] = '0';
		$this->send( $kit, $sent );
		self::assertStringContainsString( 'The Deck slot, Units per build: type a whole number from 1 to 99.', self::notices()[1] );

		$typist = get_current_user_id();
		$this->signedInAs( 'shop_manager' );
		self::assertStringNotContainsString( 'aria-invalid', $this->panel( $kit ) );
		wp_set_current_user( $typist );
		self::assertStringContainsString( 'aria-invalid', $this->panel( $kit ) );

		// A save that passes lets go of what was kept.
		$sent['slots'][0]['units'] = 'x';
		$this->send( $kit, $sent );
		$this->send( $kit, self::form() );
		self::assertStringNotContainsString( 'aria-invalid', $this->panel( $kit ) );
	}

	// The auditor's should-fix 9, milestone 4: every row's buttons were "Move up" and "Move down", and every fold
	// "Settings", so a list of the tab's controls named none of them apart.
	// Claude in Cowork's review of milestone 4, should-fix 1: PHP drops the fields past max_input_vars with no error,
	// and a field that is not sent read as a choice.
	public function test_a_post_cut_short_saves_nothing_says_why_and_keeps_what_arrived(): void {
		$this->signedInAs( 'shop_manager' );
		$kit    = KitFactory::kit();
		$before = self::stored( $kit->get_id() );
		// Then the admin kit's mount closes, then the panel (D-609).
		self::assertSame( 1, preg_match_all( '/<input type="hidden" name="cbuild_kit\[end\]" value="1" \/>\s*(<\/div>\s*)+$/', $this->panel( $kit ) ), 'the last field of the panel' );

		// Cut after the second slot: five slots, every rule, the presets and assembly never arrived.
		$sent          = self::form();
		$sent['slots'] = array_slice( $sent['slots'], 0, 2 );
		unset( $sent['rules'], $sent['presets'], $sent['assembly'] );
		$this->send( $kit, $sent, false );

		self::assertSame( $before, self::stored( $kit->get_id() ), 'nothing is saved' );
		$notices = implode( ' ', \WC_Admin_Meta_Boxes::$meta_box_errors );
		self::assertStringContainsString( 'max_input_vars', $notices );
		self::assertStringContainsString( 'href="#cbuild_build"', $notices );
		$panel = $this->panel( $kit );
		self::assertStringContainsString( 'Not saved. This is what you typed', $panel );
		self::assertStringContainsString( 'max_input_vars', $panel );

		// Whole, the same form saves.
		\WC_Admin_Meta_Boxes::$meta_box_errors = array();
		$whole                    = self::form();
		$whole['assembly']['fee'] = '31';
		$this->send( $kit, $whole );
		self::assertSame( '31', self::stored( $kit->get_id() )[ Options::META_KIT_ASSEMBLY ]['fee'] );
	}

	// Minor 2 of the same review: the tab was drawn for anyone who may edit the product and saved for a manager alone.
	public function test_the_tab_is_drawn_only_for_who_can_save_it(): void {
		$kit  = KitFactory::kit();
		$user = new \WP_User( $this->signedInAs( 'author' ) );
		$user->add_cap( 'edit_products' );
		$user->add_cap( 'edit_others_products' );
		self::assertArrayNotHasKey( BuildTab::PANEL, $this->hooks()->tab( array() ) );
		self::assertSame( '', $this->panel( $kit ) );
		$this->signedInAs( 'shop_manager' );
		self::assertArrayHasKey( BuildTab::PANEL, $this->hooks()->tab( array() ) );
		self::assertStringContainsString( 'id="cbuild_build"', $this->panel( $kit ) );
	}

	// #294's lane audit, 5 (D-2733): the Layout card is built twice a panel, once with no script and once for the admin
	// kit, and each asked the editors of every type. They are asked once a panel, once a type the shop takes, and both
	// forms say it.
	public function test_the_editors_are_asked_once_a_panel_and_both_forms_say_what_they_cant_save(): void {
		$this->signedInAs( 'shop_manager' );
		$kit                  = KitFactory::kit();
		$graphics             = new InMemoryGraphics();
		$graphics->uneditable = array( GraphicType::Png );
		$tab                  = ( new BuildTab( $this->service( KitEditor::class ), $this->service( ShopSettings::class ) ) )->withEditors( new UnsavedTypes( $graphics, $graphics ) );
		ob_start();
		$GLOBALS['product_object'] = wc_get_product( $kit->get_id() );
		( new BuildTabHooks( static fn(): BuildTab => $tab ) )->panel();
		$panel = (string) ob_get_clean();
		self::assertSame( 2, $graphics->editableAsks, 'JPEG and PNG, once each' );
		self::assertStringContainsString( 'graphic_editor_said', $panel, 'the admin kit\'s line' );
		self::assertSame( 2, substr_count( $panel, 'No image editor on this site can save a PNG image' ), 'the switch\'s note with no script, and the kit\'s line' );
	}

	// #115 and #113: the kit's settings go through WooCommerce's own product save, which checks its nonce and who may
	// edit the product before the tab's hook fires (includes/admin/class-wc-admin-meta-boxes.php:228 and :238).
	public function test_the_layout_is_saved_through_woocommerces_product_save_and_only_with_its_nonce(): void {
		$this->signedInAs( 'shop_manager' );
		$kit = KitFactory::kit();
		$this->hooks()->register();
		$page = $this->builderPage( $kit->get_id() );
		$sent = self::form();
		unset( $sent['settings']['start_button'] );
		$sent['settings']['builder_page'] = (string) $page;
		$posted = $_POST;
		$save   = static function ( string $nonce ) use ( $kit, $sent ): void {
			( new \ReflectionProperty( \WC_Admin_Meta_Boxes::class, 'saved_meta_boxes' ) )->setValue( null, false );
			$_POST = array(
				'woocommerce_meta_nonce' => $nonce,
				'post_ID'                => (string) $kit->get_id(),
				BuildTab::FIELD          => wp_slash( $sent + array( BuildTab::END => '1' ) ),
			);
			( new \WC_Admin_Meta_Boxes() )->save_meta_boxes( $kit->get_id(), get_post( $kit->get_id() ) );
		};
		try {
			$save( 'not-the-nonce' );
			self::assertNull( self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ], 'nothing saved without the nonce' );
			$save( wp_create_nonce( 'woocommerce_save_data' ) );
			self::assertSame( array(), self::notices() );
			self::assertFalse( self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ]['start_button'] ?? null, 'saved with it' );
			self::assertSame( $page, self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ]['builder_page'] ?? null, 'the Builder page too' );
			self::assertSame( Options::PRODUCT_TYPE_KIT, \WC_Product_Factory::get_product_type( $kit->get_id() ), 'and still a kit' );
		} finally {
			$_POST = $posted;
			( new \ReflectionProperty( \WC_Admin_Meta_Boxes::class, 'saved_meta_boxes' ) )->setValue( null, false );
		}
	}

	// #114, Security: the guide is saved only through WooCommerce's product save, which checks its nonce first, and
	// only for who may manage the shop.
	public function test_the_width_guide_is_saved_through_woocommerces_product_save_with_its_nonce_by_who_may_manage_the_shop(): void {
		$kit  = KitFactory::kit();
		$sent = self::form();
		$sent['settings']['width_guide'] = array(
			'shown' => '1',
			'rows'  => array( array( 'shoe' => 'EU 40', 'from' => '8', 'to' => '' ) ),
		);
		$hooks = $this->hooks();
		$hooks->register();
		$save = function ( ?string $nonce ) use ( $kit, $sent ): void {
			$property = new \ReflectionProperty( \WC_Admin_Meta_Boxes::class, 'saved_meta_boxes' );
			$property->setValue( null, false );
			$_POST = array(
				'post_ID'      => (string) $kit->get_id(),
				'product-type' => Options::PRODUCT_TYPE_KIT,
				BuildTab::FIELD => wp_slash( $sent + array( BuildTab::END => '1' ) ),
			) + ( null === $nonce ? array() : array( 'woocommerce_meta_nonce' => $nonce ) );
			( new \WC_Admin_Meta_Boxes() )->save_meta_boxes( $kit->get_id(), get_post( $kit->get_id() ) );
		};
		try {
			$this->signedInAs( 'shop_manager' );
			$save( null );
			self::assertNull( self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ], 'no nonce, nothing saved' );
			$save( 'not-a-nonce' );
			self::assertNull( self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ], 'a wrong nonce, nothing saved' );

			$user = new \WP_User( $this->signedInAs( 'author' ) );
			$user->add_cap( 'edit_products' );
			$user->add_cap( 'edit_others_products' );
			$user->add_cap( 'edit_published_products' );
			$save( wp_create_nonce( 'woocommerce_save_data' ) );
			self::assertNull( self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ], 'who may edit products and not manage the shop saves nothing' );

			$this->signedInAs( 'shop_manager' );
			$save( wp_create_nonce( 'woocommerce_save_data' ) );
			self::assertSame( 'EU 40', self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ]['width_guide']['rows'][0]['shoe'] ?? null );
		} finally {
			$_POST = array();
		}
	}
}
