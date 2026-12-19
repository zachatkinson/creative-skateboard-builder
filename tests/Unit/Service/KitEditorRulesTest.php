<?php
/**
 * What the Build tab sends: the rules and the layout.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Service\KitEditor\Codes;
use CreativeBranding\SkateboardBuilder\Tests\Support\KitEditorFixture;
use PHPUnit\Framework\TestCase;

/**
 * Spec, Admin, The kit's Build tab: each setting is checked against its schema; one that fails isn't saved, the rest saves, and each problem is named with its field. The rules take the shop's decimal separator; the layout keeps each choice it has.
 */
final class KitEditorRulesTest extends TestCase {

	use KitEditorFixture;

	public function test_the_rules_take_the_shops_decimal_separator_and_a_fraction_and_a_box_left_empty_is_off(): void {
		$sent                                 = self::sent();
		$sent['rules']['r1']['axle_fit']      = '1/4';
		$sent['rules']['r1']['axle_warn']     = ' 0,625 ';
		$sent['rules']['r3']['limits']['low'] = '52,5';
		$sent['rules']['r3']['risers']        = array(
			array(
				'over'  => '',
				'riser' => '',
			),
			'not a row',
			array(
				'over'  => '3',
				'riser' => '⅛',
			),
		);
		unset( $sent['rules']['r2']['enabled'], $sent['rules']['r5'], $sent['rules']['r6']['check_length'] );

		$draft = $this->editor->draft( $sent, self::stored(), ',' );
		self::assertSame( array(), $draft->problems );
		$rules = $draft->documents[ self::RULES ];
		self::assertSame(
			array(
				'enabled'         => true,
				'range_tolerance' => '0',
				'axle_fit'        => '0.25',
				'axle_warn'       => '0.625',
			),
			$rules['r1']
		);
		self::assertSame( '52.5', $rules['r3']['limits']['low'] );
		self::assertSame(
			array(
				array(
					'over'  => '3',
					'riser' => '0.125',
				),
			),
			$rules['r3']['risers']
		);
		self::assertSame( array( false, true, false, false ), array( $rules['r2']['enabled'], $rules['r4']['enabled'], $rules['r5']['enabled'], $rules['r6']['check_length'] ) );
		self::assertSame( 1, $rules['schema_version'] );
	}

	public function test_each_thing_wrong_with_the_rules_is_named_with_its_field(): void {
		$stored = self::stored();
		$cases  = array(
			'rules document_bad_measure r1.axle_fit'        => static function ( array &$rules ): void {
				$rules['r1']['axle_fit'] = 'snug';
			},
			'rules document_bad_measure r1.range_tolerance' => static function ( array &$rules ): void {
				$rules['r1']['range_tolerance'] = '';
			},
			'rules rules_out_of_order r1.axle_warn'         => static function ( array &$rules ): void {
				$rules['r1']['axle_warn'] = '0.1';
			},
			'rules document_bad_measure r3.limits.high'     => static function ( array &$rules ): void {
				$rules['r3']['limits']['high'] = '-56';
			},
			'rules rules_out_of_order r3.risers[1].over'    => static function ( array &$rules ): void {
				$rules['r3']['risers'][1]['over'] = '2';
			},
			'rules document_bad_measure r3.risers[0].riser' => static function ( array &$rules ): void {
				$rules['r3']['risers'][0]['riser'] = 'thin';
			},
			'rules document_bad_measure r3.risers[2].riser' => static function ( array &$rules ): void {
				$rules['r3']['risers'][] = array(
					'over'  => '9',
					'riser' => '',
				);
			},
			'rules document_bad_measure r3.risers[2].over'  => static function ( array &$rules ): void {
				$rules['r3']['risers'][] = array(
					'over'  => '',
					'riser' => '0.75',
				);
			},
			'rules document_out_of_range r3.risers'         => static function ( array &$rules ): void {
				$rules['r3']['risers'] = array();
			},
		);
		foreach ( $cases as $expected => $bend ) {
			$sent = self::sent();
			$bend( $sent['rules'] );
			$draft = $this->editor->draft( $sent, $stored );
			self::assertSame( array( $expected ), self::problems( $draft ) );
			self::assertArrayNotHasKey( self::RULES, $draft->documents, $expected );
			self::assertArrayHasKey( self::SLOTS, $draft->documents, 'the rest saves' );
		}
		$sent                            = self::sent();
		$sent['rules']['r1']['axle_fit'] = 'snug';
		self::assertSame( 'snug', $this->editor->draft( $sent, $stored )->refused[ self::RULES ]['r1']['axle_fit'] );
	}

	// D-192: the picture's wheelbase anchor is 10 to 20 in, and says so in its own words; anything else wrong with
	// it is named as the documents name it.
	public function test_the_pictures_wheelbase_is_read_and_one_out_of_range_is_named_in_its_own_words(): void {
		$sent            = self::sent();
		$sent['picture'] = array(
			'layers'    => array( 'deck' => '10', 'grip' => ' 9 ', 'trucks' => 'top', 'wheels' => array( '1' ), 0 => '1' ),
			'wheelbase' => '14,25',
		);
		$draft           = $this->editor->draft( $sent, self::stored(), ',' );
		self::assertSame( array(), $draft->problems );
		self::assertSame( array( 'schema_version' => 1, 'order' => array( 'grip', 'deck' ), 'wheelbase' => '14.25' ), $draft->documents[ Codes::PICTURE ], 'by number, 9 before 10, spaces trimmed; a word, a list and a field with no slot\'s name left out' );

		foreach ( array(
			'picture ' . Codes::WHEELBASE_RANGE . ' wheelbase' => '25',
			'picture document_bad_measure wheelbase'              => 'long',
		) as $expected => $wheelbase ) {
			$sent['picture'] = array( 'wheelbase' => $wheelbase );
			$draft           = $this->editor->draft( $sent, self::stored() );
			self::assertSame( array( $expected ), self::problems( $draft ), $wheelbase );
			self::assertArrayNotHasKey( Codes::PICTURE, $draft->documents );
		}
	}

	// Spec (configurator): Settings (D-255): the Layout section's three choices, in `_cbuild_layout`.
	public function test_the_layout_keeps_each_choice_and_refuses_one_it_does_not_have(): void {
		$sent           = self::sent();
		$sent['layout'] = array(
			'stage_side' => 'right',
			'board_size' => 'balanced',
			'motion'     => 'subtle',
			'search'     => 'own',
			'motion'     => 'subtle',
		);
		$draft          = $this->editor->draft( $sent, self::stored() );
		self::assertSame( array(), $draft->problems );
		self::assertSame( array( 'schema_version' => 1, 'stage_side' => 'right', 'board_size' => 'balanced', 'search' => 'own', 'motion' => 'subtle', 'show_presets' => false ), $draft->documents[ Codes::LAYOUT ] );

		$sent['layout'] = array( 'stage_side' => 'top' );
		$draft          = $this->editor->draft( $sent, self::stored() );
		self::assertSame( array( 'layout document_out_of_range stage_side' ), self::problems( $draft ) );
		self::assertArrayNotHasKey( Codes::LAYOUT, $draft->documents );
		self::assertSame( 'top', $draft->refused[ Codes::LAYOUT ]['stage_side'] ?? null, 'shown as typed' );

		$sent['layout'] = array(
			'stage_side' => ' left ',
			'board_size' => "large\n",
			'search'     => ' own',
		);
		$draft          = $this->editor->draft( $sent, self::stored() );
		self::assertSame( array(), $draft->problems, 'a choice is read without its outer spaces' );
		self::assertSame( array( 'schema_version' => 1, 'stage_side' => 'left', 'board_size' => 'large', 'search' => 'own', 'show_presets' => false ), $draft->documents[ Codes::LAYOUT ] );
	}
}
