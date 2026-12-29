<?php
/**
 * The Build tab's Rules card.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Fields;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\RuleKeys;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Rules;
use CreativeBranding\SkateboardBuilder\Domain\Rule\RuleId;
use CreativeBranding\SkateboardBuilder\Tests\Support\FormFields;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.6.0 audit's S13-3: the Rules card under mutation testing. Each rule is named by what it checks (D-609), its
 * settings shown while it is on, and the riser suggestions a list of at most six.
 */
final class RulesTest extends TestCase {

	/**
	 * A kit's rules, as its document holds them.
	 *
	 * @return array<string, mixed>
	 */
	private static function document(): array {
		return array(
			'r1' => array(
				'enabled'         => true,
				'range_tolerance' => '0.125',
				'axle_fit'        => '0.25',
				'axle_warn'       => '0.5',
			),
			'r2' => array( 'enabled' => false ),
			'r3' => array(
				'enabled' => true,
				'limits'  => array(
					'low'  => '53',
					'mid'  => '56',
					'high' => '60',
				),
				'risers'  => array(
					array(
						'over'  => '2',
						'riser' => '0.125',
					),
					array(
						'over'  => '',
						'riser' => '',
					),
					array(
						'over'  => '4',
						'riser' => '0.25',
						'note'  => 'a key the list has no column for',
					),
					array( 'over' => '5' ),
					array( 'riser' => '0.375' ),
				),
			),
			'r4' => 'not a rule',
			'r6' => array(
				'enabled'      => true,
				'check_length' => true,
			),
		);
	}

	public function test_each_rule_is_named_by_what_it_checks(): void {
		self::assertSame(
			array(
				'Truck fits the deck\'s width',
				'Mounting holes match',
				'Wheels clear the trucks',
				'Bolts are long enough',
				'Bearings fit the wheels',
				'Grip tape covers the deck',
			),
			array_map( array( Rules::class, 'name' ), array( 'r1', 'r2', 'r3', 'r4', 'r5', 'r6' ) )
		);
	}

	public function test_the_card_counts_the_rules_that_are_on_and_lists_its_fields(): void {
		$form = Rules::form( self::document() );
		$card = $form['card']->toArray();
		self::assertSame( 'rules_card', $card['id'] );
		self::assertSame( 'Rules', $card['label'] );
		self::assertSame( array( 'r1_on', 'r1_range', 'r1_fit', 'r1_warn', 'r2_on', 'r3_on', 'r3_low', 'r3_mid', 'r3_high', 'r3_risers', 'r4_on', 'r5_on', 'r6_on', 'r6_length' ), $card['fields'] );
		self::assertFalse( $card['open'] );
		self::assertSame( 'rules_said', $card['summary'] );
		self::assertSame( 'Quantities are always checked. Wheelbase and deck length change how a board turns, not whether it fits, so no rule checks them.', $card['description'] );

		$fields = FormFields::byId( $form['fields'] );
		self::assertSame( array( 'r1_on', 'r1_range', 'r1_fit', 'r1_warn', 'r2_on', 'r3_on', 'r3_low', 'r3_mid', 'r3_high', 'r3_risers', 'r4_on', 'r5_on', 'r6_on', 'r6_length', 'rules_said' ), array_keys( $fields ) );
		self::assertSame( '3 of 6 rules checked', $fields['rules_said']['value'] );
		self::assertSame( '0 of 6 rules checked', FormFields::byId( Rules::form( array() )['fields'] )['rules_said']['value'] );
		// The plural is the count said, not the six there are: a language whose 1 is singular wrote "1 règles" (the 1.10.0
		// audit's ALL-A-4, D-2984).
		self::assertSame( '1 of 6 rule checked', FormFields::byId( Rules::form( array( 'r4' => array( 'enabled' => true ) ) )['fields'] )['rules_said']['value'] );
	}

	public function test_each_rule_is_a_switch_on_its_path_ticked_as_the_kit_has_it(): void {
		$fields = FormFields::byId( Rules::form( self::document() )['fields'] );
		$on     = array();
		foreach ( array( 'r1', 'r2', 'r3', 'r4', 'r5', 'r6' ) as $key ) {
			$field = $fields[ $key . '_on' ];
			self::assertSame( 'cbuild_kit[rules][' . $key . '][enabled]', $field['name'] );
			self::assertSame( Rules::name( $key ), $field['label'] );
			self::assertSame( 'boolean', $field['type'] );
			$on[ $key ] = $field['value'];
		}
		self::assertSame(
			array(
				'r1' => '1',
				'r2' => '',
				'r3' => '1',
				'r4' => '',
				'r5' => '',
				'r6' => '1',
			),
			$on
		);
	}

	public function test_a_rules_settings_show_while_it_is_on_with_the_units_after_them(): void {
		$fields = FormFields::byId( Rules::form( self::document() )['fields'] );
		foreach ( array( 'r1_range', 'r1_fit', 'r1_warn' ) as $id ) {
			self::assertSame( 'in', $fields[ $id ]['suffix'] ?? null, $id );
			self::assertArrayHasKey( 'description', $fields[ $id ], $id );
		}
		self::assertSame( 'cbuild_kit[rules][r1][range_tolerance]', $fields['r1_range']['name'] );
		self::assertSame( '0.125', $fields['r1_range']['value'] );
		self::assertSame( '0.25', $fields['r1_fit']['value'] );
		self::assertSame( '0.5', $fields['r1_warn']['value'] );
		foreach ( array( 'r1_range', 'r1_fit', 'r1_warn' ) as $id ) {
			self::assertSame( array( 'r1_on' => array( 'true' ) ), $fields[ $id ]['visibleWhen'] ?? null, $id );
		}
		foreach ( array( 'r3_low', 'r3_mid', 'r3_high', 'r3_risers' ) as $id ) {
			self::assertSame( array( 'r3_on' => array( 'true' ) ), $fields[ $id ]['visibleWhen'] ?? null, $id );
		}
		foreach ( array( 'r3_low', 'r3_mid', 'r3_high' ) as $id ) {
			self::assertSame( 'mm', $fields[ $id ]['suffix'] ?? null, $id );
		}
		self::assertSame( array( '53', '56', '60' ), array( $fields['r3_low']['value'], $fields['r3_mid']['value'], $fields['r3_high']['value'] ) );
		self::assertSame( 'cbuild_kit[rules][r3][limits][low]', $fields['r3_low']['name'] );
		self::assertArrayHasKey( 'description', $fields['r3_low'] );
		self::assertArrayNotHasKey( 'description', $fields['r3_mid'] );

		self::assertSame( array( 'r6_on' => array( 'true' ) ), $fields['r6_length']['visibleWhen'] ?? null );
		self::assertSame( 'cbuild_kit[rules][r6][check_length]', $fields['r6_length']['name'] );
		self::assertSame( '1', $fields['r6_length']['value'] );
		self::assertSame( '', FormFields::byId( Rules::form( array() )['fields'] )['r6_length']['value'] );
	}

	public function test_the_riser_suggestions_are_a_list_of_the_rows_that_say_something(): void {
		$risers = FormFields::byId( Rules::form( self::document() )['fields'] )['r3_risers'];
		self::assertSame( 'cbuild_kit[rules][r3][risers]', $risers['name'] );
		self::assertSame( 'Riser suggestions', $risers['label'] );
		self::assertSame(
			array(
				array(
					'over'  => '2',
					'riser' => '0.125',
				),
				array(
					'over'  => '4',
					'riser' => '0.25',
				),
				array(
					'over'  => '5',
					'riser' => '',
				),
				array(
					'over'  => '',
					'riser' => '0.375',
				),
			),
			$risers['rows'],
			'each row that says something, with no more than its columns'
		);
		self::assertSame( array( array( 'required' => true ), array( 'required' => true ) ), array_column( $risers['columns'], 'rules' ) );
		self::assertSame( array( 'mm', 'in' ), array_column( $risers['columns'], 'suffix' ) );
		self::assertSame( 6, $risers['max'] );
		self::assertSame( 'cbuild-kit-rules-r3-risers-0-over', $risers['at'] );
		self::assertSame( "The suggestion for %1\$s\u{a0}mm is now %2\$s of %3\$s.", $risers['moved'] );
		self::assertSame( 'The rule holds 6 suggestions at most.', $risers['words']['full'] );
		self::assertSame( 'For a wheel a little over the limit, the riser that lets it fit. Smallest first.', $risers['description'] );
	}

	public function test_the_form_with_no_script_draws_each_rule_with_its_settings(): void {
		$groups = ( new Rules( new Fields( array( 'cbuild-kit-rules-r1-axle_fit' => 'Wrong.' ) ) ) )->groups( self::document() );
		self::assertSame(
			array( 'cbuild-kit-rules-r1', 'cbuild-kit-rules-r2', 'cbuild-kit-rules-r3', 'cbuild-kit-rules-r4', 'cbuild-kit-rules-r5', 'cbuild-kit-rules-r6', 'cbuild-kit-rules-r7', 'cbuild-kit-rules-r8' ),
			array_column( $groups, 'id' )
		);
		self::assertSame(
			array( Rules::name( 'r1' ), Rules::name( 'r2' ), Rules::name( 'r3' ), Rules::name( 'r4' ), Rules::name( 'r5' ), Rules::name( 'r6' ), 'Quantities', 'Wheelbase and deck length' ),
			array_column( $groups, 'legend' )
		);

		$r1 = $groups[0]['fields'];
		self::assertSame( array( 'cbuild-kit-rules-r1-enabled', 'cbuild-kit-rules-r1-range_tolerance', 'cbuild-kit-rules-r1-axle_fit', 'cbuild-kit-rules-r1-axle_warn' ), array_column( $r1, 'id' ) );
		self::assertSame( array( 'cbuild_kit[rules][r1][enabled]', 'cbuild_kit[rules][r1][range_tolerance]', 'cbuild_kit[rules][r1][axle_fit]', 'cbuild_kit[rules][r1][axle_warn]' ), array_column( $r1, 'name' ) );
		self::assertSame( array( '1', '0.125', '0.25', '0.5' ), array_column( $r1, 'value' ) );
		self::assertSame( array( 'checkbox', 'text', 'text', 'text' ), array_column( $r1, 'type' ) );
		// ALL-B-1 (D-2393): each rule's switch is named by what the rule checks, as the admin kit's toggle is, not
		// "Check this rule" six times over.
		self::assertSame( array_slice( array_column( $groups, 'legend' ), 0, 6 ), array_map( static fn( array $group ): string => $group['fields'][0]['label'], array_slice( $groups, 0, 6 ) ) );
		self::assertSame( 'Allowed outside the maker\'s deck range (in)', $r1[1]['label'] );
		self::assertSame( 'A truck fits a deck inside the range its maker publishes. 0 holds to the range.', $r1[1]['note'] );
		self::assertSame( 'Wrong.', $r1[2]['error'] );
		self::assertSame( 'Further than this and the truck is not offered.', $r1[3]['note'] );

		self::assertSame( array( '' ), array_column( $groups[1]['fields'], 'value' ), 'a rule that is off' );
		self::assertSame( array( '' ), array_column( $groups[3]['fields'], 'value' ), 'a rule the document holds no settings for' );

		self::assertSame( array( 4, 1, 16, 1, 1, 2, 1, 1 ), array_map( static fn( array $group ): int => count( $group['fields'] ), $groups ), 'each rule\'s switch and settings' );
		self::assertSame( array( 'cbuild-kit-rules-r4-enabled' ), array_column( $groups[3]['fields'], 'id' ) );
		self::assertSame( array( 'cbuild-kit-rules-r5-enabled' ), array_column( $groups[4]['fields'], 'id' ) );

		$r3 = $groups[2]['fields'];
		self::assertSame(
			array( 'cbuild-kit-rules-r3-enabled', 'cbuild-kit-rules-r3-limits-low', 'cbuild-kit-rules-r3-limits-mid', 'cbuild-kit-rules-r3-limits-high', 'cbuild-kit-rules-r3-risers-0-over', 'cbuild-kit-rules-r3-risers-0-riser' ),
			array_slice( array_column( $r3, 'id' ), 0, 6 )
		);
		self::assertSame( 'cbuild-kit-rules-r3-risers-5-riser', $r3[15]['id'], 'the five rows the kit has and one spare, six at most' );
		self::assertSame( 'cbuild_kit[rules][r3][limits][low]', $r3[1]['name'] );
		self::assertSame( 'cbuild_kit[rules][r3][risers][2][riser]', $r3[9]['name'] );
		self::assertSame( array( '1', '53', '56', '60', '2', '0.125', '', '', '4', '0.25', '5', '', '', '0.375', '', '' ), array_column( $r3, 'value' ) );
		self::assertSame( 'Used where a truck gives no figure of its own.', $r3[1]['note'] );
		self::assertSame( '', $r3[2]['note'] );
		self::assertSame( 'Suggestion 1: for a wheel over the limit by up to (mm)', $r3[4]['label'] );
		self::assertSame( 'Suggestion 6: the riser to suggest (in)', $r3[15]['label'] );

		$r6 = $groups[5]['fields'];
		self::assertSame( array( 'cbuild-kit-rules-r6-enabled', 'cbuild-kit-rules-r6-check_length' ), array_column( $r6, 'id' ) );
		self::assertSame( array( '1', '1' ), array_column( $r6, 'value' ) );
		self::assertSame( 'cbuild_kit[rules][r6][check_length]', $r6[1]['name'] );

		foreach ( array( 6, 7 ) as $at ) {
			self::assertSame( 'static', $groups[ $at ]['fields'][0]['type'] );
			self::assertSame( '', $groups[ $at ]['fields'][0]['name'] );
		}
		self::assertSame( 'cbuild-kit-rules-r7', $groups[6]['fields'][0]['id'] );
		self::assertSame( 'cbuild-kit-rules-r8', $groups[7]['fields'][0]['id'] );
		self::assertStringStartsWith( 'Always checked.', (string) $groups[6]['fields'][0]['value'] );
		self::assertStringStartsWith( 'No rule.', (string) $groups[7]['fields'][0]['value'] );
	}

	public function test_the_length_check_is_off_where_the_kit_says_nothing_of_it(): void {
		$groups = ( new Rules( new Fields() ) )->groups( array( 'r6' => array( 'enabled' => true ) ) );
		self::assertSame( array( '1', '' ), array_column( $groups[5]['fields'], 'value' ) );
	}

	public function test_the_spare_riser_rows_stop_at_the_most_the_rule_holds(): void {
		$rows   = array_fill(
			0,
			5,
			array(
				'over'  => '1',
				'riser' => '0.125',
			)
		);
		$groups = ( new Rules( new Fields() ) )->groups( array( 'r3' => array( 'risers' => $rows ) ) );
		self::assertCount( 1 + 3 + 2 * 6, $groups[2]['fields'] );
		self::assertCount( 1 + 3 + 2 * 2, ( new Rules( new Fields() ) )->groups( array() )[2]['fields'], 'two spare rows where the kit has none' );
	}

	/**
	 * The 1.9.0 release audit's COH-B-4 (D-2345), as AdminFormPairsTest holds the Settings and Assembly cards: each
	 * setting the admin kit shows goes to the control the page with no script draws, labelled and helped alike.
	 */
	public function test_each_setting_is_the_same_control_on_the_page_and_in_the_kit(): void {
		$drawn = array();
		foreach ( ( new Rules( new Fields() ) )->groups( self::document() ) as $group ) {
			foreach ( $group['fields'] as $row ) {
				$drawn[ $row['id'] ] = $row;
			}
		}
		$seen = 0;
		foreach ( FormFields::byId( Rules::form( self::document() )['fields'] ) as $id => $kit ) {
			$row = $drawn[ $kit['at'] ?? '' ] ?? null;
			// The riser suggestions are one list in the kit and a field a row on the page; their test is above.
			if ( null === $row || 'text' !== $row['type'] || 'r3_risers' === $id ) {
				continue;
			}
			++$seen;
			self::assertStringStartsWith( (string) $kit['label'], (string) $row['label'], $id . ': the same label, the unit after it on the page' );
			self::assertSame( (string) $row['note'], (string) ( $kit['description'] ?? '' ), $id . ': the same help' );
		}
		self::assertSame( 6, $seen, 'the truck\'s three and the clearance\'s three limits' );
	}

	/**
	 * The 1.14.0 audit's ADM-204 (D-4149): the tab's rules are the domain's fit rules, each named apart, so a rule added
	 * to `RuleId::fit()` is drawn and named, not saved under another's name.
	 */
	public function test_the_rules_are_the_domains_fit_rules_each_named_apart(): void {
		$fit = array_map( static fn( RuleId $rule ): string => $rule->value, RuleId::fit() );
		self::assertSame( $fit, RuleKeys::all() );
		$names = array_map( Rules::name( ... ), $fit );
		self::assertSame( $names, array_values( array_unique( $names ) ) );
		self::assertSame( 'Grip tape covers the deck', Rules::name( 'r6' ) );
		self::assertSame( 'r9', Rules::name( 'r9' ), 'a rule the tab does not know, by its key' );
		self::assertSame( array(), SourceCode::matching( "/'r1', 'r2'|r\\[1-6\\]/" ), 'no list of the rules of its own' );
	}

	/**
	 * The card's switches are the fit rules a kit's rules document switches, `RuleId::fit()`, in its order, read from
	 * there, so a rule added to it gets its switch and the count; the card kept its own list, `r1` to `r6` (the 1.14.0
	 * audit's DOM-11). It covers the switches and the count's total; each rule's settings are the tests above.
	 */
	public function test_the_switches_are_the_fit_rules_read_from_rule_id(): void {
		$switches = array_values( array_filter( array_keys( FormFields::byId( Rules::form( array() )['fields'] ) ), static fn( string $id ): bool => str_ends_with( $id, '_on' ) ) );
		self::assertSame( array_map( static fn( RuleId $rule ): string => $rule->value . '_on', RuleId::fit() ), $switches );
		self::assertStringNotContainsString( "'r5', 'r6'", SourceCode::code( 'src/Admin/BuildTab/Rules.php' ), 'no list of its own' );
	}
}
