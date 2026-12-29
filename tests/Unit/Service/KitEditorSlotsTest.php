<?php
/**
 * What the Build tab sends: the slots, checked and made into the kit's documents.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Domain\Kit\KeyPattern;
use CreativeBranding\SkateboardBuilder\Domain\Measure\TypedDigits;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\Codes;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\SlotsDocument;
use CreativeBranding\SkateboardBuilder\Tests\Support\KitEditorFixture;
use PHPUnit\Framework\TestCase;

/**
 * Spec, Admin, The kit's Build tab: each setting is checked against its schema; one that fails isn't saved, the rest saves, and each problem is named with its field. The slots keep their keys, and what is wrong with them is named.
 */
final class KitEditorSlotsTest extends TestCase {

	use KitEditorFixture;

	public function test_the_kit_sent_back_unchanged_is_the_four_documents_it_was(): void {
		$draft = $this->editor->draft( self::sent(), self::stored() );
		self::assertSame( array(), $draft->problems );
		self::assertSame( array(), $draft->refused );
		self::assertSame( array(), $draft->notes );
		self::assertEquals( self::stored(), $draft->documents );
		self::assertSame( array( self::SLOTS, self::RULES, self::ASSEMBLY, self::PRESETS ), array_keys( $draft->documents ) );
	}

	public function test_a_section_the_tab_did_not_send_is_left_as_it_is(): void {
		$sent = self::sent();
		unset( $sent['rules'], $sent['presets'] );
		$sent['slots'] = 'not rows';
		$draft         = $this->editor->draft( $sent, self::stored() );
		self::assertSame( array( self::ASSEMBLY ), array_keys( $draft->documents ) );
		self::assertSame( array(), $draft->problems );
		self::assertSame( array(), $this->editor->draft( array(), self::stored() )->documents );
	}

	public function test_a_slot_keeps_its_key_whatever_its_label_becomes_and_a_new_one_gets_its_key_once(): void {
		$sent                       = self::sent();
		$sent['slots'][0]['label']  = 'Planche';
		$sent['slots'][0]['help']   = '  Start here.  ';
		$sent['slots'][0]['brands'] = array( '12', '12', 'x', '0', '-4', '15' );
		$sent['slots'][0]['default'] = '100';
		$sent['slots'][0]['attributes'] = array(
			'pa_shape' => array( '31', '32' ),
			'pa_empty' => array(),
		);
		// A new slot the rules know, by its kind; one they do not, by its label; and, before them, a row left blank
		// and something that is no row.
		$sent['slots'][] = array(
			'key'   => '',
			'label' => '',
			'units' => '1',
		);
		$sent['slots'][] = 'not a row';
		$sent['slots'][] = array(
			'key'   => '',
			'kind'  => 'spacers',
			'label' => 'Entretoises',
			'units' => '4',
		);
		$sent['slots'][] = array(
			'key'   => 'forged',
			'kind'  => 'other',
			'label' => '  Stickers & Wax!  ',
			'units' => '1',
			'products' => array( '900' ),
		);
		$sent['slots'][] = array(
			'key'   => '',
			'kind'  => 'other',
			'label' => 'Stickers / wax',
			'units' => '1',
		);
		$long            = str_repeat( 'L', 32 );
		$sent['slots'][] = array(
			'key'   => '',
			'label' => $long,
			'units' => '1',
		);
		$sent['slots'][] = array(
			'key'        => '',
			'label'      => $long,
			'units'      => '1',
			'attributes' => array( '12' => array( '3' ) ),
		);

		$draft = $this->editor->draft( $sent, self::stored() );
		self::assertSame( array( 'slots document_bad_key slots[11].sources.attributes[0].taxonomy' ), self::problems( $draft ), 'an attribute that is no taxonomy' );
		$slots = $draft->refused[ self::SLOTS ]['slots'];
		self::assertSame( '12', $slots[11]['sources']['attributes'][0]['taxonomy'] );
		self::assertSame(
			array(
				'key'      => 'deck',
				'label'    => 'Planche',
				'required' => true,
				'units'    => 1,
				'help'     => 'Start here.',
				'sources'  => array(
					'categories' => array( 1 ),
					'brands'     => array( 12, 15 ),
					'attributes' => array(
						array(
							'taxonomy' => 'pa_shape',
							'terms'    => array( 31, 32 ),
						),
					),
				),
				'default'  => 100,
			),
			$slots[0]
		);
		self::assertSame( array( 'deck', 'trucks', 'wheels', 'risers', 'bearings', 'hardware', 'grip', 'spacers', 'stickers_wax', 'stickers_wax_2', str_repeat( 'l', 32 ), str_repeat( 'l', 30 ) . '_2' ), array_column( $slots, 'key' ) );
		self::assertSame(
			array(
				'key'      => 'stickers_wax',
				'label'    => 'Stickers & Wax!',
				'required' => false,
				'units'    => 1,
				'sources'  => array( 'products' => array( 900 ) ),
			),
			$slots[8],
			'a key the kit does not have is not taken from the form'
		);
	}

	public function test_a_key_made_from_a_label_is_a_key_whatever_the_label(): void {
		self::assertSame( 'slot', SlotsDocument::keyFrom( '…' ) );
		self::assertSame( 'slot', SlotsDocument::keyFrom( '' ) );
		self::assertSame( 's_4_wheels', SlotsDocument::keyFrom( '4 wheels' ) );
		self::assertSame( 'crous', SlotsDocument::keyFrom( 'Écrous' ) );
		self::assertSame( 'a_b', SlotsDocument::keyFrom( '--A   b--' ) );
		self::assertSame( str_repeat( 'a', 32 ), SlotsDocument::keyFrom( str_repeat( 'A', 40 ) ) );
		self::assertSame( str_repeat( 'a', 31 ), SlotsDocument::keyFrom( str_repeat( 'a', 31 ) . ' b' ), 'cut at 32 with no underscore left at its end' );
		// The 1.9.0 release audit's COH-A5 (D-2336): the longest key made is the longest KeyPattern takes.
		$longest = SlotsDocument::keyFrom( str_repeat( 'A', 80 ) );
		self::assertTrue( KeyPattern::is( $longest ) );
		self::assertFalse( KeyPattern::is( $longest . 'a' ), 'no longer key is one' );
	}

	public function test_each_thing_wrong_with_a_slot_is_named_with_its_field_and_no_slot_is_saved(): void {
		$sent                      = self::sent();
		$sent['slots'][1]['label'] = '';
		$sent['slots'][2]['label'] = str_repeat( 'w', 81 );
		$sent['slots'][3]['units'] = 'two';
		$sent['slots'][4]['units'] = '0';
		$sent['slots'][5]['units'] = '100';
		$sent['slots'][6]['help']  = str_repeat( 'h', 301 );
		$draft                     = $this->editor->draft( $sent, self::stored() );
		self::assertSame(
			array(
				'slots document_out_of_range slots[1].label',
				'slots document_out_of_range slots[2].label',
				'slots document_wrong_type slots[3].units',
				'slots ' . Codes::UNITS_RANGE . ' slots[4].units',
				'slots ' . Codes::UNITS_RANGE . ' slots[5].units',
				'slots document_out_of_range slots[6].help',
			),
			self::problems( $draft )
		);
		self::assertArrayNotHasKey( self::SLOTS, $draft->documents );
		self::assertSame( array( self::RULES, self::ASSEMBLY, self::PRESETS ), array_keys( $draft->documents ), 'the rest saves' );
		self::assertSame( array( self::SLOTS ), array_keys( $draft->refused ) );
		self::assertSame( 'two', $draft->refused[ self::SLOTS ]['slots'][3]['units'], 'what was typed is kept to show again' );
	}

	// The 1.14.0 whole read's SRV-33 (`TypedDigits`): units typed in nine digits are a number, out of range; in ten,
	// what was typed, of the wrong type.
	public function test_units_of_nine_digits_are_a_number_and_of_ten_are_what_was_typed(): void {
		$sent                      = self::sent();
		$sent['slots'][1]['units'] = '999999999';
		$sent['slots'][2]['units'] = '1234567890';
		self::assertSame(
			array(
				'slots ' . Codes::UNITS_RANGE . ' slots[1].units',
				'slots document_wrong_type slots[2].units',
			),
			self::problems( $this->editor->draft( $sent, self::stored() ) )
		);
	}

	public function test_what_is_wrong_with_the_slots_together_is_named_once_the_rows_read(): void {
		$stored = self::stored();

		$sent = self::sent();
		array_unshift( $sent['slots'], array_pop( $sent['slots'] ) );
		self::assertSame( array( 'slots slots_deck_not_first slots[0].key' ), self::problems( $this->editor->draft( $sent, $stored ) ) );

		$sent                      = self::sent();
		list( $risers, $bearings, $hardware ) = array( $sent['slots'][3], $sent['slots'][4], $sent['slots'][5] );
		$sent['slots'][3]          = $hardware;
		$sent['slots'][4]          = $bearings;
		$sent['slots'][5]          = $risers;
		self::assertSame( array( 'slots slots_risers_after_hardware slots[5].key' ), self::problems( $this->editor->draft( $sent, $stored ) ) );

		$sent            = self::sent();
		$sent['slots'][] = array(
			'key'   => '',
			'kind'  => 'wheels',
			'label' => 'More wheels',
			'units' => '4',
		);
		self::assertSame( array( 'slots document_duplicate slots[7].key' ), self::problems( $this->editor->draft( $sent, $stored ) ), 'a kind the kit already has is not given another key' );

		$sent = self::sent();
		for ( $n = 0; $n < 14; $n++ ) {
			$sent['slots'][] = array(
				'key'   => '',
				'kind'  => 'other',
				'label' => 'Extra ' . $n,
				'units' => '1',
			);
		}
		self::assertSame( array( 'slots ' . Codes::SLOTS_COUNT . ' slots' ), self::problems( $this->editor->draft( $sent, $stored ) ), 'twenty at most' );

		$sent          = self::sent();
		$sent['slots'] = array();
		self::assertSame( array( 'slots ' . Codes::SLOTS_COUNT . ' slots' ), self::problems( $this->editor->draft( $sent, $stored ) ), 'and one at least' );
	}
}
