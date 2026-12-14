<?php
/**
 * The slots section of the kit's Build tab.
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
 * Spec, Admin: each slot a card headed by its label and units, moved by named icon buttons, removed when ticked, its
 * question typed in its row, and the parts of a slot with no set size named on save.
 *
 * Through the tab, {@see BuildTab}; from BuildTabTest, split by job (D-3466).
 */
final class BuildTabSlotsTest extends BuildTabCase {

	// The M17 second pass's ADMIN-5 (D-1635): each arrow's hidden name was 'Move up' and the row's legend joined with a
	// space, so a translation could not put the row's name first.
	public function test_each_arrows_name_is_one_pattern_a_translation_can_reorder(): void {
		$this->signedInAs( 'shop_manager' );
		$reorder = static fn( string $translated, string $text ): string => match ( $text ) {
			'Move up %s'   => '%s, up',
			'Move down %s' => '%s, down',
			default        => $translated,
		};
		add_filter( 'gettext_creative-skateboard-builder', $reorder, 10, 2 );
		try {
			$panel = $this->panel( KitFactory::kit() );
		} finally {
			remove_filter( 'gettext_creative-skateboard-builder', $reorder, 10 );
		}
		foreach ( array( 'up', 'down' ) as $control ) {
			self::assertSame( 1, preg_match_all( '/id="cbuild-kit-slots-1-' . $control . '"><svg[^>]*>.*?<\/svg><span class="screen-reader-text">Slot: Trucks, ' . $control . '<\/span>/', $panel ), $control );
		}
	}

	public function test_each_slot_is_a_card_headed_by_its_label_and_units_and_moved_by_icon_buttons_named_with_it(): void {
		$this->signedInAs( 'shop_manager' );
		// A slot has its attribute fold once the shop has an attribute. The row is rolled back after the test; the
		// taxonomy registered in this process is not, and WooCommerce refuses a slug whose taxonomy is registered.
		if ( 0 === wc_attribute_taxonomy_id_by_name( 'pa_cbuildfold' ) ) {
			unregister_taxonomy( 'pa_cbuildfold' );
			self::assertIsInt( wc_create_attribute( array( 'name' => 'Fold', 'slug' => 'cbuildfold' ) ) );
		}
		$panel = $this->panel( KitFactory::kit() );
		// The buttons carry the row's name as hidden text, not by aria-labelledby: Firefox's page crashed under axe when a
		// button named from the legend had been moved (D-120). From 1.6.0 each is a 24 pixel icon button, WordPress's
		// arrow drawn and its words hidden (the admin styling research's Should 5, D-1065).
		foreach ( array( 'up' => 'Move up', 'down' => 'Move down' ) as $control => $name ) {
			self::assertSame( 1, preg_match_all( '/<button type="button" class="cbuild-kit-move" data-cbuild-move="' . $control . '" id="cbuild-kit-slots-1-' . $control . '"><svg[^>]*aria-hidden="true"[^>]*><path d="[^"]+"\s*\/><\/svg><span class="screen-reader-text">' . $name . ' Slot: Trucks<\/span><\/button>/', $panel ), $control );
		}
		// Each slot is a closed card: its legend names the group for a screen reader, and its heading, the fold's summary,
		// shows the slot's label and how many a build takes, on the line its moves are on.
		self::assertSame( 1, preg_match_all( '/<legend id="cbuild-kit-slots-1-legend" class="screen-reader-text">Slot: Trucks<\/legend>/', $panel ) );
		self::assertSame( 1, preg_match_all( '/<details class="cbuild-kit-fold">\s*<summary id="cbuild-kit-slots-1-fold"><span class="cbuild-kit-slot__name">Trucks<\/span> <span class="cbuild-kit-slot__count">2 per build<\/span><\/summary>/', $panel ), 'fold' );
		self::assertSame( 7, preg_match_all( '/<fieldset id="cbuild-kit-slots-\d+" class="cbuild-kit-group cbuild-kit-row cbuild-kit-slot">/', $panel ), 'every saved slot is a card' );
		// The row that adds a slot is a card too, named for what it does, with no moves and nothing to count.
		self::assertSame( 1, preg_match_all( '/<fieldset id="cbuild-kit-slots-7" class="cbuild-kit-group cbuild-kit-slot">/', $panel ), 'the new slot' );
		self::assertSame( 1, preg_match_all( '/<summary id="cbuild-kit-slots-7-fold"><span class="cbuild-kit-slot__name">Add a slot<\/span><\/summary>/', $panel ), 'the new slot\'s heading' );
		// The words the tab's script writes the count in as the units are typed.
		self::assertSame( 1, preg_match_all( '/data-cbuild-per="%s per build"/', $panel ), 'the count\'s words' );
		// Minor 3 of Claude in Cowork's review: the fold of a slot's attribute values had the same name in every row.
		self::assertSame( 1, preg_match_all( '/id="cbuild-kit-slots-1-more"\s+aria-labelledby="cbuild-kit-slots-1-more cbuild-kit-slots-1-legend"/', $panel ), 'more' );
		self::assertSame( 0, preg_match_all( '/<button[^>]*data-cbuild-move[^>]*>[^<]*<\/button>/', $panel ), 'no button is left with the bare name' );
		self::assertSame( 0, preg_match_all( '/<button[^>]*data-cbuild-move[^>]*aria-labelledby/', $panel ), 'and none is named from the legend' );
		self::assertSame( 0, preg_match_all( '/<summary(?![^>]*aria-labelledby)[^>]*id="cbuild-kit-presets-\d+-fold"/', $panel ), 'no preset\'s fold is left with the bare name' );
	}

	// The 1.6.0 audit's S3-30 (D-1176): a label with a unit takes the unit's sign from one place, so a translation that
	// writes a sign its own way writes it so in every label, the Rules, Guides and Picture cards' among them.
	public function test_every_label_with_a_unit_takes_the_units_sign_as_it_is_translated(): void {
		$this->signedInAs( 'shop_manager' );
		$signs = static function ( string $translation, string $text, string $context ): string {
			$ours = array(
				'inches, in the label of a field'      => 'IN-SIGN',
				'millimetres, in the label of a field' => 'MM-SIGN',
			);
			return $ours[ $context ] ?? $translation;
		};
		add_filter( 'gettext_with_context_creative-skateboard-builder', $signs, 10, 3 );
		try {
			$panel = $this->panel( KitFactory::kit() );
		} finally {
			remove_filter( 'gettext_with_context_creative-skateboard-builder', $signs, 10 );
		}
		self::assertGreaterThan( 0, preg_match_all( '#<label\b[^>]*>([^<]*)</label>#', $panel, $labels ) );
		self::assertSame( array(), preg_grep( '#\((?:in|mm)\)\s*$#', $labels[1] ), 'no label keeps a sign of its own' );
		foreach ( array( 'Smallest wheel (MM-SIGN)', 'Largest wheel (MM-SIGN)', 'Deck width from (IN-SIGN)', 'Deck width to (IN-SIGN)', 'Wheelbase where a deck gives none (IN-SIGN)', 'Largest wheel on a low truck (MM-SIGN)', 'Allowed outside the maker&#039;s deck range (IN-SIGN)', 'Suggestion 1: the riser to suggest (IN-SIGN)' ) as $label ) {
			self::assertContains( $label, $labels[1], $label );
		}
	}

	// Cowork's review of 1.5.0, F1 (#200): each search's label has an ID, which the tab's script names WooCommerce's
	// box by, and no other field's label has one.
	public function test_each_searchs_label_has_an_id_that_names_the_box_woocommerce_draws(): void {
		$this->signedInAs( 'shop_manager' );
		$panel = $this->panel( KitFactory::kit() );
		foreach ( array( 'sources-categories' => 'Categories', 'sources-products' => 'Products', 'default' => 'Default part' ) as $field => $label ) {
			self::assertSame( 1, preg_match_all( '#<label for="cbuild-kit-slots-1-' . $field . '" id="cbuild-kit-slots-1-' . $field . '-label">' . $label . '</label>#', $panel ), $field );
		}
		self::assertSame( 1, preg_match_all( '#<label for="cbuild-kit-presets-0-picks-deck" id="cbuild-kit-presets-0-picks-deck-label">Deck</label>#', $panel ), 'a preset\'s part' );
		preg_match_all( '#<label for="[^"]+" id="([^"]+)-label">#', $panel, $labelled );
		preg_match_all( '#<select[^>]*class="short (?:wc-category-search|wc-taxonomy-term-search|wc-product-search)"[^>]*\sid="([^"]+)"#', $panel, $searches );
		self::assertNotSame( array(), $searches[1] );
		self::assertSame( $searches[1], $labelled[1], 'every search, and nothing else' );
		self::assertSame( 1, preg_match_all( '#<label for="cbuild-kit-slots-1-units">Units per build</label>#', $panel ), 'a field that is no search has no ID on its label' );
	}

	public function test_a_slot_is_removed_when_ticked_and_the_rows_keep_the_order_they_are_sent_in(): void {
		$this->signedInAs( 'shop_manager' );
		$kit  = KitFactory::kit();
		$sent = self::form();
		// Grip moved up to second, as the browser sends a moved row: its own index, in its new place.
		$sent['slots']              = array(
			0 => $sent['slots'][0],
			6 => $sent['slots'][6],
			1 => $sent['slots'][1],
			2 => $sent['slots'][2],
			3 => $sent['slots'][3] + array( 'remove' => '1' ),
			4 => $sent['slots'][4],
			5 => $sent['slots'][5],
			7 => array(
				'key'   => '',
				'kind'  => '',
				'label' => 'Shop sticker',
				'units' => '1',
			),
			8 => array(
				'key'   => '',
				'kind'  => '',
				'label' => '',
				'units' => '1',
			),
		);
		$this->send( $kit, $sent );
		self::assertSame( array(), self::notices() );
		self::assertSame(
			array( 'deck', 'grip', 'trucks', 'wheels', 'bearings', 'hardware', 'shop_sticker' ),
			array_column( self::stored( $kit->get_id() )[ Options::META_KIT_SLOTS ]['slots'], 'key' ),
			'risers removed, a new slot keyed from its label, and the empty row no slot'
		);
	}

	public function test_saving_says_which_parts_of_a_slot_have_no_set_size(): void {
		$this->signedInAs( 'shop_manager' );
		$wheels = new \WC_Product_Simple();
		$wheels->set_name( 'Wheels' );
		$wheels->set_regular_price( '40' );
		$wheels->set_status( 'publish' );
		$wheels->save();
		$kit                          = KitFactory::kit();
		$sent                         = self::form();
		$sent['slots'][2]['products'] = array( (string) $wheels->get_id() );
		$this->send( $kit, $sent );

		self::assertSame(
			array( '<a href="#cbuild-kit-slots-2-units">1 part the Wheels slot takes has no set size, so the builder cannot tell how many a build needs and does not offer it. Fill in Number in a set on its Part specs.</a>' ),
			self::notices()
		);
		self::assertSame( array( $wheels->get_id() ), self::stored( $kit->get_id() )[ Options::META_KIT_SLOTS ]['slots'][2]['sources']['products'], 'a note, not a refusal' );
	}

	// The options audit's C1 (D-652): a Question in each slot's row, after its Label, kept in `_cbuild_settings` by the
	// slot's key, so `_cbuild_slots` stays as 1.4.0 reads it; the builder's heading asks it. Saved through the product form.
	public function test_a_slots_question_is_typed_in_its_row_and_kept_in_the_settings(): void {
		$this->signedInAs( 'shop_manager' );
		$kit   = KitFactory::kit( 'Saved before 1.5.0', array( Options::META_KIT_SETTINGS => null ) );
		$panel = $this->panel( $kit );
		self::assertMatchesRegularExpression( '#<label for="cbuild-kit-slots-0-question">Question</label>#', $panel );
		self::assertMatchesRegularExpression( '#<input[^>]*id="cbuild-kit-slots-0-question"[^>]*>#', $panel );
		preg_match( '#<input[^>]*id="cbuild-kit-slots-0-question"[^>]*>#', $panel, $field );
		self::assertStringContainsString( 'name="cbuild_kit[slots][0][question]"', $field[0] );
		self::assertStringContainsString( 'maxlength="80"', $field[0] );
		self::assertStringContainsString( 'value=""', $field[0], 'a kit saved before 1.5.0 has none' );
		self::assertLessThan( strpos( $panel, 'id="cbuild-kit-slots-0-help"' ), strpos( $panel, 'id="cbuild-kit-slots-0-question"' ), 'before the help text' );
		self::assertGreaterThan( strpos( $panel, 'id="cbuild-kit-slots-0-label"' ), strpos( $panel, 'id="cbuild-kit-slots-0-question"' ), 'after the label' );
		// The walkthrough of M15, finding 18: the field stops at 80 characters, and now says so (D-774).
		self::assertStringContainsString( 'The heading of the slot&#039;s step, 80 characters at most. Left empty, the builder asks in its own words, such as &quot;Choose your deck&quot;.', $panel );

		$sent                             = self::form();
		$sent['slots'][0]['question']     = 'Which deck do you ride?';
		$sent['slots'][1]['question']     = '';
		$this->send( $kit, $sent );
		self::assertSame( array(), self::notices() );
		$stored = self::stored( $kit->get_id() );
		self::assertSame( array( 'deck' => 'Which deck do you ride?' ), $stored[ Options::META_KIT_SETTINGS ]['slot_questions'] ?? null );
		foreach ( $stored[ Options::META_KIT_SLOTS ]['slots'] as $slot ) {
			self::assertArrayNotHasKey( 'question', $slot, 'the slots document as 1.4.0 reads it' );
		}
		self::assertSame( 'Which deck do you ride?', $this->service( \CreativeBranding\SkateboardBuilder\Port\Kits::class )->kit( $kit->get_id() )?->settings->question( 'deck' ) );
		self::assertMatchesRegularExpression( '#<input[^>]*id="cbuild-kit-slots-0-question"[^>]*value="Which deck do you ride\?"#', $this->panel( $kit ) );

		$sent['slots'][0]['question'] = '';
		$this->send( $kit, $sent );
		self::assertArrayNotHasKey( 'slot_questions', self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ], 'emptied, the builder\'s words again' );
	}
}
