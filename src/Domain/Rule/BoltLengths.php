<?php
/**
 * R4's two lengths for a riser.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Rule;

use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;

/**
 * The shortest bolt and the usual bolt for a riser of a thickness: R4's figure plus the riser (spec: R4). The rule,
 * the riser's clearance and the size picker each read them here, so the sum has one home (the 1.6.0 audit's S1-3).
 *
 * @since 1.7.0
 */
final class BoltLengths {

	/**
	 * The shortest bolt allowed over a riser this thick.
	 *
	 * @since 1.7.0
	 *
	 * @param Measure $riser The riser's thickness: 0 in with no riser.
	 */
	public static function shortest( Measure $riser ): Measure {
		return Measure::inches( BoltLengthRule::SHORTEST )->plus( $riser );
	}

	/**
	 * The usual bolt over a riser this thick, or with no riser.
	 *
	 * @since 1.7.0
	 *
	 * @param Measure|null $riser The riser's thickness, or null with no riser.
	 */
	public static function usual( ?Measure $riser ): Measure {
		$usual = Measure::inches( BoltLengthRule::USUAL );
		return null === $riser ? $usual : $usual->plus( $riser );
	}
}
