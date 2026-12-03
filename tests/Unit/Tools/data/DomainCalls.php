<?php
/**
 * What DomainFunctionsRuleTest analyses: a domain class's calls.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Probe;

use function apply_filters as filtered;

/**
 * Calls PHP's own functions, and WordPress's written three ways.
 */
final class DomainCalls {

	/**
	 * PHP's own, then WordPress's: fully qualified, as gate 6 once let by, unqualified, and through `use function`.
	 */
	public function calls(): string {
		$said = strtolower( 'A' ) . \strlen( 'b' );
		$said .= \esc_html( 'x' );
		$said .= (string) apply_filters( 'x', 1 );
		return $said . (string) filtered( 'y', 2 );
	}
}
