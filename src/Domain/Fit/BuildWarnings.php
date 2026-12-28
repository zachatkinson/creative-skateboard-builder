<?php
/**
 * What the engine warns of in a build.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Fit;

use CreativeBranding\SkateboardBuilder\Domain\Rule\Finding;
use CreativeBranding\SkateboardBuilder\Domain\Rule\Severity;

use function in_array;

/**
 * The warnings in a validated build, by slot, in step order: what the step's cards, the review and the cart all say, so
 * none of them says a part fits that another says needs care (#410, D-4095). A rule's finding reads more than one slot,
 * and each part it reads carries it: it is said once, by its code, on the last of them in step order, the part picked
 * against the others: R3's on the wheels, not the trucks, and on the risers where risers too thin are picked and follow
 * the wheels, as in the fresh kit's order, so the risers row says it in the riser's own words (D-4117). Slot keys begin with a letter (`KeyPattern`), so reversing
 * keeps them. A warning never keeps the build from the cart, so
 * `Validation::isValid()` does not read it. A class of its own, as `Validation` shipped before (D-1351).
 *
 * @since 1.14.0
 */
final readonly class BuildWarnings {

	/**
	 * The warnings, by slot.
	 *
	 * @since 1.14.0
	 *
	 * @param Validation $validation The validator's answer.
	 * @return array<string, non-empty-list<Finding>>
	 */
	public static function of( Validation $validation ): array {
		$warnings = array();
		$said     = array();
		foreach ( array_reverse( $validation->build ) as $slot => $option ) {
			$warned = array();
			foreach ( $option->findings as $finding ) {
				if ( Severity::Warn === $finding->severity && ! in_array( $finding->code, $said, true ) ) {
					$said[]   = $finding->code;
					$warned[] = $finding;
				}
			}
			if ( array() !== $warned ) {
				$warnings[ $slot ] = $warned;
			}
		}
		return array_reverse( $warnings );
	}
}
