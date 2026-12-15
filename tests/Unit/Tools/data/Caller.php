<?php
/**
 * What PreviousMethodsRuleTest analyses.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Tools\data;

use CreativeBranding\SkateboardBuilder\Adapter\WooPartLooks;
use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedBuild;

/**
 * Calls on an object of a class the previous release shipped.
 */
final class Caller {

	/**
	 * A method the previous release's class lacks, and one it had: called, then taken as a first-class callable and
	 * as an array callback, which run later as calls on the same object (D-1560).
	 *
	 * @param SavedBuild   $build A saved build.
	 * @param WooPartLooks $looks The parts' looks: withPrices() is taken out of the members the test reads, looks() is not.
	 * @return list<mixed>
	 */
	public function calls( SavedBuild $build, WooPartLooks $looks ): array {
		$build->toArray();
		$build->with( array() );
		$build?->toArray();
		$later = $looks->withPrices( ... );
		$back  = array( $looks, 'withPrices' );
		$kept  = array( $looks, 'looks' );
		return array( $later, $back, $kept );
	}
}
