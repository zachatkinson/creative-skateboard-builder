<?php
/**
 * The presets section of the kit's Build tab.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Fields;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Presets;
use CreativeBranding\SkateboardBuilder\Service\BuildState;
use CreativeBranding\SkateboardBuilder\Service\SpecIndexer;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\BuildTabCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\KitFactory;
use CreativeBranding\SkateboardBuilder\Tests\Support\LayerFiles;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab;

/**
 * Spec, Presets: a preset saved only when its slots take its parts, its photo field, and presets that name a part
 * the shop hides kept and named. Roadmap, milestone 4: "up to six presets".
 *
 * Through the tab, {@see BuildTab}; from BuildTabTest, split by job (D-3466).
 */
final class BuildTabPresetsTest extends BuildTabCase {

	public function test_a_preset_is_saved_only_when_its_slots_take_its_parts(): void {
		$this->signedInAs( 'shop_manager' );
		$deck = new \WC_Product_Simple();
		$deck->set_name( 'Plain deck' );
		$deck->set_regular_price( '60' );
		$deck->set_status( 'publish' );
		$deck->save();
		$kit = KitFactory::kit();

		// One slot, which names no product.
		$sent = self::form(
			array(
				'slots'   => array(
					array(
						'key'      => 'deck',
						'label'    => 'Deck',
						'required' => '1',
						'units'    => '1',
					),
				),
				'presets' => array(
					array(
						'name'  => 'Street',
						'picks' => array( 'deck' => (string) $deck->get_id() ),
					),
					array( 'name' => 'Empty' ),
				),
			)
		);
		$this->send( $kit, $sent );
		self::assertSame( array(), self::stored( $kit->get_id() )[ Options::META_KIT_PRESETS ]['presets'], 'no preset is saved' );
		self::assertCount( 1, self::stored( $kit->get_id() )[ Options::META_KIT_SLOTS ]['slots'], 'the slots are' );
		self::assertSame(
			array(
				'<a href="#cbuild-kit-presets-1-picks-deck">The kit&#039;s presets were not saved. The Build tab shows them as you typed them, with what to put right.</a>',
				'<a href="#cbuild-kit-presets-1-picks-deck">Preset 2, Deck: choose a part. A build must have one.</a>',
			),
			self::notices()
		);
		$panel = $this->panel( $kit );
		self::assertMatchesRegularExpression( '/id="cbuild-kit-presets-1-picks-deck"[^>]*aria-invalid="true"/', $panel );
		self::assertStringContainsString( '<option value="' . $deck->get_id() . '" selected="selected">Plain deck (#' . $deck->get_id() . ')</option>', $panel, 'the part typed is still chosen' );

		// The second preset dropped, the first names a part its slot does not take.
		\WC_Admin_Meta_Boxes::$meta_box_errors = array();
		unset( $sent['presets'][1] );
		$this->send( $kit, $sent );
		self::assertSame( '<a href="#cbuild-kit-presets-0-picks-deck">Preset 1, Deck: Plain deck (#' . $deck->get_id() . ') is not a part the Deck slot takes, or it cannot be bought now.</a>', self::notices()[1] );

		// Named in the slot it is one, but the rules cannot check a deck that gives no width.
		\WC_Admin_Meta_Boxes::$meta_box_errors = array();
		$sent['slots'][0]['products']          = array( (string) $deck->get_id() );
		$this->send( $kit, $sent );
		self::assertSame( '<a href="#cbuild-kit-presets-0-picks-deck">Preset 1, Deck: Plain deck (#' . $deck->get_id() . ') lacks a spec that the rule &quot;Grip tape covers the deck&quot; reads, so the builder does not offer it. Fill it in on its Part specs.</a>', self::notices()[1] );
		self::assertSame( array(), self::stored( $kit->get_id() )[ Options::META_KIT_PRESETS ]['presets'] );

		// With its specs, the preset saves.
		\WC_Admin_Meta_Boxes::$meta_box_errors = array();
		$deck->update_meta_data(
			Options::META_SPECS,
			array(
				'deck_width'  => '8.25',
				'deck_length' => '32',
			)
		);
		$deck->save();
		$this->service( SpecIndexer::class )->index( $deck->get_id() );
		$this->send( $kit, $sent );
		self::assertSame( array(), self::notices() );
		$stored = self::stored( $kit->get_id() );
		self::assertSame(
			array(
				array(
					'name'  => 'Street',
					'picks' => array( 'deck' => $deck->get_id() ),
				),
			),
			$stored[ Options::META_KIT_PRESETS ]['presets']
		);
		self::assertSame( array( 'products' => array( $deck->get_id() ) ), $stored[ Options::META_KIT_SLOTS ]['slots'][0]['sources'] );
		$panel = $this->panel( $kit );
		self::assertMatchesRegularExpression( '/id="cbuild-kit-slots-0-sources-products"[^>]*multiple="multiple"[^>]*>\s*<option value="' . $deck->get_id() . '" selected="selected">/', $panel );
	}

	// D-252: a preset's Photo, by its media library ID, with the modal's button where the page has it.
	public function test_a_presets_photo_is_a_field_with_a_choose_button_and_its_preview(): void {
		$this->signedInAs( 'shop_manager' );
		$photo = LayerFiles::photo();
		$kit   = KitFactory::kit(
			'Complete',
			array(
				Options::META_KIT_PRESETS => array(
					'schema_version' => 1,
					'presets'        => array(
						array(
							'name'  => 'Street',
							'picks' => array( 'deck' => 1 ),
							'image' => $photo,
						),
					),
				),
			)
		);
		$panel = $this->panel( $kit );
		self::assertMatchesRegularExpression( '/<input\s[^>]*id="cbuild-kit-presets-0-image"[^>]*name="cbuild_kit\[presets\]\[0\]\[image\]"[^>]*value="' . $photo . '"/s', $panel );
		self::assertMatchesRegularExpression( '/<button type="button" class="button cbuild-layer__choose" hidden data-cbuild-layer="cbuild-kit-presets-0-image"/', $panel, 'the button the script shows' );
		self::assertMatchesRegularExpression( '/id="cbuild-kit-presets-0-image-preview"><img alt="" width="60" height="60" src="[^"]+canola[^"]*"/', $panel, 'and what it is' );
		self::assertMatchesRegularExpression( '/id="cbuild-kit-presets-1-image-preview"><img alt="" width="60" height="60" src="" hidden/', $panel, 'an empty row has no preview' );
		// Each named for its preset, so six buttons are not six of one name (the auditor's M10 review, 14).
		self::assertStringContainsString( 'aria-label="Choose a photo for Preset 2"', $panel );
		self::assertStringContainsString( 'data-cbuild-layer="cbuild-kit-presets-0-image" data-cbuild-title="Choose a photo" aria-label="Choose a photo for Street" data-cbuild-types="image/jpeg,image/png,image/webp,image/avif"', $panel, 'the modal\'s filter, from the field' );
	}

	// The 1.13.0 whole read's F7-6 (D-4004): the modal's filter for a preset's photo is the field description's, as a
	// layer image's is, not a list only the template holds.
	public function test_a_presets_photo_field_names_the_types_its_modal_offers(): void {
		$groups = ( new Presets( new Fields() ) )->groups( array(), array(), array() );
		$photo  = array_values( array_filter( $groups[1]['fields'], static fn( array $field ): bool => 'cbuild-kit-presets-0-image' === $field['id'] ) );
		self::assertSame( array( 'image/jpeg', 'image/png', 'image/webp', 'image/avif' ), $photo[0]['choose']['types'] ?? null );
	}

	/**
	 * Issue #62 (Cowork, on the demo): the test kit's presets name trucks the shop hides, so every save said the
	 * presets were not saved, though nothing in them had changed and nothing was lost. Presets sent as they are
	 * stored are kept without a failure, and the tab says which preset holds which part the slot doesn't offer now.
	 * A preset that was edited is still held to the slots.
	 */
	public function test_unchanged_presets_naming_a_part_the_shop_hides_are_kept_and_named_not_refused(): void {
		$this->signedInAs( 'shop_manager' );
		$deck = new \WC_Product_Simple();
		$deck->set_name( 'Plain deck' );
		$deck->set_regular_price( '60' );
		$deck->set_status( 'publish' );
		$deck->update_meta_data(
			Options::META_SPECS,
			array(
				'deck_width'  => '8.25',
				'deck_length' => '32',
			)
		);
		$deck->save();
		$this->service( SpecIndexer::class )->index( $deck->get_id() );
		$kit  = KitFactory::kit();
		$sent = self::form(
			array(
				'slots'   => array(
					array(
						'key'      => 'deck',
						'label'    => 'Deck',
						'required' => '1',
						'units'    => '1',
						'products' => array( (string) $deck->get_id() ),
					),
				),
				'presets' => array(
					array(
						'name'  => 'Street',
						'picks' => array( 'deck' => (string) $deck->get_id() ),
					),
				),
			)
		);
		$this->send( $kit, $sent );
		self::assertSame( array(), self::notices(), 'saved as a preset that fits' );
		$saved = self::stored( $kit->get_id() )[ Options::META_KIT_PRESETS ];

		// The shop hides the deck, and saves the kit again with nothing changed.
		$deck->set_catalog_visibility( 'hidden' );
		$deck->save();
		\WC_Admin_Meta_Boxes::$meta_box_errors = array();
		$this->send( $kit, $sent );
		self::assertSame(
			array( '<a href="#cbuild-kit-presets-0-picks-deck">Street holds Plain deck (#' . $deck->get_id() . '), which the Deck slot doesn&#039;t offer now. The preset is kept, hidden from shoppers until the part is offered again, and the Catalogue check lists it.</a>' ),
			self::notices(),
			'that alone: no "not saved"'
		);
		// The 1.6.0 audit's S11-1: the notice says what the builder does, which is not to show the preset (#104).
		self::assertSame( array(), $this->service( BuildState::class )->of( $kit->get_id(), array() )?->shownPresets(), 'hidden, as the notice says' );
		self::assertSame( $saved, self::stored( $kit->get_id() )[ Options::META_KIT_PRESETS ], 'the presets are as they were' );

		// Edited, it is held to the slots as before.
		\WC_Admin_Meta_Boxes::$meta_box_errors = array();
		$sent['presets'][0]['name']            = 'Street, edited';
		$this->send( $kit, $sent );
		self::assertStringContainsString( 'The kit&#039;s presets were not saved.', implode( ' ', self::notices() ) );
		self::assertSame( $saved, self::stored( $kit->get_id() )[ Options::META_KIT_PRESETS ] );
	}
}
