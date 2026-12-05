<?php
/**
 * The domain's path-coverage run measures the domain alone.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain;

use PHPUnit\Framework\TestCase;

use function array_keys;
use function function_exists;
use function getenv;
use function xdebug_code_coverage_started;
use function xdebug_get_code_coverage;

/**
 * D-2013: Xdebug measures a file or not from when it is compiled, and PHPUnit sets its filter only after it has loaded
 * the tests, so the domain's bootstrap sets it first. A test measured made the path run's time grow with the square of
 * its calls: `PartColourTest` took 294 seconds, and with its file left out, 3.
 */
final class CoverageFilterTest extends TestCase {

	public function test_the_path_run_does_not_measure_the_tests(): void {
		if ( '1' !== getenv( 'CBUILD_COVERAGE_PRELOAD' ) || ! function_exists( 'xdebug_code_coverage_started' ) || ! xdebug_code_coverage_started() ) {
			self::markTestSkipped( 'Runs in the domain\'s path-coverage run, tools/coverage.sh.' );
		}
		// Xdebug notes the lines that call it in any file; a file it measures has its functions' branches too.
		$measured = xdebug_get_code_coverage()[ __FILE__ ]['functions'] ?? array();
		self::assertSame( array(), array_keys( $measured ), 'a test is measured, and every branch the run takes after it is slower' );
	}
}
