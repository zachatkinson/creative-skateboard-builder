<?php
/**
 * What a finding says.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Rule;

/**
 * The reason behind a finding, as a code. The domain holds no words: the edge turns a code and the finding's values
 * into a sentence in the shopper's language. The values are public API, carried by the state route and the
 * translations, and are never renamed in place.
 */
enum MessageCode: string {

	// Any rule: a part lacks a spec the rule needs, so it is not offered.
	case SpecMissing = 'spec_missing';

	// R1, deck width and truck size.
	case DeckBelowRange = 'deck_below_range';
	case DeckAboveRange = 'deck_above_range';
	case AxleNarrower   = 'axle_narrower';
	case AxleWider      = 'axle_wider';

	// R2, mounting holes.
	case PatternMismatch = 'pattern_mismatch';
	case PatternAssumed  = 'pattern_assumed';

	// R3, wheels, truck height and risers.
	case WheelNeedsRiser = 'wheel_needs_riser';
	case WheelNoRiser    = 'wheel_no_riser';
	case LimitFromClass  = 'limit_from_class';

	// R3, as a step applies it: wheels hidden because the kit can't supply a riser that clears them (D-245).
	case RiserNotInStock = 'riser_not_in_stock';
	case RiserNoBolts    = 'riser_no_bolts';
	case RiserNoSlot     = 'riser_no_slot';

	// R4, bolts and risers.
	case BoltsTooShort = 'bolts_too_short';
	case BoltsTooLong  = 'bolts_too_long';

	// R4, as the risers step applies it: a riser hidden because no bolt in stock reaches through it (D-245).
	case RiserBoltsShort = 'riser_bolts_short';

	// R5, bearings.
	case BoreMismatch     = 'bore_mismatch';
	case AxleAssumed      = 'axle_assumed';
	case SpacersBuiltIn   = 'spacers_built_in';
	case BearingsIncluded = 'bearings_included';

	// R6, grip.
	case GripTooNarrow   = 'grip_too_narrow';
	case GripTooShort    = 'grip_too_short';
	case LengthUnchecked = 'length_unchecked';

	/**
	 * The names of the values each code carries, in the order the docs give them. A translation is written against
	 * these names, so they are public API and never renamed in place. A finding may leave one out (a maker's range
	 * with one end has no other), and may not add one.
	 */
	private const array VALUES = array(
		self::SpecMissing->value     => array( 'spec' ),
		self::DeckBelowRange->value  => array( 'deck_width', 'deck_min', 'deck_max' ),
		self::DeckAboveRange->value  => array( 'deck_width', 'deck_min', 'deck_max' ),
		self::AxleNarrower->value    => array( 'deck_width', 'axle_width', 'gap' ),
		self::AxleWider->value       => array( 'deck_width', 'axle_width', 'gap' ),
		self::PatternMismatch->value => array( 'hole_pattern', 'baseplate' ),
		self::PatternAssumed->value  => array( 'hole_pattern' ),
		self::WheelNeedsRiser->value => array( 'wheel_diameter', 'limit', 'over', 'riser' ),
		self::WheelNoRiser->value    => array( 'wheel_diameter', 'limit', 'over' ),
		self::LimitFromClass->value  => array( 'height_class', 'limit' ),
		self::RiserNotInStock->value => array( 'wheel_diameter', 'limit', 'over', 'riser' ),
		self::RiserNoBolts->value    => array( 'wheel_diameter', 'limit', 'over', 'riser' ),
		self::RiserNoSlot->value     => array( 'wheel_diameter', 'limit', 'over', 'riser' ),
		self::BoltsTooShort->value   => array( 'bolt_length', 'shortest', 'usual', 'riser_thickness' ),
		self::BoltsTooLong->value    => array( 'bolt_length', 'shortest', 'usual', 'riser_thickness' ),
		self::RiserBoltsShort->value => array( 'riser_thickness', 'shortest' ),
		self::BoreMismatch->value    => array( 'bearing_bore', 'axle_diameter' ),
		self::AxleAssumed->value     => array( 'axle_diameter' ),
		self::GripTooNarrow->value   => array( 'grip_width', 'deck_width' ),
		self::GripTooShort->value    => array( 'grip_length', 'deck_length' ),
	);

	/**
	 * The names of the values a finding with this code may carry; none for a code that carries no figure.
	 *
	 * @since 0.2.0
	 *
	 * @return list<string>
	 */
	public function values(): array {
		return self::VALUES[ $this->value ] ?? array();
	}
}
