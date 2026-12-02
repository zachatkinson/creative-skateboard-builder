<?php
/**
 * R5: bearings.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Rule;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Picks;
use CreativeBranding\SkateboardBuilder\Domain\Kit\RuleSettings;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;

/**
 * A bearing fits a truck when its bore equals the axle's diameter. An axle that gives no diameter counts as 8 mm, and
 * is flagged so the Catalogue check can list it. Bearings with their spacers built in block a separate spacers slot,
 * where a kit has one (spec: R5).
 */
final readonly class BearingRule implements Rule {

	/**
	 * The axle a truck is taken to have when it gives none, in ten-thousandths of a millimetre: 8 mm.
	 */
	public const int USUAL_AXLE = 80000;

	/**
	 * Which rule this is.
	 *
	 * @since 0.2.0
	 */
	public function id(): RuleId {
		return RuleId::R5;
	}

	/**
	 * The slots the rule reads.
	 *
	 * @since 0.6.0
	 *
	 * @return list<string>
	 */
	public function slots(): array {
		return array( SlotKey::BEARINGS, SlotKey::SPACERS, SlotKey::TRUCKS, SlotKey::WHEELS );
	}

	/**
	 * Whether the slot is the kit's Bearings and the wheels picked come with theirs, so that it counts as filled
	 * (D-246). The validator's rule for an empty slot and the ready builds' rule for a slot to fill both ask it (the
	 * 1.6.0 audit's S1-16).
	 *
	 * @since 1.7.0
	 *
	 * @param string $slot  The slot's key.
	 * @param Picks  $picks The picks.
	 */
	public static function fills( string $slot, Picks $picks ): bool {
		return SlotKey::BEARINGS === $slot && self::included( $picks );
	}

	/**
	 * Whether the wheels picked come with their bearings, so that the kit's Bearings slot counts as filled (D-246).
	 * The release before this one's container calls it while an update runs (PreviousContainerTest).
	 *
	 * @since 1.0.0
	 *
	 * @param Picks $picks The picks.
	 */
	public static function included( Picks $picks ): bool {
		return self::comesWith( $picks->part( SlotKey::WHEELS ) );
	}

	/**
	 * Whether these wheels come with their bearings: the steps leave Bearings out for them (D-246).
	 *
	 * @since 1.0.0
	 *
	 * @param Part|null $wheels The wheels, or none.
	 */
	public static function comesWith( ?Part $wheels ): bool {
		return true === $wheels?->specs->flag( SpecKey::BearingsIncluded );
	}

	/**
	 * What the rule finds in these picks.
	 *
	 * @since 0.2.0
	 *
	 * @param Picks        $picks    The picks.
	 * @param RuleSettings $settings The kit's rule settings.
	 * @return list<Finding>
	 */
	public function check( Picks $picks, RuleSettings $settings ): array {
		$read     = new Reader( RuleId::R5, $picks );
		$bore     = $read->measure( SlotKey::BEARINGS, SpecKey::BearingBore );
		$findings = $read->missing();
		if ( $read->picked( SlotKey::TRUCKS ) ) {
			$source = Source::Maker;
			$axle   = $read->optional( SlotKey::TRUCKS, SpecKey::AxleDiameter );
			if ( null === $axle ) {
				$source     = Source::Standard;
				$axle       = Measure::millimetres( self::USUAL_AXLE );
				$findings[] = new Finding( RuleId::R5, Severity::Fits, MessageCode::AxleAssumed, Source::Standard, array( SlotKey::TRUCKS ), array( 'axle_diameter' => $axle ) );
			}
			if ( null !== $bore && ! $bore->equals( $axle ) ) {
				$findings[] = new Finding(
					RuleId::R5,
					Severity::Block,
					MessageCode::BoreMismatch,
					$source,
					array( SlotKey::TRUCKS, SlotKey::BEARINGS ),
					array(
						'bearing_bore'  => $bore,
						'axle_diameter' => $axle,
					)
				);
			}
		}
		if ( $read->picked( SlotKey::SPACERS ) && true === $picks->part( SlotKey::BEARINGS )?->specs->flag( SpecKey::SpacersBuiltIn ) ) {
			$findings[] = new Finding( RuleId::R5, Severity::Block, MessageCode::SpacersBuiltIn, Source::Maker, array( SlotKey::BEARINGS, SlotKey::SPACERS ), array() );
		}
		if ( $read->picked( SlotKey::BEARINGS ) && self::included( $picks ) ) {
			// Wheels sold with their bearings take no others, so the bearings step leaves the rail (D-246).
			$findings[] = new Finding( RuleId::R5, Severity::Block, MessageCode::BearingsIncluded, Source::Maker, array( SlotKey::BEARINGS ), array() );
		}
		return $findings;
	}
}
