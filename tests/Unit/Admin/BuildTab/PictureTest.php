<?php
/**
 * The Build tab's Picture card.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Fields;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Picture;
use PHPUnit\Framework\TestCase;

/**
 * The 1.6.0 audit's S13-3: the Picture card under mutation testing. The layers are the drawn slots the kit has, in the
 * order it keeps, then any it has not placed in the picture's own order; the list is only moved (D-1063).
 */
final class PictureTest extends TestCase {

	/**
	 * A kit's slots: four the picture draws, one it does not, one with no label.
	 *
	 * @return array<string, mixed>
	 */
	private static function slots(): array {
		return array(
			'slots' => array(
				array(
					'key'   => 'deck',
					'label' => 'Board',
				),
				array(
					'key'   => 'trucks',
					'label' => 'Trucks',
				),
				array(
					'key'   => 'bearings',
					'label' => 'Bearings',
				),
				array(
					'key'   => 'wheels',
					'label' => '',
				),
				array(
					'key'   => 'grip',
					'label' => 'Grip tape',
				),
			),
		);
	}

	/**
	 * The card's form, its fields as the script reads them by ID.
	 *
	 * @param array<string, mixed> $document The kit's picture.
	 * @param array<string, mixed> $slots    The kit's slots.
	 * @return array{fields: array<string, array<string, mixed>>, card: array<string, mixed>}
	 */
	private static function form( array $document, array $slots ): array {
		$form   = Picture::form( $document, $slots );
		$fields = array();
		foreach ( $form['fields'] as $field ) {
			$fields[ (string) $field->toArray()['id'] ] = $field->toArray() + array( 'at' => $field->controlId() );
		}
		return array(
			'fields' => $fields,
			'card'   => $form['card']->toArray(),
		);
	}

	public function test_the_layers_are_the_kits_order_then_the_drawn_slots_it_has_not_placed(): void {
		$form   = self::form( array( 'order' => array( 'wheels', 'bearings', 7, array( 'deck' ), 'deck' ) ), self::slots() );
		$layers = $form['fields']['layers'];
		self::assertSame(
			array(
				array( 'slot' => 'wheels' ),
				array( 'slot' => 'deck' ),
				array( 'slot' => 'grip' ),
				array( 'slot' => 'trucks' ),
			),
			$layers['rows'],
			'the kit\'s order, a slot the picture does not draw and a number left out, then grip tape and trucks'
		);
		self::assertSame( 4, $layers['max'] );
		self::assertSame( array( 'deck', 'trucks', 'wheels', 'grip' ), array_column( (array) $layers['columns'][0]['elements'], 'value' ) );
		self::assertSame( array( 'Board', 'Trucks', 'wheels', 'Grip tape' ), array_column( (array) $layers['columns'][0]['elements'], 'label' ), 'a slot with no label is named by its key' );
		self::assertSame( 'select', $layers['columns'][0]['control'] );
		self::assertSame( 'cbuild_kit[picture][layers]', $layers['name'] );
		self::assertSame( 'Layers, from the bottom', $layers['label'] );
		self::assertSame( 'cbuild-kit-picture-layers-wheels', $layers['at'] );
		self::assertSame( '%1$s is now layer %2$d of %3$d, from the bottom.', $layers['moved'] );
		self::assertTrue( $layers['fixed'] ?? false );
		self::assertStringStartsWith( 'The bottom layer is drawn first.', (string) $layers['description'] );
		self::assertStringStartsWith( 'No slot the picture draws yet.', (string) $layers['words']['empty'] );
		self::assertSame( 'From the bottom: wheels, Board, Grip tape and Trucks', $form['fields']['picture_said']['value'] );
	}

	public function test_with_no_order_the_layers_are_the_pictures_own(): void {
		$layers = self::form( array( 'order' => 'not a list' ), self::slots() )['fields']['layers'];
		self::assertSame( array( 'deck', 'grip', 'trucks', 'wheels' ), array_column( $layers['rows'], 'slot' ) );
		self::assertSame( 'cbuild-kit-picture-layers-deck', $layers['at'] );
	}

	public function test_a_kit_with_no_drawn_slot_has_no_layers_and_says_so(): void {
		$form = self::form( array(), array( 'slots' => array( array( 'key' => 'bearings' ) ) ) );
		self::assertSame( array(), $form['fields']['layers']['rows'] );
		self::assertSame( 1, $form['fields']['layers']['max'], 'a list of at least one' );
		self::assertSame( 'cbuild-kit-picture-layers-deck', $form['fields']['layers']['at'] );
		self::assertSame( 'None yet', $form['fields']['picture_said']['value'] );
	}

	public function test_the_card_holds_the_layers_and_the_wheelbase(): void {
		$form = self::form( array( 'wheelbase' => '14.25' ), self::slots() );
		self::assertSame( array( 'layers', 'wheelbase', 'picture_said' ), array_keys( $form['fields'] ) );
		self::assertSame( 'picture_card', $form['card']['id'] );
		self::assertSame( 'Picture', $form['card']['label'] );
		self::assertSame( array( 'layers', 'wheelbase' ), $form['card']['fields'] );
		self::assertSame( 'picture_said', $form['card']['summary'] );
		$wheelbase = $form['fields']['wheelbase'];
		self::assertSame( '14.25', $wheelbase['value'] );
		self::assertSame( 'cbuild_kit[picture][wheelbase]', $wheelbase['name'] );
		self::assertSame( 'in', $wheelbase['suffix'] );
		self::assertSame( 'From 10 to 20 in. Leave it empty for the usual on a deck of its width and length.', $wheelbase['description'] );
		self::assertSame( '', self::form( array( 'wheelbase' => 14 ), self::slots() )['fields']['wheelbase']['value'] );
	}

	public function test_the_layers_sent_are_read_as_each_slots_place_from_the_bottom(): void {
		self::assertSame(
			array(
				'grip'   => '1',
				'deck'   => '2',
				'wheels' => '4',
			),
			Picture::layers( array( array( 'slot' => 'grip' ), array( 'slot' => 'deck' ), array( 'slot' => '' ), array( 'slot' => 'wheels' ), array( 'slot' => 'deck' ), 'not a row', array( 'slot' => 3 ) ) )
		);
		self::assertSame( array( 'deck' => '2' ), Picture::layers( array( array(), array( 'slot' => 'deck' ) ) ) );
		self::assertSame( array( 'deck' => '2' ), Picture::layers( array( 'not a row', array( 'slot' => 'deck' ) ) ) );
		self::assertSame( array(), Picture::layers( array() ) );
		self::assertSame( 'none', Picture::layers( 'none' ) );
		self::assertSame( array( 'deck' => '2' ), Picture::layers( array( 'deck' => '2' ) ), 'what the form with no script sends is read as it is' );
	}

	public function test_the_form_with_no_script_draws_each_layer_as_a_place_and_the_wheelbase(): void {
		$groups = ( new Picture( new Fields() ) )->groups( array( 'order' => array( 'grip', 'bearings', 'deck' ) ), self::slots() );
		self::assertSame( array( 'cbuild-kit-picture-fields' ), array_column( $groups, 'id' ) );
		$fields = $groups[0]['fields'];
		self::assertSame(
			array( 'cbuild-kit-picture-layers-grip', 'cbuild-kit-picture-layers-deck', 'cbuild-kit-picture-layers-trucks', 'cbuild-kit-picture-layers-wheels', 'cbuild-kit-picture-wheelbase' ),
			array_column( $fields, 'id' )
		);
		self::assertSame(
			array( 'cbuild_kit[picture][layers][grip]', 'cbuild_kit[picture][layers][deck]', 'cbuild_kit[picture][layers][trucks]', 'cbuild_kit[picture][layers][wheels]', 'cbuild_kit[picture][wheelbase]' ),
			array_column( $fields, 'name' )
		);
		self::assertSame( array( '1', '2', '3', '4', '' ), array_column( $fields, 'value' ) );
		self::assertSame( array( 'select', 'select', 'select', 'select', 'text' ), array_column( $fields, 'type' ) );
		self::assertSame( array( 'Grip tape layer', 'Board layer', 'Trucks layer', 'wheels layer', 'Wheelbase where a deck gives none (in)' ), array_column( $fields, 'label' ) );
		self::assertSame(
			array(
				1 => '1, the bottom',
				2 => '2',
				3 => '3',
				4 => '4',
			),
			$fields[0]['options']
		);
		self::assertStringStartsWith( 'Where the picture puts the trucks', $fields[4]['note'] );

		$one = ( new Picture( new Fields() ) )->groups( array(), array( 'slots' => array( array( 'key' => 'deck' ) ) ) )[0]['fields'];
		self::assertSame( array( 1 => '1, the bottom' ), $one[0]['options'], 'one place for one layer' );

		$none = ( new Picture( new Fields() ) )->groups( array( 'wheelbase' => '15' ), array() )[0]['fields'];
		self::assertSame( array( 'cbuild-kit-picture-wheelbase' ), array_column( $none, 'id' ) );
		self::assertSame( '15', $none[0]['value'] );
	}
}
