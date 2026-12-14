<?php
/**
 * The Build tab's Layout card.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Fields;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Layout;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Page;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Switches;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\ThreeCard;
use CreativeBranding\SkateboardBuilder\Front\BuilderPlace;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeBuilderPosts;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use PHPUnit\Framework\TestCase;

/**
 * The 1.6.0 audit's S13-3: the Layout card under mutation testing. Four choices of how the builder is laid out, the
 * builder's page where one is known, the start button and smart swaps, then the switches; its summary says how the
 * board is shown.
 */
final class LayoutTest extends TestCase {

	/**
	 * The card's form, its fields as the script reads them by ID.
	 *
	 * @param array<string, mixed> $document The kit's layout.
	 * @param array<string, mixed> $settings The kit's settings.
	 * @return array{fields: array<string, array<string, mixed>>, card: array<string, mixed>}
	 */
	private static function form( array $document, array $settings ): array {
		$form   = ( new Layout( new Fields(), null ) )->form( $document, $settings, 7 );
		$fields = array();
		foreach ( $form['fields'] as $field ) {
			$fields[ (string) $field->toArray()['id'] ] = $field->toArray() + array( 'at' => $field->controlId() );
		}
		return array(
			'fields' => $fields,
			'card'   => $form['card']->toArray(),
		);
	}

	// #294 (D-2731): where no image editor of the site saves a type a shopper may upload, the Layout card says so under
	// Your own graphic, in the admin kit's form and the form with no script; where each is saved, nothing is said.
	public function test_where_no_editor_saves_a_type_the_card_says_so_under_your_own_graphic(): void {
		$layout = new Layout( new Fields(), null, array( GraphicType::Png ) );
		$form   = $layout->form( array(), array(), 7 );
		$fields = array();
		foreach ( $form['fields'] as $field ) {
			$fields[ (string) $field->toArray()['id'] ] = $field->toArray();
		}
		$said = 'No image editor on this site can save a PNG image, so a shopper who uploads one as their own graphic is refused every time. Ask your host to turn on PHP\'s Imagick or GD extension. An image plugin\'s own editor is used only where it extends WordPress\'s Imagick or GD editor.';
		self::assertSame( array( ...Switches::ids(), 'graphic_editor_said', 'layout_said' ), array_slice( array_keys( $fields ), 7 ), 'from 1.11.0 after Use the shop\'s defaults (#347, D-3270)' );
		self::assertSame( array( 'Image editor', $said, true ), array( $fields['graphic_editor_said']['label'], $fields['graphic_editor_said']['value'] ?? null, $fields['graphic_editor_said']['readOnly'] ?? null ) );
		self::assertContains( 'graphic_editor_said', $form['card']->toArray()['fields'] );
		$switches = $layout->groups( array(), array(), 7 )[3]['fields'];
		self::assertSame( 'A deck whose Part specs take your own graphic lets the shopper upload an image of their own and order it printed on that deck, once they confirm its proof. ' . $said, $switches[6]['note'] );
		self::assertSame( 'A card whose part a suggested build uses says which, such as "Picked for Street". Off, no card says it.', $switches[1]['note'], 'said under Your own graphic alone' );
		self::assertNotContains( 'graphic_editor_said', self::form( array(), array() )['card']['fields'], 'nothing where each type is saved' );
	}

	public function test_each_choice_is_named_for_the_owner(): void {
		self::assertSame(
			array( 'Stage side on a desktop', 'Board size on a desktop', 'Search in the steps', 'Motion', 'Show "Build a complete with this deck" on its parts\' pages', 'Offer smart swaps' ),
			array_map( array( Layout::class, 'label' ), array( 'stage_side', 'board_size', 'search', 'motion', 'start_button', 'swaps' ) )
		);
	}

	public function test_the_card_holds_the_layout_the_start_button_swaps_and_the_switches(): void {
		$form = self::form( array(), array() );
		// From 1.11.0 Use the shop's defaults before the first feature (#347, D-3270).
		self::assertSame( array( 'stage_side', 'board_size', 'search', 'motion', 'follow_shop', 'start_button', 'swaps', ...Switches::ids(), 'layout_said' ), array_keys( $form['fields'] ) );
		self::assertSame( 'layout_card', $form['card']['id'] );
		self::assertSame( 'Layout', $form['card']['label'] );
		self::assertSame( array( 'stage_side', 'board_size', 'search', 'motion', 'follow_shop', 'start_button', 'swaps', ...Switches::ids() ), $form['card']['fields'] );
		self::assertSame( 'layout_said', $form['card']['summary'] );
		self::assertSame( 'Layout', $form['fields']['layout_said']['label'] );
	}

	public function test_each_layout_choice_is_drawn_with_its_choices_and_the_kits_value_or_the_first(): void {
		$fields = self::form(
			array(
				'stage_side' => 'right',
				'search'     => 'own',
				'motion'     => 3,
			),
			array()
		)['fields'];
		self::assertSame( array( 'right', 'large', 'own', 'playful' ), array( $fields['stage_side']['value'], $fields['board_size']['value'], $fields['search']['value'], $fields['motion']['value'] ) );
		self::assertSame( array( 'radio', 'radio', 'select', 'select' ), array( $fields['stage_side']['control'], $fields['board_size']['control'], $fields['search']['control'], $fields['motion']['control'] ) );
		self::assertSame( array( 'cbuild_kit[layout][stage_side]', 'cbuild_kit[layout][board_size]', 'cbuild_kit[layout][search]', 'cbuild_kit[layout][motion]' ), array( $fields['stage_side']['name'], $fields['board_size']['name'], $fields['search']['name'], $fields['motion']['name'] ) );
		self::assertSame( array( 'cbuild-kit-layout-stage-side', 'cbuild-kit-layout-board-size', 'cbuild-kit-layout-search', 'cbuild-kit-layout-motion' ), array( $fields['stage_side']['at'], $fields['board_size']['at'], $fields['search']['at'], $fields['motion']['at'] ) );
		self::assertSame( Layout::label( 'board_size' ), $fields['board_size']['label'] );
		self::assertSame( 'text', $fields['motion']['type'] );
		self::assertSame(
			array(
				array( 'left', 'right' ),
				array( 'large', 'balanced' ),
				array( 'creative_search', 'own' ),
				array( 'playful', 'subtle' ),
			),
			array_map( static fn( string $key ): array => array_column( (array) $fields[ $key ]['elements'], 'value' ), array( 'stage_side', 'board_size', 'search', 'motion' ) )
		);
		self::assertSame( array( 'Large, 60% of the width', 'Balanced, 50% of the width' ), array_column( (array) $fields['board_size']['elements'], 'label' ) );
		self::assertArrayNotHasKey( 'description', $fields['stage_side'], 'no help where there is nothing to add' );
		self::assertArrayNotHasKey( 'description', $fields['board_size'] );
		self::assertSame( 'Creative Search corrects typing errors and ranks matches. The builder\'s own matches the words as typed.', $fields['search']['description'] );
		self::assertSame( 'A shopper whose device asks for less motion always sees fades.', $fields['motion']['description'] );
	}

	public function test_the_start_button_and_swaps_are_on_unless_the_kit_says_off(): void {
		$on = self::form( array(), array() )['fields'];
		self::assertSame( array( '1', '1' ), array( $on['start_button']['value'], $on['swaps']['value'] ) );
		self::assertSame( array( 'cbuild_kit[settings][start_button]', 'cbuild_kit[settings][swaps]' ), array( $on['start_button']['name'], $on['swaps']['name'] ) );
		self::assertSame( 'On the page of each part the kit\'s first slot offers.', $on['start_button']['description'] );
		self::assertStringStartsWith( 'Offers the same board for less', (string) $on['swaps']['description'] );
		$off = self::form(
			array(),
			array(
				'start_button' => false,
				'swaps'        => false,
			)
		)['fields'];
		self::assertSame( array( '0', '0' ), array( $off['start_button']['value'], $off['swaps']['value'] ) );
		$follows = self::form( array(), array( 'shop_switches' => array( 'start_button', 'swaps' ) ) )['fields'];
		self::assertSame( array( 'shop', 'shop' ), array( $follows['start_button']['value'], $follows['swaps']['value'] ), 'each following the shop (D-2492)' );
		self::assertSame( array( 'select', 'select' ), array( $follows['start_button']['control'] ?? null, $follows['swaps']['control'] ?? null ) );
	}

	public function test_the_summary_says_how_the_board_is_shown(): void {
		self::assertSame( 'The 2D picture', self::form( array(), array() )['fields']['layout_said']['value'] );
		self::assertSame( 'Opens in 3D', self::form( array(), array( 'board_view' => '3d' ) )['fields']['layout_said']['value'] );
		self::assertSame( 'The 2D picture and View in 3D', self::form( array(), array( 'board_view' => 'both' ) )['fields']['layout_said']['value'] );
	}

	public function test_the_form_with_no_script_draws_the_layout_where_it_is_found_and_what_it_shows(): void {
		$groups = ( new Layout( new Fields(), null ) )->groups(
			array( 'board_size' => 'balanced' ),
			array(
				'start_button' => false,
				'board_view'   => 'both',
			),
			7
		);
		// From 1.11.0 Use the shop's defaults in a group of its own (#347, D-3270).
		self::assertSame( array( 'cbuild-kit-layout-fields', 'cbuild-kit-layout-shop', 'cbuild-kit-layout-found', 'cbuild-kit-layout-shown', 'cbuild-kit-settings-three' ), array_column( $groups, 'id' ) );
		self::assertSame( array( '', 'Kit features', 'Where shoppers find it', 'Shown in the builder', '3D view' ), array_column( $groups, 'legend' ) );
		self::assertSame( array( array( 'cbuild-kit-settings-follow_shop', 'cbuild_kit[settings][follow_shop]', 'checkbox', '' ) ), array_map( static fn( array $box ): array => array( $box['id'], $box['name'], $box['type'], $box['value'] ), $groups[1]['fields'] ), 'unticked: the kit sets its own' );
		$groups = array( $groups[0], ...array_slice( $groups, 2 ) );

		$layout = $groups[0]['fields'];
		self::assertSame( array( 'cbuild-kit-layout-stage-side', 'cbuild-kit-layout-board-size', 'cbuild-kit-layout-search', 'cbuild-kit-layout-motion' ), array_column( $layout, 'id' ) );
		self::assertSame( array( 'cbuild_kit[layout][stage_side]', 'cbuild_kit[layout][board_size]', 'cbuild_kit[layout][search]', 'cbuild_kit[layout][motion]' ), array_column( $layout, 'name' ) );
		self::assertSame( array( 'left', 'balanced', 'creative_search', 'playful' ), array_column( $layout, 'value' ) );
		self::assertSame( array( 'select', 'select', 'select', 'select' ), array_column( $layout, 'type' ) );
		self::assertSame( array( 'left', 'right' ), array_keys( $layout[0]['options'] ) );
		self::assertSame( array( 'playful', 'subtle' ), array_keys( $layout[3]['options'] ) );
		self::assertSame( array( '', '' ), array( $layout[0]['note'], $layout[1]['note'] ) );
		self::assertStringStartsWith( 'Creative Search corrects typing errors', $layout[2]['note'] );
		self::assertSame( 'A shopper whose device asks for less motion always sees fades.', $layout[3]['note'] );

		$found = $groups[1]['fields'];
		self::assertSame( array( 'cbuild-kit-settings-start_button', 'cbuild-kit-settings-swaps' ), array_column( $found, 'id' ), 'no builder page where none is known' );
		self::assertSame( array( 'cbuild_kit[settings][start_button]', 'cbuild_kit[settings][swaps]' ), array_column( $found, 'name' ) );
		self::assertSame( array( '0', '1' ), array_column( $found, 'value' ) );
		self::assertSame( array( 'select', 'select' ), array_column( $found, 'type' ), 'from 1.10.0 the shop\'s default or the kit\'s own (D-2492)' );
		self::assertSame( array( 'shop' => 'Shop default (On)', '1' => 'On', '0' => 'Off' ), $found[0]['options'] );
		self::assertSame( $found[0]['options'], $found[1]['options'] );
		self::assertSame( array( Layout::label( 'start_button' ), Layout::label( 'swaps' ) ), array_column( $found, 'label' ) );
		self::assertStringStartsWith( 'Puts "Build a complete with this deck" on the page', $found[0]['note'] );
		self::assertStringStartsWith( 'On the review and on the chosen card', $found[1]['note'] );
		self::assertSame( array(), array_column( $found, 'unticked' ), 'a list always sends one' );

		self::assertSame( ( new Switches( new Fields() ) )->groups( array( 'start_button' => false, 'board_view' => 'both' ) ), $groups[2]['fields'] );
		self::assertSame( ( new ThreeCard( new Fields() ) )->group( array( 'start_button' => false, 'board_view' => 'both' ) ), $groups[3], 'the 3D view\'s controls in a group of their own, as the admin kit\'s card (D-1904)' );
		self::assertSame( array( '1', '0' ), array_column( ( new Layout( new Fields(), null ) )->groups( array(), array( 'swaps' => false ), 7 )[2]['fields'], 'value' ), 'swaps off' );
	}

	public function test_the_builders_page_comes_first_where_shoppers_find_the_builder(): void {
		$layout = new Layout( new Fields(), new Page( new Fields(), new BuilderPlace( new FakeBuilderPosts( array() ) ) ) );
		$found  = $layout->groups( array(), array( 'builder_page' => '' ), 7 )[2]['fields'];
		self::assertSame( array( 'cbuild-kit-settings-builder_page', 'cbuild-kit-settings-start_button', 'cbuild-kit-settings-swaps' ), array_column( $found, 'id' ) );
		self::assertSame( array( '' => 'The kit\'s own page' ), $found[0]['options'] );

		$form = $layout->form( array(), array( 'builder_page' => '' ), 7 );
		self::assertSame( 'builder_page', $form['fields'][4]->toArray()['id'] );
		self::assertSame( array( 'stage_side', 'board_size', 'search', 'motion', 'builder_page', 'follow_shop', 'start_button', 'swaps', ...Switches::ids() ), $form['card']->toArray()['fields'] );
	}
}
