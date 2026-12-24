<?php
/**
 * The Build tab's Rules card.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Admin\Form\{Card, Field, RowEdits, Rows, RowsField};
use CreativeBranding\SkateboardBuilder\Admin\Labels;
use CreativeBranding\SkateboardBuilder\Admin\UnitLabel;
use CreativeBranding\SkateboardBuilder\Domain\Kit\RuleSettings;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Unit;
use CreativeBranding\SkateboardBuilder\Domain\Rule\RuleId;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\Codes;
use CreativeBranding\SkateboardBuilder\Words\PlainNumber;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What the builder checks before it offers a part: a switch a rule, named by what it checks (D-609), its settings shown
 * while it is on, and R7 and R8 said and not set.
 *
 * @since 1.6.0
 */
final class Rules {

	/**
	 * How many empty rows the riser suggestions end with.
	 */
	private const int SPARE = 2;

	/**
	 * Constructor.
	 *
	 * @since 1.6.0
	 *
	 * @param Fields $fields Draws the fields.
	 */
	public function __construct( private Fields $fields ) {}

	/**
	 * The rules, a group each, with R7 and R8 said and not set.
	 *
	 * @since 1.6.0
	 *
	 * @param array<mixed> $document The rules document to show.
	 * @return list<array{id: string, legend: string, moves: bool, fold: string, open: bool, fields: list<array<string, mixed>>, more: list<array<string, mixed>>}>
	 */
	public function groups( array $document ): array {
		$id     = Cards::IDS . '-rules';
		$switch = fn( string $key ): array => $this->fields->field( $id . '-' . $key . '-enabled', Cards::FIELD . '[rules][' . $key . '][enabled]', self::name( $key ), 'checkbox', true === ( self::rule( $document, $key )['enabled'] ?? false ) ? '1' : '' );
		$r6     = self::rule( $document, 'r6' );
		$groups = array(
			array( self::name( 'r1' ), 'r1', array( $switch( 'r1' ), ...$this->first( self::rule( $document, 'r1' ) ) ) ),
			array( self::name( 'r2' ), 'r2', array( $switch( 'r2' ) ) ),
			array( self::name( 'r3' ), 'r3', array( $switch( 'r3' ), ...$this->third( self::rule( $document, 'r3' ) ) ) ),
			array( self::name( 'r4' ), 'r4', array( $switch( 'r4' ) ) ),
			array( self::name( 'r5' ), 'r5', array( $switch( 'r5' ) ) ),
			array(
				self::name( 'r6' ),
				'r6',
				array(
					$switch( 'r6' ),
					$this->fields->field( $id . '-r6-check_length', Cards::FIELD . '[rules][r6][check_length]', ControlLabels::rule( 'check_length' ), 'checkbox', true === ( $r6['check_length'] ?? false ) ? '1' : '' ),
				),
			),
			array(
				__( 'Quantities', 'creative-skateboard-builder' ),
				'r7',
				array( $this->fields->field( $id . '-r7', '', '', 'static', __( 'Always checked. Each slot says how many units a build takes, and each part how many it holds in a set. Saving the kit says which parts have no set size.', 'creative-skateboard-builder' ) ) ),
			),
			array(
				__( 'Wheelbase and deck length', 'creative-skateboard-builder' ),
				'r8',
				array( $this->fields->field( $id . '-r8', '', '', 'static', __( 'No rule. These change how a board turns, not whether its parts fit. The builder shows them on a deck where they are known.', 'creative-skateboard-builder' ) ) ),
			),
		);
		$drawn  = array();
		foreach ( $groups as $group ) {
			$drawn[] = Cards::group( $id . '-' . $group[1], $group[2], $group[0] );
		}
		return $drawn;
	}

	/**
	 * The Rules card: a switch each, by what it checks, its settings shown while it is on, and how many are checked.
	 *
	 * @since 1.6.0
	 *
	 * @param array<mixed> $document The rules document to show.
	 * @return array{fields: list<Field>, card: Card}
	 */
	public static function form( array $document ): array {
		$on     = 0;
		$fields = array();
		foreach ( self::keys() as $key ) {
			$enabled  = true === ( self::rule( $document, $key )['enabled'] ?? false );
			$on      += $enabled ? 1 : 0;
			$fields[] = Cards::toggle( $key . '_on', 'rules.' . $key . '.enabled', self::name( $key ), $enabled ? '1' : '' );
			$fields   = array( ...$fields, ...self::settings( $document, $key ) );
		}
		$fields[] = Field::says(
			'rules_said',
			CardTitles::of( Codes::RULES ),
			/* translators: 1: how many of the rules are checked. 2: how many rules there are, 6. */
			sprintf( _n( '%1$s of %2$s rule checked', '%1$s of %2$s rules checked', $on, 'creative-skateboard-builder' ), number_format_i18n( $on ), number_format_i18n( count( self::keys() ) ) )
		);
		$card = Card::of( 'rules_card', CardTitles::of( Codes::RULES ), array( 'r1_on', 'r1_range', 'r1_fit', 'r1_warn', 'r2_on', 'r3_on', 'r3_low', 'r3_mid', 'r3_high', 'r3_risers', 'r4_on', 'r5_on', 'r6_on', 'r6_length' ) )
			->help( /* translators: A card's help, under its heading, 140 characters at most. */ __( 'Quantities are always checked. Wheelbase and deck length change how a board turns, not whether it fits, so no rule checks them.', 'creative-skateboard-builder' ) )
			->closed( 'rules_said' );
		return array(
			'fields' => $fields,
			'card'   => $card,
		);
	}

	/**
	 * A rule's plain name, by what it checks, in place of its number (D-609).
	 *
	 * @since 1.6.0
	 *
	 * @param string $key The rule's key, one of `keys()`.
	 */
	public static function name( string $key ): string {
		return match ( $key ) {
			RuleId::R1->value => __( 'Truck fits the deck\'s width', 'creative-skateboard-builder' ),
			RuleId::R2->value => __( 'Mounting holes match', 'creative-skateboard-builder' ),
			RuleId::R3->value => __( 'Wheels clear the trucks', 'creative-skateboard-builder' ),
			RuleId::R4->value => __( 'Bolts are long enough', 'creative-skateboard-builder' ),
			RuleId::R5->value => __( 'Bearings fit the wheels', 'creative-skateboard-builder' ),
			RuleId::R6->value => __( 'Grip tape covers the deck', 'creative-skateboard-builder' ),
			// A rule this tab does not know yet is named by its key, not by another rule's name (D-4149).
			default           => $key,
		};
	}

	/**
	 * The rules the tab sets, the domain's fit rules in their order (the 1.14.0 audit's ADM-204, D-4149).
	 *
	 * @since 1.14.0
	 *
	 * @return list<string>
	 */
	public static function keys(): array {
		return array_map( static fn( RuleId $rule ): string => $rule->value, RuleId::fit() );
	}

	/**
	 * A rule's settings in the rules document.
	 *
	 * @param array<mixed> $document The rules document.
	 * @param string       $key      The rule's key.
	 * @return array<mixed>
	 */
	private static function rule( array $document, string $key ): array {
		return is_array( $document[ $key ] ?? null ) ? $document[ $key ] : array();
	}

	/**
	 * A setting of a rule as a text field of the form with no script.
	 *
	 * @param string $key   The rule's key.
	 * @param string $field The setting's path in the rule.
	 * @param string $label Its label.
	 * @param mixed  $value The document's value.
	 * @param string $note  What it does.
	 * @return array<string, mixed>
	 */
	private function text( string $key, string $field, string $label, mixed $value, string $note = '' ): array {
		return $this->fields->field( Cards::IDS . '-rules-' . $key . '-' . str_replace( '.', '-', $field ), Cards::FIELD . '[rules][' . $key . '][' . str_replace( '.', '][', $field ) . ']', $label, 'text', Cards::measure( $value ), array( 'note' => $note ) );
	}

	/**
	 * The truck's fit's settings, with no script.
	 *
	 * @param array<mixed> $r1 The rule's settings.
	 * @return list<array<string, mixed>>
	 */
	private function first( array $r1 ): array {
		$first = array();
		foreach ( self::truck() as $field => [ , $help ] ) {
			$first[] = $this->text( 'r1', $field, UnitLabel::of( ControlLabels::rule( $field ), Labels::sign( Unit::Inch ) ), $r1[ $field ] ?? '', $help );
		}
		return $first;
	}

	/**
	 * The truck's fit's settings, described once for the page with no script and the admin kit (the 1.9.0 release
	 * audit's COH-B-4, D-2345): each setting's key, its field's ID in the kit and its help.
	 *
	 * @return array<string, array{string, string}>
	 */
	private static function truck(): array {
		return array(
			/* translators: A field's help, 140 characters at most. */
			'range_tolerance' => array( 'r1_range', __( 'A truck fits a deck inside the range its maker publishes. 0 holds to the range.', 'creative-skateboard-builder' ) ),
			/* translators: A field's help, 140 characters at most. */
			'axle_fit'        => array( 'r1_fit', __( 'How far the axle\'s width may be from the deck\'s.', 'creative-skateboard-builder' ) ),
			/* translators: A field's help, 140 characters at most. */
			'axle_warn'       => array( 'r1_warn', __( 'Further than this and the truck is not offered.', 'creative-skateboard-builder' ) ),
		);
	}

	/**
	 * The wheels' clearance's settings with no script: the limits, and the riser suggestions with spare rows.
	 *
	 * @param array<mixed> $r3 The rule's settings.
	 * @return list<array<string, mixed>>
	 */
	private function third( array $r3 ): array {
		$limits = is_array( $r3['limits'] ?? null ) ? $r3['limits'] : array();
		$third  = array(
			$this->text( 'r3', 'limits.low', UnitLabel::of( ControlLabels::rule( 'limits.low' ), Labels::sign( Unit::Millimetre ) ), $limits['low'] ?? '', self::lowNote() ),
			$this->text( 'r3', 'limits.mid', UnitLabel::of( ControlLabels::rule( 'limits.mid' ), Labels::sign( Unit::Millimetre ) ), $limits['mid'] ?? '' ),
			$this->text( 'r3', 'limits.high', UnitLabel::of( ControlLabels::rule( 'limits.high' ), Labels::sign( Unit::Millimetre ) ), $limits['high'] ?? '' ),
		);
		$risers = Cards::rows( $r3, 'risers' );
		$spare  = min( RuleSettings::MAX_RISER_STEPS, count( $risers ) + self::SPARE );
		for ( $at = 0; $at < $spare; ++$at ) {
			$row = $risers[ $at ] ?? array();
			/* translators: %s: a row's number. */
			$third[] = $this->text( 'r3', 'risers.' . $at . '.over', UnitLabel::of( sprintf( __( 'Suggestion %s: for a wheel over the limit by up to', 'creative-skateboard-builder' ), PlainNumber::of( $at + 1 ) ), Labels::sign( Unit::Millimetre ) ), $row['over'] ?? '' );
			/* translators: %s: a row's number. */
			$third[] = $this->text( 'r3', 'risers.' . $at . '.riser', UnitLabel::of( sprintf( __( 'Suggestion %s: the riser to suggest', 'creative-skateboard-builder' ), PlainNumber::of( $at + 1 ) ), Labels::sign( Unit::Inch ) ), $row['riser'] ?? '' );
		}
		return $third;
	}

	/**
	 * A rule's settings in the admin kit's form, each shown while the rule is on.
	 *
	 * @param array<mixed> $document The rules document.
	 * @param string       $key      The rule's key.
	 * @return list<Field>
	 */
	private static function settings( array $document, string $key ): array {
		// The units after the fields, in the shop's language: "po" for inches in French (D-802).
		$inches      = Labels::sign( Unit::Inch );
		$millimetres = Labels::sign( Unit::Millimetre );
		$rule        = self::rule( $document, $key );
		$on          = $key . '_on';
		return match ( $key ) {
			'r1'    => array_map(
				static fn( string $field, array $about ): Field => Cards::when( Cards::typed( $about[0], 'rules.r1.' . $field, ControlLabels::rule( $field ), $rule[ $field ] ?? '' )->suffix( $inches )->help( $about[1] ), $on ),
				array_keys( self::truck() ),
				self::truck()
			),
			'r3'    => self::clearance( $rule, $inches, $millimetres ),
			'r6'    => array( Cards::when( Cards::toggle( 'r6_length', 'rules.r6.check_length', ControlLabels::rule( 'check_length' ), Cards::ticked( $rule['check_length'] ?? false ) ), $on ) ),
			default => array(),
		};
	}

	/**
	 * The wheels' clearance in the admin kit's form: the limits, and the riser suggestions as one list.
	 *
	 * @param array<mixed> $r3          The rule's settings.
	 * @param string       $inches      The sign for inches, in the shop's language.
	 * @param string       $millimetres The sign for millimetres.
	 * @return list<Field>
	 */
	private static function clearance( array $r3, string $inches, string $millimetres ): array {
		$limits = is_array( $r3['limits'] ?? null ) ? $r3['limits'] : array();
		// The rows that say something; one left empty in the form with no script is no row.
		$risers = array();
		foreach ( Cards::rows( $r3, 'risers' ) as $row ) {
			if ( '' !== Cards::text( $row, 'over' ) || '' !== Cards::text( $row, 'riser' ) ) {
				$risers[] = array(
					'over'  => Cards::measure( $row['over'] ?? '' ),
					'riser' => Cards::measure( $row['riser'] ?? '' ),
				);
			}
		}
		return array(
			Cards::when( Cards::typed( 'r3_low', 'rules.r3.limits.low', ControlLabels::rule( 'limits.low' ), $limits['low'] ?? '' )->suffix( $millimetres )->help( self::lowNote() ), 'r3_on' ),
			Cards::when( Cards::typed( 'r3_mid', 'rules.r3.limits.mid', ControlLabels::rule( 'limits.mid' ), $limits['mid'] ?? '' )->suffix( $millimetres ), 'r3_on' ),
			Cards::when( Cards::typed( 'r3_high', 'rules.r3.limits.high', ControlLabels::rule( 'limits.high' ), $limits['high'] ?? '' )->suffix( $millimetres ), 'r3_on' ),
			Cards::when(
				RowsField::of(
					Rows::of(
						'r3_risers',
						array(
							Field::of( 'over', '[over]', ControlLabels::rule( 'over' ), 'text' )->suffix( $millimetres )->rules( required: true ),
							Field::of( 'riser', '[riser]', ControlLabels::rule( 'riser' ), 'text' )->suffix( $inches )->rules( required: true ),
						),
						RuleSettings::MAX_RISER_STEPS
					)->editedBy( self::riserEdits() )->listed( $risers ),
					Cards::name( 'rules.r3.risers' ),
					__( 'Riser suggestions', 'creative-skateboard-builder' )
				)
					->help( /* translators: A field's help, 140 characters at most. */ __( 'For a wheel a little over the limit, the riser that lets it fit. Smallest first.', 'creative-skateboard-builder' ) )
					->at( Cards::at( 'rules.r3.risers.0.over' ) ),
				'r3_on'
			),
		);
	}

	/**
	 * How the shop owner changes the riser suggestions: added, edited and moved, each move said.
	 */
	private static function riserEdits(): RowEdits {
		return RowEdits::of()
			->words(
				__( 'Add a suggestion', 'creative-skateboard-builder' ),
				__( 'Edit the suggestion', 'creative-skateboard-builder' ),
				__( 'No riser is suggested yet. Add a suggestion to offer a riser for a wheel a little over the limit.', 'creative-skateboard-builder' ),
				/* translators: %s: the most riser suggestions a kit takes, 6. */
				sprintf( _n( 'The rule holds %s suggestion at most.', 'The rule holds %s suggestions at most.', RuleSettings::MAX_RISER_STEPS, 'creative-skateboard-builder' ), number_format_i18n( RuleSettings::MAX_RISER_STEPS ) )
			)
			// M16's review, A12: the row's figure is said with its unit, through the unit's own pattern, so a screen
			// reader hears "2 mm" and not a bare "2".
			->ordered(
				str_replace(
					'%1$s',
					Labels::measured( Unit::Millimetre, '%1$s' ),
					/* translators: 1: how far over the limit a wheel is, with its unit, such as 2 mm. 2: the suggestion's new place in the list. 3: how many suggestions there are. */
					__( 'The suggestion for %1$s is now %2$s of %3$s.', 'creative-skateboard-builder' )
				)
			);
	}

	/**
	 * What the clearance's low limit is for, the same beside it with no script and under it in the admin kit (the 1.11.0
	 * release audit's D-11, D-3565).
	 */
	private static function lowNote(): string {
		return /* translators: A field's help, 140 characters at most. */ __( 'Used where a truck gives no figure of its own.', 'creative-skateboard-builder' );
	}
}
