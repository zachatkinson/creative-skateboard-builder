<?php
/**
 * The benchmarks' percentile, median and limit, each written once.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Tools;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 release audit's ALL-K-2: D-2958 put the benchmarks' report, percentile and runner timing in
 * `BenchmarkReport`, and two benchmarks wrote the 95th percentile again, five the median in three forms, and two
 * the limit with its line. Each benchmark asks the trait: no file under tests/Benchmark reads `RunnerSpeed` itself,
 * works a percentile out, or picks a time out of its list by its place.
 */
final class BenchmarkReportTest extends TestCase {

	private const FOLDER = __DIR__ . '/../../Benchmark/';

	/**
	 * @return iterable<string, array{string}>
	 */
	public static function rules(): iterable {
		yield 'the runner, asked past the trait\'s limit()' => array( '/RunnerSpeed::/' );
		yield 'a percentile worked out' => array( '/\b0\.95\s*\*/' );
		yield 'a time picked by its place, as a median' => array( '/\$times\[\s*[^\]\s]/' );
	}

	#[DataProvider( 'rules' )]
	public function test_no_benchmark_writes_what_the_report_holds( string $pattern ): void {
		$found = array();
		foreach ( glob( self::FOLDER . '*.php' ) ?: array() as $file ) {
			if ( 1 === preg_match( $pattern, (string) file_get_contents( $file ) ) ) {
				$found[] = basename( $file );
			}
		}
		self::assertNotSame( array(), glob( self::FOLDER . '*.php' ) ?: array() );
		self::assertSame( array(), $found );
	}
}
