<?php
/**
 * The Build tab's width guide and wheel guide cards.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Fields;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Guides;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\WheelGuideCard;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\WidthGuideCard;
use CreativeBranding\SkateboardBuilder\Admin\Form\Field;
use PHPUnit\Framework\TestCase;

/**
 * The 1.6.0 audit's S13-3: the guides under mutation testing. The width guide is the builder's rows until the owner
 * turns them off and keeps rows of their own; the wheel guide is the builder's sizes for each riding style the owner
 * leaves empty.
 */
final class GuidesTest extends TestCase {

	/**
	 * The builder's own width rows, as the form shows them.
	 *
	 * @var list<array{shoe: string, from: string, to: string}>
	 */
	private const PLUGINS = array(
		array(
			'shoe' => '6.5 or smaller',
			'from' => '7',
			'to'   => '7.75',
		),
		array(
			'shoe' => '7 to 8',
			'from' => '7.75',
			'to'   => '8',
		),
		array(
			'shoe' => '8.5 to 9',
			'from' => '8',
			'to'   => '8.25',
		),
		array(
			'shoe' => '9.5 and larger',
			'from' => '8.25',
			'to'   => '',
		),
	);

	/**
	 * A form's fields as the script reads them, by ID.
	 *
	 * @param list<Field> $fields The fields.
	 * @return array<string, array<string, mixed>>
	 */
	private static function byId( array $fields ): array {
		$found = array();
		foreach ( $fields as $field ) {
			$found[ (string) $field->toArray()['id'] ] = $field->toArray() + array( 'at' => $field->controlId() );
		}
		return $found;
	}

	public function test_the_width_guide_shows_the_builders_rows_until_the_kit_keeps_its_own(): void {
		$form   = WidthGuideCard::form( array() );
		$fields = self::byId( $form['fields'] );
		self::assertSame( array( 'guide_shown', 'guide_plugins', 'guide_rows', 'guide_said' ), array_keys( $fields ) );
		self::assertSame( array( '1', '1' ), array( $fields['guide_shown']['value'], $fields['guide_plugins']['value'] ) );
		self::assertSame( 'cbuild_kit[settings][width_guide][shown]', $fields['guide_shown']['name'] );
		self::assertSame( 'cbuild-kit-settings-width_guide-shown', $fields['guide_shown']['at'] );
		self::assertSame( 'Off, the guide is left out of the page, and its rows are kept.', $fields['guide_shown']['description'] );
		self::assertSame( 'cbuild_kit[settings][width_guide][plugins]', $fields['guide_plugins']['name'] );
		self::assertSame( 'By US shoe size, in the shopper\'s language. Turn it off to show and save rows of your own.', $fields['guide_plugins']['description'] );
		self::assertSame( self::PLUGINS, $fields['guide_rows']['rows'] );
		self::assertSame( 'The builder\'s rows', $fields['guide_said']['value'] );
		self::assertSame( 'Width guide', $fields['guide_said']['label'] );

		$card = $form['card']->toArray();
		self::assertSame( array( 'guide_card', 'Width guide', array( 'guide_shown', 'guide_plugins', 'guide_rows' ), 'guide_said' ), array( $card['id'], $card['label'], $card['fields'], $card['summary'] ) );
	}

	public function test_the_kits_own_rows_are_listed_and_counted_and_a_hidden_guide_says_so(): void {
		$own    = array(
			'width_guide' => array(
				'shown' => true,
				'rows'  => array(
					array(
						'shoe' => '7',
						'from' => '7.5',
						'to'   => 8,
					),
					array( 'shoe' => '10' ),
				),
			),
		);
		$fields = self::byId( WidthGuideCard::form( $own )['fields'] );
		self::assertSame( '', $fields['guide_plugins']['value'] );
		self::assertSame(
			array(
				array(
					'shoe' => '7',
					'from' => '7.5',
					'to'   => '',
				),
				array(
					'shoe' => '10',
					'from' => '',
					'to'   => '',
				),
			),
			$fields['guide_rows']['rows']
		);
		self::assertSame( '2 rows of your own', $fields['guide_said']['value'] );
		self::assertSame( '1 row of your own', self::byId( WidthGuideCard::form( array( 'width_guide' => array( 'rows' => array( array( 'shoe' => '9' ) ) ) ) )['fields'] )['guide_said']['value'] );
		self::assertSame( '0 rows of your own', self::byId( WidthGuideCard::form( array( 'width_guide' => array( 'rows' => array() ) ) )['fields'] )['guide_said']['value'] );

		$hidden = self::byId( WidthGuideCard::form( array( 'width_guide' => array( 'shown' => false ) ) )['fields'] );
		self::assertSame( '', $hidden['guide_shown']['value'] );
		self::assertSame( 'Hidden', $hidden['guide_said']['value'] );
		self::assertSame( '1', self::byId( WidthGuideCard::form( array( 'width_guide' => 'not a guide' ) )['fields'] )['guide_shown']['value'] );
	}

	public function test_the_rows_are_a_list_of_shoe_sizes_shown_while_the_builders_rows_are_off(): void {
		$rows = self::byId( WidthGuideCard::form( array() )['fields'] )['guide_rows'];
		self::assertSame( 'cbuild_kit[settings][width_guide][rows]', $rows['name'] );
		self::assertSame( 'Your rows', $rows['label'] );
		self::assertSame( array( 'shoe', 'from', 'to' ), array_column( (array) $rows['columns'], 'id' ) );
		self::assertSame( array( 'required' => true, 'maxLength' => 40 ), $rows['columns'][0]['rules'] );
		self::assertSame( array( 'required' => true ), $rows['columns'][1]['rules'] );
		self::assertArrayNotHasKey( 'rules', $rows['columns'][2] );
		self::assertSame( array( 'in', 'in' ), array( $rows['columns'][1]['suffix'], $rows['columns'][2]['suffix'] ) );
		self::assertSame( 'Leave it empty for that width and wider.', $rows['columns'][2]['description'] );
		self::assertSame( 12, $rows['max'] );
		self::assertSame( 'The guide holds 12 rows at most.', $rows['words']['full'] );
		self::assertSame( 'Shoe size %1$s is now row %2$d of %3$d.', $rows['moved'] );
		self::assertSame( array( 'guide_plugins' => array( 'false' ) ), $rows['visibleWhen'] );
		self::assertSame( 'cbuild-kit-settings-width_guide-rows-0-shoe', $rows['at'] );
	}

	// The 1.7.0 audit's UX-4 (D-1800): a row's Remove is named by one pattern a translation can reorder, as its arrows are.
	public function test_each_rows_remove_is_named_by_one_pattern_with_its_row(): void {
		$groups = ( new WidthGuideCard( new Fields() ) )->groups( array() );
		self::assertSame( 'Remove', $groups[2]['remove'] ?? null, 'the button\'s visible word' );
		self::assertSame( 'Remove Row 2', $groups[2]['removeNamed'] ?? null );
	}

	public function test_the_wheel_guide_is_two_sizes_a_style_with_the_builders_as_placeholders(): void {
		$form   = WheelGuideCard::form(
			array(
				'wheel_guide' => array(
					'rows' => array(
						array(
							'style' => 'park',
							'from'  => '52',
							'to'    => '55.5',
						),
					),
				),
			)
		);
		$fields = self::byId( $form['fields'] );
		self::assertSame(
			array( 'wheels_street_from', 'wheels_street_to', 'wheels_park_from', 'wheels_park_to', 'wheels_bowl_from', 'wheels_bowl_to', 'wheels_cruising_from', 'wheels_cruising_to', 'wheels_said' ),
			array_keys( $fields )
		);
		self::assertSame( array( '', '', '52', '55.5' ), array( $fields['wheels_street_from']['value'], $fields['wheels_street_to']['value'], $fields['wheels_park_from']['value'], $fields['wheels_park_to']['value'] ) );
		self::assertSame( array( '50', '54', '53', '56', '55', '58', '59', '65' ), array_map( static fn( array $field ): mixed => $field['placeholder'] ?? null, array_slice( array_values( $fields ), 0, 8 ) ) );
		self::assertSame( 'Skatepark, smallest wheel', $fields['wheels_park_from']['label'] );
		self::assertSame( 'Cruising, largest wheel', $fields['wheels_cruising_to']['label'] );
		self::assertSame( 'cbuild_kit[settings][wheel_guide][bowl][to]', $fields['wheels_bowl_to']['name'] );
		self::assertSame( 'cbuild_kit[settings][wheel_guide][park][from]', $fields['wheels_park_from']['name'] );
		self::assertSame( 'cbuild-kit-settings-wheel_guide-park-from', $fields['wheels_park_from']['at'] );
		self::assertSame( 'cbuild-kit-settings-wheel_guide-bowl-to', $fields['wheels_bowl_to']['at'] );
		self::assertSame( array( 'mm', 'mm' ), array( $fields['wheels_street_from']['suffix'], $fields['wheels_street_to']['suffix'] ) );
		self::assertSame( 'Your own sizes for 1 style', $fields['wheels_said']['value'] );
		self::assertSame( 'Wheel guide', $fields['wheels_said']['label'] );

		$card = $form['card']->toArray();
		self::assertSame( array( 'wheels_street_from', 'wheels_street_to', 'wheels_park_from', 'wheels_park_to', 'wheels_bowl_from', 'wheels_bowl_to', 'wheels_cruising_from', 'wheels_cruising_to' ), $card['fields'] );
		self::assertSame( array( 'wheels_card', 'Wheel guide', 'wheels_said' ), array( $card['id'], $card['label'], $card['summary'] ) );
		self::assertSame( 'Leave a style empty for the builder\'s sizes, from published wheel guides.', $card['description'] );

		self::assertSame( 'The builder\'s sizes', self::byId( WheelGuideCard::form( array() )['fields'] )['wheels_said']['value'] );
		$two = array(
			'wheel_guide' => array(
				'rows' => array(
					array(
						'style' => 'street',
						'from'  => '51',
					),
					array(
						'style' => 'bowl',
						'from'  => '56',
					),
				),
			),
		);
		self::assertSame( 'Your own sizes for 2 styles', self::byId( WheelGuideCard::form( $two )['fields'] )['wheels_said']['value'] );
	}

	public function test_rows_sent_with_the_builders_rows_on_are_typed_over_only_where_they_differ(): void {
		$sent = static fn( mixed $rows, string $plugins = '1' ): array => array(
			'settings' => array(
				'width_guide' => array(
					'plugins' => $plugins,
					'rows'    => $rows,
				),
			),
		);
		self::assertFalse( WidthGuideCard::typedOver( $sent( self::PLUGINS ) ), 'the builder\'s rows as drawn' );
		self::assertFalse( WidthGuideCard::typedOver( $sent( array( ...self::PLUGINS, array( 'shoe' => '', 'from' => '', 'to' => '' ), 'not a row' ) ) ), 'with the empty rows the form draws' );

		$changed           = self::PLUGINS;
		$changed[3]['to']  = '9';
		self::assertTrue( WidthGuideCard::typedOver( $sent( $changed ) ) );
		$changed           = self::PLUGINS;
		$changed[1]['shoe'] = '7 to 8.5';
		self::assertTrue( WidthGuideCard::typedOver( $sent( $changed ) ) );
		$changed           = self::PLUGINS;
		$changed[2]['from'] = '8.125';
		self::assertTrue( WidthGuideCard::typedOver( $sent( $changed ) ) );
		self::assertTrue( WidthGuideCard::typedOver( $sent( array_slice( self::PLUGINS, 1 ) ) ), 'a row taken out' );

		self::assertFalse( WidthGuideCard::typedOver( $sent( array( array( 'shoe' => '12' ) ), '' ) ), 'the builder\'s rows off' );
		self::assertFalse( WidthGuideCard::typedOver( $sent( 'no rows' ) ) );
		self::assertFalse( WidthGuideCard::typedOver( array( 'settings' => array( 'width_guide' => array( 'plugins' => '1' ) ) ) ) );
		self::assertFalse( WidthGuideCard::typedOver( array( 'settings' => 'none' ) ) );
		self::assertFalse( WidthGuideCard::typedOver( array() ) );
		self::assertTrue( WidthGuideCard::typedOver( array( 'settings' => array( 'width_guide' => array( 'plugins' => '1', 'rows' => array( array( 'shoe' => '12' ) ) ) ) ) ) );
	}

	public function test_the_form_with_no_script_draws_the_switches_and_twelve_rows_the_empty_ones_but_one_hidden(): void {
		$groups = ( new WidthGuideCard( new Fields( array( 'cbuild-kit-settings-width_guide-rows-1-to' => 'Wrong.' ) ) ) )->groups( array() );
		self::assertCount( 1 + 12, $groups );
		self::assertSame( 'cbuild-kit-settings-width_guide-fields', $groups[0]['id'] );
		$switches = $groups[0]['fields'];
		self::assertSame( array( 'cbuild-kit-settings-width_guide-shown', 'cbuild-kit-settings-width_guide-plugins' ), array_column( $switches, 'id' ) );
		self::assertSame( array( 'cbuild_kit[settings][width_guide][shown]', 'cbuild_kit[settings][width_guide][plugins]' ), array_column( $switches, 'name' ) );
		self::assertSame( array( '1', '1' ), array_column( $switches, 'value' ) );
		self::assertSame( array( 'checkbox', 'checkbox' ), array_column( $switches, 'type' ) );
		self::assertSame( array( 'Show the width guide', 'Use the builder\'s rows' ), array_column( $switches, 'label' ) );
		self::assertSame( 'Off, the guide is left out of the page, and its rows are kept.', $switches[0]['note'] );
		self::assertStringStartsWith( 'The builder\'s rows go by US shoe size', $switches[1]['note'] );

		$row = $groups[1];
		self::assertSame( array( 'cbuild-kit-settings-width_guide-rows-0', 'Row 1', false, 'Remove' ), array( $row['id'], $row['legend'], $row['hidden'], $row['remove'] ) );
		self::assertSame( array( 'cbuild-kit-settings-width_guide-rows-0-shoe', 'cbuild-kit-settings-width_guide-rows-0-from', 'cbuild-kit-settings-width_guide-rows-0-to' ), array_column( $row['fields'], 'id' ) );
		self::assertSame( array( 'cbuild_kit[settings][width_guide][rows][0][shoe]', 'cbuild_kit[settings][width_guide][rows][0][from]', 'cbuild_kit[settings][width_guide][rows][0][to]' ), array_column( $row['fields'], 'name' ) );
		self::assertSame( array( '6.5 or smaller', '7', '7.75' ), array_column( $row['fields'], 'value' ) );
		self::assertSame( array( 'Shoe size', 'Deck width from (in)', 'Deck width to (in)' ), array_column( $row['fields'], 'label' ) );
		self::assertSame( 40, $row['fields'][0]['max'] );
		self::assertSame( 'Leave it empty for that width and wider.', $row['fields'][2]['note'] );
		self::assertSame( 'Wrong.', $groups[2]['fields'][2]['error'] );
		self::assertSame( 'Row 12', $groups[12]['legend'] );
		self::assertSame(
			array( false, false, false, false, false, true, true, true, true, true, true, true ),
			array_column( array_slice( $groups, 1 ), 'hidden' ),
			'the four rows and one empty to add, the rest hidden'
		);

		$own = ( new WidthGuideCard( new Fields() ) )->groups(
			array(
				'width_guide' => array(
					'shown' => false,
					'rows'  => array(
						array(
							'shoe' => '9',
							'from' => '8',
						),
					),
				),
			)
		);
		self::assertSame( array( '', '' ), array_column( $own[0]['fields'], 'value' ) );
		self::assertSame( array( '9', '8', '' ), array_column( $own[1]['fields'], 'value' ) );
		self::assertSame( array( false, false, true ), array_column( array_slice( $own, 1, 3 ), 'hidden' ) );
	}

	public function test_the_form_with_no_script_draws_each_riding_styles_sizes(): void {
		$groups = ( new WheelGuideCard( new Fields() ) )->groups(
			array(
				'wheel_guide' => array(
					'rows' => array(
						array(
							'style' => 'bowl',
							'from'  => '55',
							'to'    => '57.5',
						),
					),
				),
			)
		);
		self::assertSame( array( 'cbuild-kit-settings-wheel_guide-street', 'cbuild-kit-settings-wheel_guide-park', 'cbuild-kit-settings-wheel_guide-bowl', 'cbuild-kit-settings-wheel_guide-cruising' ), array_column( $groups, 'id' ) );
		self::assertSame( array( 'Street', 'Skatepark', 'Bowl and transition', 'Cruising' ), array_column( $groups, 'legend' ) );
		$bowl = $groups[2]['fields'];
		self::assertSame( array( 'cbuild-kit-settings-wheel_guide-bowl-from', 'cbuild-kit-settings-wheel_guide-bowl-to' ), array_column( $bowl, 'id' ) );
		self::assertSame( array( 'cbuild_kit[settings][wheel_guide][bowl][from]', 'cbuild_kit[settings][wheel_guide][bowl][to]' ), array_column( $bowl, 'name' ) );
		self::assertSame( array( '55', '57.5' ), array_column( $bowl, 'value' ) );
		self::assertSame( array( 'Smallest wheel (mm)', 'Largest wheel (mm)' ), array_column( $bowl, 'label' ) );
		self::assertSame( array( 'text', 'text' ), array_column( $bowl, 'type' ) );
		self::assertSame( "Leave both empty for the builder's 55\u{a0}mm to 58\u{a0}mm. Leave this one empty for the smallest alone.", $bowl[1]['note'] );
		self::assertSame( array( '', '' ), array_column( $groups[0]['fields'], 'value' ) );
	}

	// The cohesion review's C-93 (D-1233): the previous release's calls reach the two cards.
	public function test_the_previous_releases_calls_reach_the_two_cards(): void {
		$guides = new Guides( new Fields() );
		self::assertEquals( ( new WidthGuideCard( new Fields() ) )->groups( array() ), $guides->width( array() ) );
		self::assertEquals( ( new WheelGuideCard( new Fields() ) )->groups( array() ), $guides->wheels( array() ) );
		self::assertEquals( WidthGuideCard::form( array() ), Guides::widthForm( array() ) );
		self::assertEquals( WheelGuideCard::form( array() ), Guides::wheelsForm( array() ) );
		self::assertTrue( Guides::typedOver( array( 'settings' => array( 'width_guide' => array( 'plugins' => '1', 'rows' => array( array( 'shoe' => '12' ) ) ) ) ) ) );
	}
}
