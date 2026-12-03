<?php
/**
 * What PreviousMethodsRuleTest analyses.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Tools\data;

use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedBuild;

/**
 * Calls on an object of a class the previous release shipped.
 */
final class Caller {

	/**
	 * A method 1.6.0's class lacks, and one it had.
	 *
	 * @param SavedBuild $build A saved build.
	 */
	public function calls( SavedBuild $build ): void {
		$build->toArray();
		$build->with( array() );
		$build?->toArray();
	}
}
