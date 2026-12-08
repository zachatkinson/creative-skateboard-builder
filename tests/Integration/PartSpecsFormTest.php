<?php
/**
 * The Part specs panel on the admin kit, on real WooCommerce.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Admin\Form\Field;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecsHooks;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecsPanel;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecTable;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\LayerImages;
use CreativeBranding\SkateboardBuilder\Port\SpecTables;
use CreativeBranding\SkateboardBuilder\Service\SpecIndexer;
use CreativeBranding\SkateboardBuilder\Service\SpecWriter;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\KitFactory;

/**
 * M15's "3. Part specs" (#156, D-621; docs/research/admin-ux-2026.md): the panel's server form, drawn inside the admin
 * kit, describes the part's kind's fields only, a measure as text with its unit after it, a value from elsewhere with
 * where it comes from, Rank and Not offered last in "In the builder", and a refusal on its field. The kit never sends
 * more than the server's form does (issue #23).
 */
final class PartSpecsFormTest extends IntegrationTestCase {

	private ?PartSpecsHooks $hooks = null;

	public function set_up(): void {
		parent::set_up();
		require_once WC_ABSPATH . 'includes/admin/class-wc-admin-meta-boxes.php';
		\WC_Admin_Meta_Boxes::$meta_box_errors = array();
	}

	public function tear_down(): void {
		unset( $_POST['cbuild_specs'], $_POST['cbuild_spec_table'], $_POST['cbuild_variation_specs'], $_POST['cbuild_variation_spec_table'], $_POST['cbuild_not_offered'], $_POST['cbuild_rank'], $_POST['cbuild_layer'], $_POST['product-type'], $GLOBALS['product_object'] );
		\WC_Admin_Meta_Boxes::$meta_box_errors = array();
		delete_option( Options::SETTINGS );
		parent::tear_down();
	}

	private function hooks(): PartSpecsHooks {
		if ( null === $this->hooks ) {
			$panel       = ( new PartSpecsPanel( $this->service( SpecWriter::class ), $this->service( SpecIndexer::class ), $this->service( SpecTables::class ), $this->service( Kits::class ) ) )->withImages( $this->service( LayerImages::class ) );
			$this->hooks = new PartSpecsHooks( static fn(): PartSpecsPanel => $panel );
		}
		return $this->hooks;
	}

	private function as( string $role ): int {
		$user = self::factory()->user->create( array( 'role' => $role ) );
		wp_set_current_user( $user );
		return $user;
	}

	/**
	 * A simple product with these fields of its own.
	 *
	 * @param array<string, string> $fields The fields.
	 */
	private static function simple( array $fields = array() ): \WC_Product_Simple {
		$product = new \WC_Product_Simple();
		$product->set_name( 'Part' );
		$product->set_regular_price( '10' );
		if ( array() !== $fields ) {
			$product->update_meta_data( Options::META_SPECS, $fields );
		}
		$product->save();
		return $product;
	}

	/**
	 * A variable product and one variation of it.
	 *
	 * @param array<string, string> $fields The parent's own fields.
	 * @return array{0: \WC_Product_Variable, 1: \WC_Product_Variation}
	 */
	private static function variable( array $fields = array() ): array {
		$parent = new \WC_Product_Variable();
		$parent->set_name( 'Trucks' );
		if ( array() !== $fields ) {
			$parent->update_meta_data( Options::META_SPECS, $fields );
		}
		$parent->save();
		$variation = new \WC_Product_Variation();
		$variation->set_parent_id( $parent->get_id() );
		$variation->set_regular_price( '30' );
		$variation->save();
		return array( $parent, $variation );
	}

	private function chart(): int {
		return $this->service( SpecTables::class )->create(
			'Independent',
			SpecTable::read(
				array(
					array(
						'size'  => '149',
						'specs' => array( 'axle_width' => '8.5' ),
					),
					array(
						'size'  => '159',
						'specs' => array( 'axle_width' => '8.75' ),
					),
				)
			)
		);
	}

	/**
	 * A kit whose trucks slot takes the Trucks category, and the category.
	 */
	private static function trucks(): int {
		$trucks                       = self::factory()->term->create(
			array(
				'taxonomy' => 'product_cat',
				'name'     => 'Trucks',
			)
		);
		$slots                        = KitDocuments::slots();
		$slots['slots'][1]['sources'] = array( 'categories' => array( $trucks ) );
		KitFactory::kit( 'Complete', array( Options::META_KIT_SLOTS => $slots ) );
		return $trucks;
	}

	private function panel( \WC_Product $product ): string {
		$GLOBALS['product_object'] = wc_get_product( $product->get_id() );
		ob_start();
		$this->hooks()->product();
		return (string) ob_get_clean();
	}

	private function fields( \WC_Product $variation, int $loop = 0 ): string {
		ob_start();
		$this->hooks()->variation( $loop, array(), get_post( $variation->get_id() ) );
		return (string) ob_get_clean();
	}

	/**
	 * The kit's forms in what was drawn, by id, as the script reads them.
	 *
	 * @return array<string, array{id: string, fields: list<array<string, mixed>>, cards: list<array<string, mixed>>, errors: array<string, string>, leave: bool}>
	 */
	private static function forms( string $html ): array {
		preg_match_all( '#<script type="application/json" class="cbuild-form__description">(.*?)</script>#s', $html, $found );
		$forms = array();
		foreach ( $found[1] as $json ) {
			$form = json_decode( $json, true );
			self::assertIsArray( $form );
			$forms[ $form['id'] ] = $form;
		}
		return $forms;
	}

	/**
	 * A form's field, by id.
	 *
	 * @param array{fields: list<array<string, mixed>>} $form The form.
	 * @return array<string, mixed>
	 */
	private static function field( array $form, string $id ): array {
		foreach ( $form['fields'] as $field ) {
			if ( $id === $field['id'] ) {
				return $field;
			}
		}
		self::fail( 'No field ' . $id );
	}

	/**
	 * The names of the controls a browser would send: those not disabled, and no box that is not ticked.
	 *
	 * @return list<string>
	 */
	private static function sent( string $html ): array {
		preg_match_all( '#<(?:input|select|textarea)\b[^>]*>#s', $html, $controls );
		$names = array();
		foreach ( $controls[0] as $control ) {
			$unticked = 1 === preg_match( '#\stype="checkbox"#', $control ) && 1 !== preg_match( '#\schecked=#', $control );
			if ( 1 === preg_match( '#\sname="([^"]+)"#', $control, $name ) && 1 !== preg_match( '#\sdisabled\b#', $control ) && ! $unticked ) {
				$names[] = $name[1];
			}
		}
		return $names;
	}

	/**
	 * Every control the server drew, named, sent or not.
	 *
	 * @return list<string>
	 */
	private static function named( string $html ): array {
		preg_match_all( '#<(?:input|select|textarea)\b[^>]*\sname="([^"]+)"#s', $html, $names );
		return $names[1];
	}

	public function test_a_part_of_a_kind_is_described_by_its_kinds_groups_each_a_card_and_in_the_builder_last(): void {
		$trucks = self::trucks();
		$chart  = $this->chart();
		$part   = self::simple( array( 'axle_width' => '8.2500' ) );
		wp_set_object_terms( $part->get_id(), array( $trucks ), 'product_cat' );
		$html  = $this->panel( $part );
		$forms = self::forms( $html );

		self::assertSame( array( 'cbuild-part-specs', 'cbuild-part-builder' ), array_keys( $forms ), 'the specs, then In the builder' );
		$specs = $forms['cbuild-part-specs'];
		self::assertSame( array( 'Trucks', 'Sold in sets', 'Picture' ), array_column( $specs['cards'], 'label' ), 'the slot\'s groups alone, open: the trucks\' slot takes two (issue #61); then the picture' );
		self::assertSame( array( true, true, true ), array_column( $specs['cards'], 'open' ) );
		// The admin styling research's Should 6 (D-1066): paired measurements side by side, and the Picture a card of
		// the kit, its body as the server drew it, with the thumbnail and the Choose and Remove buttons.
		self::assertSame( array( array( 'deck_min', 'deck_max' ), array( 'truck_height', 'height_class' ) ), $specs['cards'][0]['pairs'] );
		self::assertArrayNotHasKey( 'pairs', $specs['cards'][1], 'a group of one has nothing to pair' );
		self::assertSame( array( 'picture' ), $specs['cards'][2]['fields'] );
		self::assertSame( 'cbuild-spec-layer-picture', self::field( $specs, 'picture' )['drawn'] );
		// The product screen warns only for the title and the description, so the kit warns for the specs (#201).
		self::assertTrue( $specs['leave'], 'the kit warns before the page is left with a change' );

		$axle = self::field( $specs, 'axle_width' );
		self::assertSame( 'Axle width', $axle['label'], 'the unit is not in the label' );
		self::assertSame( 'in', $axle['suffix'], 'it is after the field' );
		self::assertSame( 'text', $axle['type'], 'a measure takes a fraction, so it is text' );
		self::assertSame( '8.25', $axle['value'] );
		self::assertSame( 'cbuild_specs[axle_width]', $axle['name'] );
		self::assertSame( 'mm', self::field( $specs, 'truck_height' )['suffix'] );

		$plate = self::field( $specs, 'baseplate' );
		self::assertSame( 'select', $plate['control'] );
		self::assertSame( array( '', 'new_school', 'old_school', 'both' ), array_column( $plate['elements'], 'value' ), 'Not set first, as the server\'s select' );
		$chosen = self::field( $specs, 'chart' );
		self::assertSame( 'select', $chosen['control'] );
		self::assertContains(
			array(
				'value' => $chart . ':149',
				'label' => 'Independent, size 149',
			),
			$chosen['elements'],
			'each chart\'s sizes, named with the chart, as a select has no groups'
		);

		$builder = $forms['cbuild-part-builder'];
		self::assertTrue( $builder['leave'], 'and for In the builder' );
		self::assertSame( array( 'not_offered', 'rank' ), array_column( $builder['fields'], 'id' ) );
		self::assertSame(
			array(
				array(
					'id'      => 'builder',
					'label'   => 'In the builder',
					'fields'  => array( 'not_offered', 'rank' ),
					'open'    => false,
					'summary' => '',
				),
			),
			$builder['cards'],
			'shut, as neither is set'
		);
		self::assertSame( 'boolean', self::field( $builder, 'not_offered' )['type'] );
		$rank = self::field( $builder, 'rank' );
		self::assertSame( 'integer', $rank['type'] );
		self::assertSame(
			array(
				'min' => 0,
				'max' => 999999999,
			),
			$rank['rules']
		);
		foreach ( array_merge( $specs['fields'], $builder['fields'] ) as $field ) {
			self::assertLessThanOrEqual( Field::HELP_LIMIT, mb_strlen( (string) ( $field['description'] ?? '' ) ), $field['id'] );
		}

		// The server's controls keep their ids, which the Catalogue check's links name (D-083).
		self::assertStringContainsString( 'id="cbuild-spec-axle-width"', $html );
		self::assertStringContainsString( 'id="cbuild-spec-not-offered"', $html );
		// And the Layer image is drawn inside the specs' form, which the kit moves into its card: the ID field, which the
		// script hides where it opens the Media Library, the Choose and Remove buttons, and the note.
		self::assertMatchesRegularExpression( '#data-cbuild-form="cbuild-part-specs".*<details class="cbuild-layer" open>\s*<summary>Picture</summary>\s*<div class="cbuild-layer__body" id="cbuild-spec-layer-picture">.*</details>\s*</div></div>.*data-cbuild-form="cbuild-part-builder"#s', $html );
		self::assertMatchesRegularExpression( '#<button type="button" class="button-link cbuild-layer__remove" data-cbuild-remove-layer="cbuild-spec-layer" hidden>Remove the image for [^<]+</button>#', $html );
	}

	public function test_a_part_of_no_known_kind_has_every_group_a_card_shut_unless_it_holds_something(): void {
		$deck  = self::simple( array( 'deck_width' => '8.2500' ) );
		$specs = self::forms( $this->panel( $deck ) )['cbuild-part-specs'];
		self::assertSame( array( 'Deck', 'Trucks', 'Wheels', 'Risers', 'Hardware', 'Bearings', 'Grip tape', 'Sold in sets', 'Picture' ), array_column( $specs['cards'], 'label' ), 'before the shop\'s first kit, every group, as the page has them, then the picture (D-1066)' );
		self::assertSame( array( true, false, false, false, false, false, false, false, false ), array_column( $specs['cards'], 'open' ), 'the picture shut, as a part no kit draws has no image' );
		self::assertSame( array( array( 'deck_width', 'deck_length' ), array( 'nose_length', 'tail_length' ) ), $specs['cards'][0]['pairs'], 'a deck\'s width and length side by side, and its nose and tail' );
		self::assertSame( '°', self::field( $specs, 'kick_angle' )['suffix'] );
		self::assertArrayNotHasKey( 'suffix', self::field( $specs, 'set_size' ), 'a count has no unit' );

		$builder = self::forms( $this->panel( self::simple() ) )['cbuild-part-builder'];
		self::assertFalse( $builder['cards'][0]['open'] );
		$ticked = self::simple();
		$ticked->update_meta_data( Options::META_NOT_OFFERED, 'yes' );
		$ticked->update_meta_data( Options::META_RANK, '7' );
		$ticked->save();
		$builder = self::forms( $this->panel( $ticked ) )['cbuild-part-builder'];
		self::assertTrue( $builder['cards'][0]['open'], 'open where the part is kept out or has a rank, so it is seen' );
		self::assertSame( '1', self::field( $builder, 'not_offered' )['value'] );
		self::assertSame( '7', self::field( $builder, 'rank' )['value'] );
	}

	public function test_a_value_a_chart_gives_is_read_only_with_where_it_comes_from_and_a_parents_is_the_placeholder(): void {
		update_option(
			Options::SETTINGS,
			array(
				'attribute_mapping' => array(
					array(
						'attribute' => 'Length',
						'spec'      => 'deck_length',
						'unit'      => '',
					),
				),
			)
		);
		$chart                  = $this->chart();
		[ $parent, $variation ] = self::variable(
			array(
				'deck_width' => '8.2500',
				'baseplate'  => 'both',
			)
		);
		$parent->update_meta_data( Options::META_RANK, '4' );
		$length = new \WC_Product_Attribute();
		$length->set_name( 'Length' );
		$length->set_options( array( '32' ) );
		$length->set_variation( false );
		$parent->set_attributes( array_merge( array_values( $parent->get_attributes() ), array( $length ) ) );
		$parent->save();
		$variation->update_meta_data(
			Options::META_SPEC_TABLE,
			array(
				'table' => $chart,
				'size'  => '149',
			)
		);
		$variation->save();
		$forms = self::forms( $this->fields( wc_get_product( $variation->get_id() ), 2 ) );
		$specs = $forms['cbuild-part-specs-2'];

		// The chart outranks the part's own field (the standard order: chart, field, attribute), so typing changes nothing.
		$axle = self::field( $specs, 'axle_width' );
		self::assertTrue( $axle['readOnly'] );
		self::assertSame( '8.5', $axle['value'] );
		self::assertSame( 'In use: 8.5 in, from Independent\'s chart, size 149.', $axle['source'] );
		self::assertSame( 'cbuild_variation_specs[2][axle_width]', $axle['name'] );

		// The parent's value is what an empty field takes: its placeholder, and the field can still be filled in.
		$width = self::field( $specs, 'deck_width' );
		self::assertSame( '8.25', $width['placeholder'] );
		self::assertSame( '', $width['value'] );
		self::assertArrayNotHasKey( 'readOnly', $width );
		self::assertSame( 'In use: 8.25 in, from the parent product.', $width['description'] );
		// An attribute is outranked by the part's own field, so it is a placeholder too.
		$long = self::field( $specs, 'deck_length' );
		self::assertSame( '32', $long['placeholder'] );
		self::assertArrayNotHasKey( 'readOnly', $long );
		// A choice has no placeholder; it says where its value comes from.
		$plate = self::field( $specs, 'baseplate' );
		self::assertArrayNotHasKey( 'placeholder', $plate );
		self::assertSame( 'In use: Both, from the parent product.', $plate['description'] );
		// The rank's too.
		self::assertSame( '4', self::field( $forms['cbuild-part-builder-2'], 'rank' )['placeholder'] );

		// With the part's own field first, the chart is outranked, and its value is the placeholder.
		update_option( Options::SETTINGS, array( 'source_order' => array( 'field', 'table', 'attribute' ) ) );
		$this->hooks = null;
		$axle        = self::field( self::forms( $this->fields( wc_get_product( $variation->get_id() ), 2 ) )['cbuild-part-specs-2'], 'axle_width' );
		self::assertArrayNotHasKey( 'readOnly', $axle );
		self::assertSame( '8.5', $axle['placeholder'] );
	}

	public function test_a_refusal_is_shown_on_its_field_when_the_panel_is_next_drawn_for_who_sent_it_once(): void {
		$this->as( 'shop_manager' );
		$deck                  = self::simple( array( 'deck_width' => '8.2500' ) );
		$_POST['cbuild_specs'] = wp_slash( array( 'deck_length' => '<b>long</b>' ) );
		$product               = wc_get_product( $deck->get_id() );
		$this->hooks()->saveProduct( $product );
		$product->save();

		$html  = $this->panel( $deck );
		$specs = self::forms( $html )['cbuild-part-specs'];
		self::assertSame( array( 'deck_length' => 'Deck length was not saved: "long" is not a measurement. Use a number, or a fraction such as 8 1/4.' ), $specs['errors'] );
		self::assertStringContainsString( '<a href="#cbuild-spec-deck-length" data-cbuild-field="deck_length">Deck length was not saved', $html, 'the kit\'s summary links to the server\'s control with no script, and says the label once (the walkthrough of M15, finding 11)' );
		$summary = self::summary( $html );
		self::assertSame( '-1', $summary->get_attribute( 'tabindex' ) );
		self::assertTrue( $summary->get_attribute( 'hidden' ), "hidden: WooCommerce's notice names the refusal (D-772)" );
		self::assertStringNotContainsString( '<b>long', $html );
		self::assertSame( array(), self::forms( $this->panel( $deck ) )['cbuild-part-specs']['errors'], 'shown once' );

		// Kept for who sent it alone.
		$this->hooks()->saveProduct( wc_get_product( $deck->get_id() ) );
		$this->as( 'shop_manager' );
		self::assertSame( array(), self::forms( $this->panel( $deck ) )['cbuild-part-specs']['errors'] );

		// A chart that is gone is refused on the chart's field, and a save that refuses nothing keeps nothing.
		$_POST['cbuild_specs']      = wp_slash( array() );
		$_POST['cbuild_spec_table'] = '999999:149';
		$this->hooks()->saveProduct( wc_get_product( $deck->get_id() ) );
		$_POST['cbuild_spec_table'] = '';
		$this->hooks()->saveProduct( wc_get_product( $deck->get_id() ) );
		self::assertSame( array(), self::forms( $this->panel( $deck ) )['cbuild-part-specs']['errors'] );
		$_POST['cbuild_spec_table'] = '999999:149';
		$this->hooks()->saveProduct( wc_get_product( $deck->get_id() ) );
		self::assertSame( array( 'chart' ), array_keys( self::forms( $this->panel( $deck ) )['cbuild-part-specs']['errors'] ) );

		// A variation's, on its own field.
		[ , $variation ]                 = self::variable();
		$_POST['cbuild_variation_specs'] = wp_slash( array( 4 => array( 'wheel_diameter' => 'big' ) ) );
		$this->hooks()->saveVariation( wc_get_product( $variation->get_id() ), 4 );
		$errors = self::forms( $this->fields( wc_get_product( $variation->get_id() ), 4 ) )['cbuild-part-specs-4']['errors'];
		self::assertSame( array( 'wheel_diameter' => 'Wheel diameter was not saved: "big" is not a measurement. Use a number, or a fraction such as 8 1/4.' ), $errors, 'without the notice\'s "Variation #": the field is the variation\'s' );
	}

	public function test_a_hostile_post_saves_nothing_it_should_not_and_keeps_only_words_it_wrote(): void {
		$this->as( 'shop_manager' );
		$deck                       = self::simple( array( 'deck_width' => '8.2500' ) );
		$_POST['product-type']      = 'simple';
		$_POST['cbuild_specs']      = wp_slash(
			array(
				'deck_width'  => array( '9' ),
				'deck_length' => '33',
				'unknown'     => '1',
				'<b>'         => 'x',
			)
		);
		$_POST['cbuild_spec_table'] = array( 'not', 'a', 'chart' );
		$_POST['cbuild_not_offered'] = '2';
		$_POST['cbuild_rank']       = '-1';
		$_POST['cbuild_layer']      = array( '5' );
		$product                    = wc_get_product( $deck->get_id() );
		$this->hooks()->saveProduct( $product );
		$product->save();
		$saved = wc_get_product( $deck->get_id() );
		self::assertSame(
			array(
				'deck_width'  => '8.2500',
				'deck_length' => '33.0000',
			),
			$saved->get_meta( Options::META_SPECS, true ),
			'an array where a value goes is not sent, and a key that is no spec is dropped'
		);
		self::assertSame( '', $saved->get_meta( Options::META_NOT_OFFERED, true ), 'only 1 ticks the box' );
		self::assertSame( '', $saved->get_meta( Options::META_RANK, true ), 'a rank below zero is not saved' );
		self::assertSame( '', $saved->get_meta( Options::META_LAYER, true ) );
		self::assertSame( array(), self::forms( $this->panel( $deck ) )['cbuild-part-specs']['errors'] );

		// Who cannot edit products saves nothing, and has nothing kept.
		$this->as( 'customer' );
		$_POST['cbuild_specs'] = wp_slash( array( 'deck_width' => 'wide' ) );
		$product               = wc_get_product( $deck->get_id() );
		$this->hooks()->saveProduct( $product );
		$product->save();
		self::assertSame( '8.2500', wc_get_product( $deck->get_id() )->get_meta( Options::META_SPECS, true )['deck_width'] );
		self::assertFalse( get_transient( Options::TRANSIENT_PREFIX . 'part_refused_' . $deck->get_id() . '_' . get_current_user_id() ) );
	}

	// The kit turns on only the control it writes into (D-620), so a chart chosen in a closed group is sent alone, with
	// none of its group's fields beside it, as the server's form never sent it.
	public function test_a_chart_sent_without_its_groups_fields_is_saved_for_a_part_and_a_variation(): void {
		$this->as( 'shop_manager' );
		$chart                      = $this->chart();
		$deck                       = self::simple( array( 'deck_width' => '8.2500' ) );
		$_POST['cbuild_spec_table'] = $chart . ':149';
		$product                    = wc_get_product( $deck->get_id() );
		$this->hooks()->saveProduct( $product );
		$product->save();
		$saved = wc_get_product( $deck->get_id() );
		self::assertSame(
			array(
				'table' => $chart,
				'size'  => '149',
			),
			$saved->get_meta( Options::META_SPEC_TABLE, true )
		);
		self::assertSame( array( 'deck_width' => '8.2500' ), $saved->get_meta( Options::META_SPECS, true ), 'its fields left as they were' );

		[ , $variation ]                      = self::variable();
		$_POST['cbuild_variation_spec_table'] = array( 5 => $chart . ':159' );
		$this->hooks()->saveVariation( $variation, 5 );
		$variation->save();
		self::assertSame( '159', wc_get_product( $variation->get_id() )->get_meta( Options::META_SPEC_TABLE, true )['size'] );
	}

	/**
	 * Issue #23 and the brief's constraint: the kit writes only into the server's own controls, and the mount adds
	 * none, so what a part or a variation sends with the kit is what the server's form sends without it.
	 */
	public function test_the_kit_names_only_the_servers_controls_and_adds_none_so_the_form_sends_no_more(): void {
		[ $parent, $variation ] = self::variable();
		$fields                 = $this->fields( $variation );
		self::assertSame( array(), self::sent( $fields ), 'a variation with no specs sends nothing' );
		self::assertSame( array(), self::sent( $this->panel( $parent ) ) );
		$deck  = self::simple( array( 'wheel_diameter' => '54.0000' ) );
		$panel = $this->panel( $deck );
		self::assertSame( array( 'cbuild_specs[wheel_diameter]', 'cbuild_specs[wheel_width]', 'cbuild_specs[bearings_included]' ), self::sent( $panel ), 'its open group alone, as before the kit' );

		foreach ( array( $fields, $panel, $this->panel( $parent ) ) as $html ) {
			foreach ( self::forms( $html ) as $form ) {
				foreach ( $form['fields'] as $field ) {
					if ( 'drawn' === ( $field['control'] ?? '' ) ) {
						// A part the server drew posts its own controls, which the kit writes nothing into (D-1066).
						continue;
					}
					self::assertContains( $field['name'], self::named( $html ), 'the kit writes into a control the server drew: ' . $field['name'] );
				}
			}
		}
		self::assertSame( 30, substr_count( $fields, ' disabled' ), 'every closed field still drawn disabled, the bushings\' colour from 1.8.0 among them (D-2011)' );
	}
}
