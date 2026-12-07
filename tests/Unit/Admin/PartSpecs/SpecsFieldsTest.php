<?php
/**
 * The Part specs panel's specs as the admin kit describes them, from plain values.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\PartSpecs;

use CreativeBranding\SkateboardBuilder\Admin\Form\Errors;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\SpecsFields;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Origin;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Reading;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SourceOrder;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2141): what SpecsForm draws once it has read the part's values from elsewhere through WooCommerce's CRUD,
 * which PartSpecsFormTest runs in wp-env.
 */
#[CoversClass( SpecsFields::class )]
final class SpecsFieldsTest extends TestCase {

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_price_decimal'] );
	}

	public function test_a_kind_known_shows_its_open_groups_and_the_picture_card_around_the_layer_field(): void {
		$groups = array(
			self::group( 'Deck', true, true, array( self::field( 'deck_width' ), self::field( 'deck_length', '32' ), self::field( 'height_class', '', array( 'low' => 'Low' ), array( 'Indy' => array( '149' => '149' ) ) ), self::field( 'custom_x' ) ) ),
			self::group( 'Trucks', false, false, array( self::field( 'truck_height' ) ) ),
		);
		$form   = SpecsFields::of( 'cbuild-specs', $groups, Errors::none(), array( 'id' => 'cbuild-layer', 'open' => false ), self::lookups( array( 'deck_width' => self::reading( SpecKey::DeckWidth, '8.25', Origin::Table ) ) ) );
		self::assertSame(
			array(
				'id'     => 'cbuild-specs',
				'fields' => array(
					array(
						'id'       => 'deck_width',
						'name'     => 'n_deck_width',
						'label'    => 'Deck width',
						'type'     => 'text',
						'value'    => '8.25',
						'suffix'   => 'in',
						'readOnly' => true,
						'source'   => 'note deck_width',
					),
					array(
						'id'          => 'deck_length',
						'name'        => 'n_deck_length',
						'label'       => 'Deck length',
						'type'        => 'text',
						'value'       => '32',
						'suffix'      => 'in',
						'description' => 'note deck_length',
					),
					array(
						'id'          => 'height_class',
						'name'        => 'n_height_class',
						'label'       => 'Truck height class',
						'type'        => 'text',
						'value'       => '',
						'control'     => 'select',
						'elements'    => array(
							array(
								'value' => '',
								'label' => 'Not set',
							),
							array(
								'value' => 'low',
								'label' => 'Low',
							),
							array(
								'value' => '149',
								'label' => 'Indy, size 149',
							),
						),
						'description' => 'note height_class',
					),
					array(
						'id'          => 'custom_x',
						'name'        => 'n_custom_x',
						'label'       => 'L custom_x',
						'type'        => 'text',
						'value'       => '',
						'description' => 'note custom_x',
					),
					array(
						'id'      => 'picture',
						'name'    => '',
						'label'   => 'Picture',
						'type'    => 'text',
						'value'   => '',
						'control' => 'drawn',
						'drawn'   => 'cbuild-layer-picture',
					),
				),
				'cards'  => array(
					array(
						'id'     => 'group_deck_width',
						'label'  => 'Deck',
						'fields' => array( 'deck_width', 'deck_length', 'height_class', 'custom_x' ),
						'open'   => true,
						'pairs'  => array( array( 'deck_width', 'deck_length' ) ),
					),
					array(
						'id'      => 'picture',
						'label'   => 'Picture',
						'fields'  => array( 'picture' ),
						'open'    => false,
						'summary' => '',
					),
				),
				'errors' => array(),
				'leave'  => true,
			),
			$form?->toArray()
		);
	}

	public function test_with_no_kind_known_every_group_is_shown_those_holding_nothing_shut(): void {
		$groups = array(
			self::group( 'Deck', true, false, array( self::field( 'deck_width' ), self::field( 'height_class', '', array( '' => 'None', 'low' => 'Low' ) ) ) ),
			self::group( 'Trucks', false, false, array( self::field( 'truck_height' ) ) ),
		);
		$form   = SpecsFields::of(
			'cbuild-specs',
			$groups,
			Errors::none()->with( 'deck_width', 'Type a width.' ),
			null,
			self::lookups(
				array(
					'deck_width'   => self::reading( SpecKey::DeckWidth, '8.25', Origin::Attribute ),
					'height_class' => self::reading( SpecKey::HeightClass, 'low', Origin::Attribute ),
					'truck_height' => self::reading( SpecKey::TruckHeight, '52', Origin::Field ),
				)
			)
		)?->toArray();
		self::assertSame( array( 'group_deck_width', 'group_truck_height' ), array_column( $form['cards'] ?? array(), 'id' ) );
		self::assertSame( array( true, false ), array_column( $form['cards'] ?? array(), 'open' ) );
		self::assertSame( '', $form['cards'][1]['summary'] ?? null );
		self::assertSame( array( 'deck_width' => 'Type a width.' ), $form['errors'] ?? null );
		// A source the part's own field outranks is the placeholder of a field still to fill in, and a list keeps its
		// own empty choice and shows no placeholder.
		self::assertSame( array( '8.25', null, '52' ), array_map( static fn( array $field ): ?string => $field['placeholder'] ?? null, $form['fields'] ?? array() ) );
		self::assertSame( array( false, false, false ), array_map( static fn( array $field ): bool => isset( $field['readOnly'] ), $form['fields'] ?? array() ) );
		self::assertSame( array( '', 'low' ), array_column( $form['fields'][1]['elements'] ?? array(), 'value' ) );
	}

	public function test_a_measure_from_elsewhere_is_shown_with_the_shops_decimal_separator(): void {
		$GLOBALS['cbuild_test_price_decimal'] = ',';
		$groups                               = array( self::group( 'Deck', true, true, array( self::field( 'deck_width' ), self::field( 'set_size' ) ) ) );
		$form                                 = SpecsFields::of(
			'cbuild-specs',
			$groups,
			Errors::none(),
			null,
			self::lookups(
				array(
					'deck_width' => self::reading( SpecKey::DeckWidth, '8.25', Origin::Table ),
					'set_size'   => self::reading( SpecKey::SetSize, '4', Origin::Table ),
				)
			)
		)?->toArray();
		self::assertSame( array( '8,25', '4' ), array_column( $form['fields'] ?? array(), 'value' ) );
		self::assertSame( array( true, true ), array_column( $form['fields'] ?? array(), 'readOnly' ) );
	}

	public function test_a_field_typed_in_keeps_its_own_value_whatever_wins_elsewhere(): void {
		$groups = array( self::group( 'Deck', true, true, array( self::field( 'deck_width', '8' ) ) ) );
		$form   = SpecsFields::of( 'cbuild-specs', $groups, Errors::none(), null, self::lookups( array( 'deck_width' => self::reading( SpecKey::DeckWidth, '8.25', Origin::Table ) ) ) )?->toArray();
		self::assertSame( '8', $form['fields'][0]['value'] ?? null );
		self::assertArrayNotHasKey( 'readOnly', $form['fields'][0] ?? array() );
		self::assertArrayNotHasKey( 'placeholder', $form['fields'][0] ?? array() );
	}

	public function test_an_unknown_spec_from_elsewhere_is_not_shown(): void {
		$groups = array( self::group( 'Other', true, true, array( self::field( 'custom_x' ) ) ) );
		$form   = SpecsFields::of( 'cbuild-specs', $groups, Errors::none(), null, self::lookups( array( 'custom_x' => self::reading( SpecKey::DeckWidth, '8.25', Origin::Table ) ) ) )?->toArray();
		self::assertSame( '', $form['fields'][0]['value'] ?? null );
		self::assertArrayNotHasKey( 'placeholder', $form['fields'][0] ?? array() );
	}

	public function test_nothing_to_draw_draws_no_form_and_asks_nothing_of_the_part(): void {
		$asked  = false;
		$groups = array( self::group( 'Trucks', false, true, array( self::field( 'truck_height' ) ) ) );
		$form   = SpecsFields::of(
			'cbuild-specs',
			$groups,
			Errors::none(),
			null,
			static function () use ( &$asked ): array {
				$asked = true;
				return array( array(), SourceOrder::standard() );
			}
		);
		self::assertNull( $form );
		self::assertFalse( $asked );
		self::assertNotNull( SpecsFields::of( 'cbuild-specs', array(), Errors::none(), array( 'id' => 'cbuild-layer', 'open' => true ), self::lookups( array() ) ) );
	}

	/**
	 * @param array<string, Reading> $readings The values in use from elsewhere.
	 * @return \Closure(): array{array<string, Reading>, SourceOrder}
	 */
	private static function lookups( array $readings ): \Closure {
		return static fn(): array => array( $readings, SourceOrder::standard() );
	}

	private static function reading( SpecKey $key, string $text, Origin $origin ): Reading {
		$read = Reading::from( $key, $text, $origin );
		self::assertInstanceOf( Reading::class, $read );
		return $read;
	}

	/**
	 * @param list<array{key: string, id: string, name: string, label: string, value: string, note: string, options: array<int|string, string>|null, charts: array<string, array<string, string>>}> $fields The fields.
	 * @return array{label: string, open: bool, kind: bool, fields: list<array{key: string, id: string, name: string, label: string, value: string, note: string, options: array<int|string, string>|null, charts: array<string, array<string, string>>}>}
	 */
	private static function group( string $label, bool $open, bool $kind, array $fields ): array {
		return array(
			'label'  => $label,
			'open'   => $open,
			'kind'   => $kind,
			'fields' => $fields,
		);
	}

	/**
	 * @param array<int|string, string>|null       $options The list's options, or null.
	 * @param array<string, array<string, string>> $charts  Each chart's sizes.
	 * @return array{key: string, id: string, name: string, label: string, value: string, note: string, options: array<int|string, string>|null, charts: array<string, array<string, string>>}
	 */
	private static function field( string $key, string $value = '', ?array $options = null, array $charts = array() ): array {
		return array(
			'key'     => $key,
			'id'      => 'cbuild_' . $key,
			'name'    => 'n_' . $key,
			'label'   => 'L ' . $key,
			'value'   => $value,
			'note'    => 'note ' . $key,
			'options' => $options,
			'charts'  => $charts,
		);
	}
}
