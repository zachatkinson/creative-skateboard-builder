<?php
/**
 * The services check fit with the shop's one engine (S2-22, D-1630).
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * Outside the domain, only `ShopFit` builds the standard engine; every service asks it.
 */
final class OneFitEngineTest extends TestCase {

	/**
	 * Read by `SourceCode`, comments left out, so a docblock may name the call; an engine built with `new` counts
	 * too (the 1.11.0 release audit's ALL-K5-3, ALL-K5-16).
	 */
	public function test_no_service_builds_an_engine_of_its_own(): void {
		$built = array_values(
			array_filter(
				SourceCode::matching( '/FitEngine::standard\(|new\s+[\w\\\\]*\bFitEngine\s*\(/' ),
				static fn( string $file ): bool => ! str_starts_with( $file, 'Domain/' ) && 'Service/ShopFit.php' !== $file
			)
		);
		self::assertSame( array(), $built, 'Each service takes ShopFit (D-1630); these build an engine of their own.' );
	}
}
