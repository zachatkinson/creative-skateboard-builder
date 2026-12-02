<?php
/**
 * The rules document from the Build tab's fields.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service\KitEditor;

use CreativeBranding\SkateboardBuilder\Domain\Measure\Unit;
use CreativeBranding\SkateboardBuilder\Domain\Rule\RuleId;
use CreativeBranding\SkateboardBuilder\Domain\Spec\HeightClass;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The rules card's switches and measures become the rules document here (S2-1, D-1174).
 *
 * @since 1.7.0
 */
final class RulesDocument {

	/**
	 * The rules document from the tab's fields. A switch that was not sent is off, as a box left empty is; a
	 * measure that does not read is kept as typed, for the domain to refuse by name.
	 *
	 * @since 1.7.0
	 *
	 * @param array<mixed> $sent      The fields, by rule.
	 * @param string       $separator The shop's decimal separator.
	 * @return array<string, mixed>
	 */
	public static function from( array $sent, string $separator ): array {
		$rules = array( 'schema_version' => 1 );
		foreach ( RuleId::fit() as $rule ) {
			$rules[ $rule->value ] = array( 'enabled' => Typed::on( Typed::map( $sent[ $rule->value ] ?? null ), 'enabled' ) );
		}
		$r1 = Typed::map( $sent[ RuleId::R1->value ] ?? null );
		foreach ( array( 'range_tolerance', 'axle_fit', 'axle_warn' ) as $field ) {
			$rules[ RuleId::R1->value ][ $field ] = Typed::measure( Typed::text( $r1, $field ), Unit::Inch, $separator );
		}
		$r3     = Typed::map( $sent[ RuleId::R3->value ] ?? null );
		$limits = Typed::map( $r3['limits'] ?? null );
		foreach ( HeightClass::cases() as $class ) {
			$rules[ RuleId::R3->value ]['limits'][ $class->value ] = Typed::measure( Typed::text( $limits, $class->value ), Unit::Millimetre, $separator );
		}
		$rules[ RuleId::R3->value ]['risers'] = array();
		foreach ( Typed::map( $r3['risers'] ?? null ) as $row ) {
			$row   = Typed::map( $row );
			$over  = Typed::text( $row, 'over' );
			$riser = Typed::text( $row, 'riser' );
			if ( '' !== $over || '' !== $riser ) {
				$rules[ RuleId::R3->value ]['risers'][] = array(
					'over'  => Typed::measure( $over, Unit::Millimetre, $separator ),
					'riser' => Typed::measure( $riser, Unit::Inch, $separator ),
				);
			}
		}
		$rules[ RuleId::R6->value ]['check_length'] = Typed::on( Typed::map( $sent[ RuleId::R6->value ] ?? null ), 'check_length' );
		return $rules;
	}
}
