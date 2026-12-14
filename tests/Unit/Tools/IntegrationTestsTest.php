<?php
/**
 * The integration tests leave WordPress as they found it.
 *
 * @package CreativeSkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Tools;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Two things a test in WordPress does by hand that the tests' support does once, each of which went wrong in a way no
 * test of its own showed (the release audit of 1.10.0, ALL-T-8 and ALL-T-1, D-2967 and D-2955).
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
		yield 'rest_api_init fired by hand' => array( '/do_action\(\s*\'rest_api_init\'/', 'IntegrationTestCase::restRoutes()' );
		// `unload_textdomain()` without its third argument marks the domain as never to be loaded just in time for the
		// rest of the process. `PluginFrench::during()` unloads it as one WordPress may load again.
		yield 'a text domain unloaded for good' => array( '/unload_textdomain\(\s*[^,()]+\)/', 'PluginFrench::during()' );
	}

	#[DataProvider( 'calls' )]
	public function test_no_integration_test_or_benchmark_writes_the_call_itself( string $pattern, string $instead ): void {
		$root  = dirname( __DIR__, 3 );
		$found = array();
		foreach ( array( 'tests/Integration', 'tests/Benchmark' ) as $folder ) {
			foreach ( (array) glob( $root . '/' . $folder . '/*.php' ) as $path ) {
				foreach ( explode( "\n", (string) file_get_contents( (string) $path ) ) as $at => $line ) {
					if ( 1 === preg_match( $pattern, $line ) ) {
						$found[] = substr( (string) $path, strlen( $root ) + 1 ) . ':' . ( $at + 1 );
					}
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
	}
}
