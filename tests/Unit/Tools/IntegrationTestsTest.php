<?php
/**
 * The integration tests leave WordPress as they found it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Tools;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * What a test in WordPress does by hand that the tests' support does once, each of which went wrong in a way no test
 * of its own showed (the release audit of 1.10.0, ALL-T-8 and ALL-T-1, D-2967 and D-2955; 1.11.0's T-2 and T-3,
 * D-3582 and D-3583).
 */
final class IntegrationTestsTest extends TestCase {

	/**
	 * Each call a test may not write, and why.
	 *
	 * @return iterable<string, array{string, string}>
	 */
	public static function calls(): iterable {
		// `do_action( 'rest_api_init', rest_get_server() )` builds a server not yet built, which fires the hook, and
		// then fires it again: every route's handlers are on the server twice. `restRoutes()` fires it once (D-2603).
		yield 'rest_api_init fired by hand' => array( '/do_action\(\s*\'rest_api_init\'/', 'AsksTheSite::restRoutes()' );
		// `unload_textdomain()` without its third argument marks the domain as never to be loaded just in time for the
		// rest of the process. `PluginFrench::during()` unloads it as one WordPress may load again.
		yield 'a text domain unloaded for good' => array( '/unload_textdomain\(\s*[^,()]+\)/', 'PluginFrench::during()' );
		// A passing test says nothing: a line on the console on every run is read by no one and buries a real warning.
		// A figure goes in the assertion's message, and a benchmark's through its report (the 1.11.0 release audit's T-3,
		// D-3583).
		yield 'a line written to the console' => array( '/fwrite\(\s*STDERR|fwrite\(\s*STDOUT|php:\/\/std(?:err|out)/', 'the assertion\'s message, or BenchmarkReport' );
		// A test that needs ImageMagick fails where it is missing, never skips: a site that lost it ran half the checks
		// and said nothing (D-3440). GraphicAdapterFailuresTest still skipped (the 1.11.0 release audit's T-2, D-3582).
		yield 'a skip where ImageMagick is missing' => array( '/if\s*\(\s*!\s*(?:class_exists\(\s*\\\\?Imagick\b|\w*Imagick\w*::test\(\))|markTestSkipped\([^)]*ImageMagick/', 'ImageMagick::required()' );
	}

	#[DataProvider( 'calls' )]
	public function test_no_integration_test_or_benchmark_writes_the_call_itself( string $pattern, string $instead ): void {
		$found = array();
		// Each folder at any depth, read by SourceCode, comments left out (the 1.11.0 release audit's ALL-K5-16).
		foreach ( array_merge( SourceCode::files( 'tests/Integration' ), SourceCode::files( 'tests/Benchmark' ) ) as $path ) {
			foreach ( explode( "\n", SourceCode::code( $path ) ) as $at => $line ) {
				if ( 1 === preg_match( $pattern, $line ) ) {
					$found[] = $path . ':' . ( $at + 1 );
				}
			}
		}
		self::assertSame( array(), $found, 'Use ' . $instead . '.' );
	}

	public function test_each_pattern_finds_the_call_it_names(): void {
		$patterns = array_column( iterator_to_array( self::calls() ), 0 );
		self::assertSame( 1, preg_match( $patterns[0], "\t\tdo_action( 'rest_api_init', rest_get_server() );" ) );
		self::assertSame( 0, preg_match( $patterns[0], "\t\tself::assertSame( 0, has_action( 'rest_api_init', array( Plugin::class, 'registerRest' ) ) );" ) );
		self::assertSame( 1, preg_match( $patterns[1], "\t\t\tunload_textdomain( 'creative-skateboard-builder' );" ) );
		self::assertSame( 0, preg_match( $patterns[1], "\t\t\tunload_textdomain( self::DOMAIN, true );" ) );
		self::assertSame( 1, preg_match( $patterns[2], "\t\tfwrite( STDERR, sprintf( 'mean %.4f', \$mean ) );" ) );
		self::assertSame( 0, preg_match( $patterns[2], "\t\tBenchmarkReport::line( 'mean' );" ) );
		self::assertSame( 1, preg_match( $patterns[3], "\t\tif ( ! GraphicImagickEditor::test() ) {" ) );
		self::assertSame( 1, preg_match( $patterns[3], "\t\tif ( ! class_exists( \\Imagick::class ) ) {" ) );
		self::assertSame( 1, preg_match( $patterns[3], "\t\t\tself::markTestSkipped( 'The site has no ImageMagick.' );" ) );
		self::assertSame( 0, preg_match( $patterns[3], "\t\tImageMagick::required();" ) );
	}
}
