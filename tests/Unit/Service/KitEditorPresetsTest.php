<?php
/**
 * What the Build tab sends: the presets, saved only when the rules accept them.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\Codes;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Builds;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Parts;
use CreativeBranding\SkateboardBuilder\Tests\Support\KitEditorFixture;
use PHPUnit\Framework\TestCase;

/**
 * Roadmap, milestone 4: "Presets: a preset that breaks a rule is refused". Presets are saved only when the rules accept them.
 */
final class KitEditorPresetsTest extends TestCase {

	use KitEditorFixture;

	/**
	 * A preset of the parts that fit, as the tab sends one.
	 *
	 * @param array<string, string> $picks Picks in place of these.
	 * @return array<string, mixed>
	 */
	private static function preset( array $picks = array(), string $name = 'Street' ): array {
		return array(
			'name'        => $name,
			'description' => 'For ledges and stairs.',
			'picks'       => $picks + array(
				'deck'     => '100',
				'trucks'   => '149',
				'wheels'   => '300',
				'risers'   => '',
				'bearings' => '500',
				'hardware' => '600',
				'grip'     => '700',
			),
		);
	}

	/**
	 * The kit as sent with two presets, the second, Narrow, on a 7.75 in deck the slot now offers, narrower than the
	 * 149 trucks' range.
	 *
	 * @return array<string, mixed>
	 */
	private function withNarrowPreset(): array {
		$this->kits->found['1'][] = Builds::deck( '7.75', 102 );
		$sent                     = self::sent();
		$sent['presets'][]        = self::preset();
		$sent['presets'][]        = self::preset( array( 'deck' => '102' ), 'Narrow' );
		return $sent;
	}

	public function test_a_preset_the_rules_accept_is_saved(): void {
		$sent              = self::sent();
		$sent['presets'][] = array(
			'name'  => '',
			'picks' => array( 'deck' => '' ),
		);
		$sent['presets'][] = 'not a row';
		$sent['presets'][] = self::preset();
		$draft             = $this->editor->draft( $sent, self::stored() );
		self::assertSame( array( '1', '2', '3', '4', '5', '6', '7' ), $this->kits->asked, 'each slot\'s parts are found once, for the presets and the count together' );
		self::assertSame( array(), $draft->problems );
		self::assertSame(
			array(
				'schema_version' => 1,
				'presets'        => array(
					array(
						'name'        => 'Street',
						'picks'       => array(
							'deck'     => 100,
							'trucks'   => 149,
							'wheels'   => 300,
							'bearings' => 500,
							'hardware' => 600,
							'grip'     => 700,
						),
						'description' => 'For ledges and stairs.',
					),
				),
			),
			$draft->documents[ self::PRESETS ]
		);
	}

	// D-252: a preset's rider photo, an attachment's ID, from the tab's Photo field.
	public function test_a_presets_photo_is_kept_by_its_id_and_an_empty_one_is_none(): void {
		$sent                = self::sent();
		$sent['presets'][]   = array( 'image' => ' 81 ' ) + self::preset();
		$sent['presets'][]   = array(
			'image' => '',
			'name'  => 'Park',
		) + self::preset();
		$saved               = $this->editor->draft( $sent, self::stored() )->documents[ self::PRESETS ]['presets'] ?? array();
		self::assertSame( array( 81, null ), array( $saved[0]['image'] ?? null, $saved[1]['image'] ?? null ) );
		$sent['presets'][0]['image'] = 'a photo';
		$wrong                       = $this->editor->draft( $sent, self::stored() );
		self::assertSame( array( 'presets[0].image' ), array_column( $wrong->problems, 'path' ), 'kept as sent, for the schema to refuse' );
	}

	public function test_a_preset_the_rules_refuse_is_not_saved_and_says_which_part_and_which_rule(): void {
		// A 7.75 in deck is narrower than the 149's range: R1 blocks the trucks.
		$sent = $this->withNarrowPreset();
		$draft                    = $this->editor->draft( $sent, self::stored() );

		self::assertSame( array( 'presets preset_part_blocked presets[1].picks.trucks' ), self::problems( $draft ) );
		self::assertSame(
			array(
				'preset'  => 'Narrow',
				'slot'    => 'trucks',
				'part'    => '149',
				'rule'    => 'r1',
				'message' => 'deck_below_range',
			),
			$draft->problems[0]['values']
		);
		self::assertArrayNotHasKey( self::PRESETS, $draft->documents, 'one preset refused, and none is saved' );
		self::assertArrayHasKey( self::SLOTS, $draft->documents );
		self::assertSame( 'Narrow', $draft->refused[ self::PRESETS ]['presets'][1]['name'] );
	}

	/**
	 * Issue #62: presets sent as they are stored, whose only fault is a part their slot doesn't offer now, are kept
	 * and named, not refused. Any other fault, or any edit, and they are held to the slots as before.
	 */
	public function test_unchanged_presets_whose_parts_the_slots_no_longer_offer_are_kept_and_named(): void {
		$sent = $this->withNarrowPreset();
		unset( $sent['rules']['r1']['enabled'] );
		$stored                  = self::stored();
		$stored[ self::PRESETS ] = $this->editor->draft( $sent, $stored )->documents[ self::PRESETS ];

		// The shop hides deck 100: Street names it.
		$this->kits->found['1'] = array( Builds::deck( '8.0', 101 ), Builds::deck( '7.75', 102 ) );
		$draft                  = $this->editor->draft( $sent, $stored );
		self::assertSame( array(), $draft->problems );
		self::assertArrayNotHasKey( self::PRESETS, $draft->documents, 'nothing to write' );
		self::assertArrayNotHasKey( self::PRESETS, $draft->refused );
		self::assertArrayHasKey( self::SLOTS, $draft->documents );
		self::assertSame(
			array(
				array(
					'path'   => 'presets[0].picks.deck',
					'values' => array(
						'preset' => 'Street',
						'slot'   => 'deck',
						'part'   => '100',
					),
				),
			),
			$draft->unoffered
		);

		// And its wheels: each part is named, in both presets.
		$this->kits->found['3'] = array();
		self::assertSame(
			array( 'presets[0].picks.deck', 'presets[0].picks.wheels', 'presets[1].picks.wheels' ),
			array_column( $this->editor->draft( $sent, $stored )->unoffered, 'path' )
		);

		// A fault of another kind beside it: R1 on again blocks Narrow's trucks, and the presets are refused.
		$this->kits->found['3'] = array( Builds::wheel( '54' ) );
		$rules                  = $sent;
		$rules['rules']['r1']['enabled'] = '1';
		$draft                  = $this->editor->draft( $rules, $stored );
		self::assertSame( array( 'presets preset_part_not_in_slot presets[0].picks.deck', 'presets preset_part_blocked presets[1].picks.trucks' ), self::problems( $draft ) );
		self::assertSame( array(), $draft->unoffered );

		// Edited, they are refused as before.
		$edited                       = $sent;
		$edited['presets'][0]['name'] = 'Street, edited';
		$draft                        = $this->editor->draft( $edited, $stored );
		self::assertSame( array( 'presets preset_part_not_in_slot presets[0].picks.deck' ), self::problems( $draft ) );
		self::assertArrayHasKey( self::PRESETS, $draft->refused );
		self::assertSame( array(), $draft->unoffered );
	}

	public function test_a_preset_names_only_its_slots_parts_and_fills_each_slot_a_build_must(): void {
		$stored = self::stored();
		foreach ( array(
			'presets preset_part_not_in_slot presets[0].picks.wheels' => array( 'wheels' => '500' ),
			'presets preset_part_not_in_slot presets[0].picks.deck'   => array( 'deck' => '999' ),
			'presets presets_slot_not_filled presets[0].picks.grip'   => array( 'grip' => '' ),
			'presets presets_unknown_slot presets[0].picks.sails'     => array( 'sails' => '9' ),
			'presets document_bad_key presets[0].picks.Sails'         => array( 'Sails' => '9' ),
		) as $expected => $picks ) {
			$sent              = self::sent();
			$sent['presets'][] = self::preset( $picks );
			$draft             = $this->editor->draft( $sent, $stored );
			self::assertSame( array( $expected ), self::problems( $draft ) );
			self::assertArrayNotHasKey( self::PRESETS, $draft->documents, $expected );
		}

		$sent              = self::sent();
		$sent['presets'][] = self::preset( array(), '' );
		self::assertSame( array( 'presets document_out_of_range presets[0].name' ), self::problems( $this->editor->draft( $sent, $stored ) ) );

		$sent = self::sent();
		for ( $n = 0; $n < 7; $n++ ) {
			$sent['presets'][] = self::preset( array(), 'Preset ' . $n );
		}
		self::assertSame( array( 'presets ' . Codes::PRESETS_COUNT . ' presets' ), self::problems( $this->editor->draft( $sent, $stored ) ), 'six at most' );
	}

	public function test_a_preset_with_a_part_that_is_sold_out_is_saved_since_stock_comes_and_goes(): void {
		$this->kits->found['3'] = array( Parts::of( array( 'wheel_diameter' => '54', 'set_size' => 4 ), 300, 1000, '', false ) );
		$sent                   = self::sent();
		$sent['presets'][]      = self::preset();
		$draft                  = $this->editor->draft( $sent, self::stored() );
		self::assertSame( array(), $draft->problems );
		self::assertArrayHasKey( self::PRESETS, $draft->documents );
	}

	public function test_presets_are_held_to_the_slots_and_rules_being_saved_with_them(): void {
		// The deck's slot now takes category 8, where deck 100 is not.
		$this->kits->found['8']            = array( Builds::deck( '8.5', 105 ) );
		$sent                              = self::sent();
		$sent['slots'][0]['categories']    = array( '8' );
		$sent['presets'][]                 = self::preset();
		self::assertSame( array( 'presets preset_part_not_in_slot presets[0].picks.deck' ), self::problems( $this->editor->draft( $sent, self::stored() ) ) );

		// With R1 switched off in the same save, the narrow deck's preset is accepted.
		$this->kits->found['1'][] = Builds::deck( '7.75', 102 );
		$sent                     = self::sent();
		$sent['presets'][]        = self::preset( array( 'deck' => '102' ) );
		unset( $sent['rules']['r1']['enabled'] );
		self::assertSame( array(), $this->editor->draft( $sent, self::stored() )->problems );
	}

	public function test_presets_are_held_to_what_is_stored_when_what_was_sent_is_refused_and_wait_when_there_is_neither(): void {
		$sent                           = self::sent();
		$sent['slots'][0]['categories'] = array( '8' );
		$sent['slots'][2]['units']      = 'four';
		$sent['presets'][]              = self::preset();
		$draft                          = $this->editor->draft( $sent, self::stored() );
		self::assertSame( array( 'slots document_wrong_type slots[2].units' ), self::problems( $draft ), 'the stored slots still take deck 100' );
		self::assertArrayHasKey( self::PRESETS, $draft->documents );

		// A new kit whose slots were refused has nothing to hold a preset to.
		$new   = array_fill_keys( array( self::SLOTS, self::RULES, self::PRESETS, self::ASSEMBLY ), null );
		$draft = $this->editor->draft( $sent, $new );
		self::assertSame( array( 'slots document_wrong_type slots[2].units', 'presets presets_without_slots presets' ), self::problems( $draft ) );
		self::assertSame( array( self::RULES, self::ASSEMBLY ), array_keys( $draft->documents ) );

		// With no preset sent there is nothing to wait for: an empty list is saved.
		$sent['presets'] = array();
		self::assertSame( array( self::RULES, self::ASSEMBLY, self::PRESETS ), array_keys( $this->editor->draft( $sent, $new )->documents ) );
	}

	// The auditor's should-fix 3, milestone 4: the slots were saved on their own while the presets sent with them were
	// refused, and the stored presets and the new slots then made a kit that does not read, which no shopper can open.
	public function test_slots_that_the_presets_left_in_force_cannot_live_with_are_not_saved(): void {
		$with            = self::sent();
		$with['presets'] = array( self::preset() );
		$first           = $this->editor->draft( $with, self::stored() );
		self::assertSame( array(), $first->problems );
		$stored = array_merge( self::stored(), $first->documents );

		// The risers' slot, which the stored preset leaves empty, is now one a build must have.
		$sent = $with;
		foreach ( $sent['slots'] as $at => $slot ) {
			if ( 'risers' === $slot['key'] ) {
				$sent['slots'][ $at ]['required'] = '1';
			}
		}
		$draft = $this->editor->draft( $sent, $stored );
		self::assertSame( array( 'presets presets_slot_not_filled presets[0].picks.risers', 'slots slots_leave_presets slots' ), self::problems( $draft ) );
		self::assertArrayNotHasKey( self::SLOTS, $draft->documents );
		self::assertArrayHasKey( self::SLOTS, $draft->refused );

		// The same slots with the presets not sent at all.
		unset( $sent['presets'] );
		$draft = $this->editor->draft( $sent, $stored );
		self::assertSame( array( 'slots slots_leave_presets slots' ), self::problems( $draft ) );
		self::assertArrayNotHasKey( self::SLOTS, $draft->documents );

		// Slots refused for themselves are said once, as what is wrong with them, and not again for the presets.
		$bad                    = $sent;
		$bad['slots'][0]['key'] = 'Not A Key';
		$told                   = self::problems( $this->editor->draft( $bad, $stored ) );
		self::assertNotSame( array(), $told );
		self::assertNotContains( 'slots slots_leave_presets slots', $told );

		// And with the preset put right in the same save, both are saved.
		$sent['presets'] = array( self::preset( array( 'risers' => '400' ) ) );
		$this->kits->found['4'] ??= array();
		$draft                   = $this->editor->draft( $sent, $stored );
		self::assertNotContains( 'slots slots_leave_presets slots', self::problems( $draft ) );

		// Slots the stored presets can live with are saved as before.
		$sent = self::sent();
		unset( $sent['presets'] );
		$sent['slots'][0]['label'] = 'Board';
		self::assertSame( array(), $this->editor->draft( $sent, $stored )->problems );
	}

	public function test_a_new_kit_with_refused_rules_holds_its_presets_to_the_usual_rules(): void {
		$new                             = array_fill_keys( array( self::SLOTS, self::RULES, self::PRESETS, self::ASSEMBLY ), null );
		$this->kits->found['1'][]        = Builds::deck( '7.75', 102 );
		$sent                            = self::sent();
		$sent['rules']['r1']['axle_fit'] = 'snug';
		$sent['assembly']['fee']         = 'free';
		$sent['presets'][]               = self::preset( array( 'deck' => '102' ) );
		self::assertSame(
			array(
				'rules document_bad_measure r1.axle_fit',
				'assembly document_bad_measure fee',
				'presets preset_part_blocked presets[0].picks.trucks',
			),
			self::problems( $this->editor->draft( $sent, $new ) )
		);
	}

	public function test_parts_with_no_set_size_in_a_slot_that_takes_more_than_one_are_counted_r7(): void {
		$bare                   = static fn( int $id ): Part => Parts::of( array( 'wheel_diameter' => '54' ), $id );
		$this->kits->found['3'] = array( Builds::wheel( '54' ), $bare( 301 ), $bare( 302 ) );
		// A deck needs none: its slot takes one (D-064).
		$this->kits->found['1'] = array( Parts::of( array( 'deck_width' => '8.5' ), 100 ) );
		$draft                  = $this->editor->draft( self::sent(), self::stored() );
		self::assertSame( array(), $draft->problems, 'the kit is saved: its parts are filled in afterwards' );
		self::assertSame(
			array(
				array(
					'code'  => Codes::SET_SIZE,
					'slot'  => 'wheels',
					'count' => 2,
				),
			),
			$draft->notes
		);
		self::assertSame( 'set_size_missing', Codes::SET_SIZE );
	}

	public function test_no_part_is_counted_while_the_slots_are_refused_and_a_new_kit_has_none_stored(): void {
		$this->kits->found['3'][]  = Parts::of( array( 'wheel_diameter' => '54' ), 301 );
		$sent                      = self::sent();
		$sent['slots'][2]['units'] = 'four';
		$new                       = array_fill_keys( array( self::SLOTS, self::RULES, self::PRESETS, self::ASSEMBLY ), null );
		self::assertSame( array(), $this->editor->draft( $sent, $new )->notes );
		self::assertCount( 1, $this->editor->draft( $sent, self::stored() )->notes, 'the stored slots are still the kit\'s' );
	}

	public function test_a_document_its_schema_refuses_is_not_saved_whatever_the_domain_made_of_it(): void {
		$this->schemaRefuses = array( self::ASSEMBLY => 'rest_additional_properties_forbidden' );
		$draft               = $this->editor->draft( self::sent(), self::stored() );
		self::assertSame( array( 'assembly document_schema ' ), self::problems( $draft ) );
		self::assertSame( array( 'schema' => 'rest_additional_properties_forbidden' ), $draft->problems[0]['values'] );
		self::assertSame( array( self::SLOTS, self::RULES, self::PRESETS ), array_keys( $draft->documents ) );
		self::assertSame( array( self::ASSEMBLY ), array_keys( $draft->refused ) );

		$this->schemaRefuses = array( self::PRESETS => 'rest_too_many_items' );
		self::assertSame( array( 'presets document_schema ' ), self::problems( $this->editor->draft( self::sent(), self::stored() ) ) );
	}

	public function test_every_part_a_preset_names_wrongly_is_said_and_a_sold_out_one_hides_no_misfit(): void {
		// The deck is sold out, which is let through, and too narrow for the trucks, which is not.
		$this->kits->found['1'] = array( Parts::of( array( 'deck_width' => '7.75', 'deck_length' => '32', 'hole_pattern' => 'new_school' ), 102, 1000, '', false ) );
		$sent                   = self::sent();
		$sent['presets'][]      = self::preset( array( 'deck' => '102' ) );
		$sent['presets'][]      = self::preset(
			array(
				'deck'   => '102',
				'wheels' => '999',
				'grip'   => '998',
			),
			'Two wrong'
		);
		self::assertSame(
			array(
				'presets preset_part_blocked presets[0].picks.trucks',
				'presets preset_part_not_in_slot presets[1].picks.wheels',
				'presets preset_part_not_in_slot presets[1].picks.grip',
				'presets preset_part_blocked presets[1].picks.trucks',
			),
			self::problems( $this->editor->draft( $sent, self::stored() ) )
		);
		self::assertCount( 7, $this->kits->asked, 'two presets, and each slot asked once' );
	}

	public function test_presets_are_held_to_the_rules_sent_when_the_slots_were_not(): void {
		$this->kits->found['1'][] = Builds::deck( '7.75', 102 );
		$sent                     = self::sent();
		$sent['presets'][]        = self::preset( array( 'deck' => '102' ) );
		unset( $sent['slots'], $sent['rules']['r1']['enabled'] );
		$draft = $this->editor->draft( $sent, self::stored() );
		self::assertSame( array(), $draft->problems );
		self::assertSame( array( self::RULES, self::ASSEMBLY, self::PRESETS ), array_keys( $draft->documents ) );
	}

	public function test_only_the_slots_that_take_more_than_one_are_asked_for_their_parts_and_each_short_slot_is_noted(): void {
		$this->kits->found['3'] = array( Parts::of( array( 'wheel_diameter' => '54' ), 301 ) );
		$this->kits->found['5'] = array( Parts::of( array( 'bearing_bore' => '8' ), 501 ) );
		$draft                  = $this->editor->draft( self::sent(), self::stored() );
		self::assertSame( array( 'wheels', 'bearings' ), array_column( $draft->notes, 'slot' ) );
		self::assertSame( array( 1, 1 ), array_column( $draft->notes, 'count' ) );
		self::assertSame( array( '2', '3', '4', '5', '6' ), $this->kits->asked, 'the deck and the grip take one of any part' );
	}
}
