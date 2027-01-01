<?php
/**
 * The dead-code detector's provider and rule for what it cannot see used.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Tools;

use PHPUnit\Framework\TestCase;

/**
 * D-3743. PHPStan reads a small plugin under `tests/Fixtures/dead-code/` with `tools/phpstan/kept.neon`: a method a
 * template or the previous release names is used, a method nothing names is reported, and an `@api` tag no list backs
 * is an error of its own. The run is a process, since the provider's job is the detector's whole analysis.
 */
final class KeptUsageTest extends TestCase {

	/**
	 * What PHPStan said of the fixture plugin, as `File:line:message [identifier=…]` for each error. Its JSON is read, not
	 * its raw lines: the raw format names an error's identifier only on some systems (Linux's run left it out, and CI
	 * found no dead method where the Mac found two; M22, 19 Dec).
	 *
	 * @param string $config The neon to read.
	 * @return list<string>
	 */
	private static function said( string $config ): array {
		// One PHPStan run a config for the class, which each test reads (the 1.14.0 audit's TUNIT-29).
		static $runs = array();
		if ( isset( $runs[ $config ] ) ) {
			return $runs[ $config ];
		}
		$runs[ $config ] = self::analysed( $config );
		return $runs[ $config ];
	}

	/**
	 * What PHPStan says of a config, one line a message.
	 *
	 * @param string $config The neon to read.
	 * @return list<string>
	 */
	private static function analysed( string $config ): array {
		$root = dirname( __DIR__, 3 );
		$out  = array();
		exec( escapeshellarg( $root . '/vendor/bin/phpstan' ) . ' analyse -c ' . escapeshellarg( $config ) . ' --no-progress --error-format=json --memory-limit=1G 2>/dev/null', $out );
		$found = json_decode( implode( "\n", $out ), true );
		self::assertIsArray( $found, 'PHPStan answered with JSON: ' . implode( ' | ', $out ) );
		$said = array();
		foreach ( (array) ( $found['files'] ?? array() ) as $path => $file ) {
			foreach ( (array) ( (array) $file )['messages'] as $message ) {
				$message = (array) $message;
				$said[]  = basename( (string) $path, '.php' ) . ':' . (string) $message['line'] . ':' . (string) $message['message'] . ' [identifier=' . (string) ( $message['identifier'] ?? '' ) . ']';
			}
		}
		return $said;
	}

	public function test_a_member_a_template_the_previous_release_or_the_seams_list_names_is_used_and_a_planted_one_is_dead(): void {
		$said  = self::said( __DIR__ . '/../../Fixtures/dead-code/phpstan.neon' );
		$dead  = array_values( array_filter( $said, static fn( string $line ): bool => str_contains( $line, 'shipmonk.dead' ) ) );
		$names = array_map( static fn( string $line ): string => (string) preg_replace( '/^.*::(\w+) \[.*$/', '$1', $line ), $dead );
		sort( $names );
		self::assertSame( array( 'planted', 'taggedAndUnnamed' ), $names, 'a template\'s static call and call on a variable, its constant, what the previous release reaches and the tests\' seams list (D-4282) are used: ' . implode( ' | ', $said ) );
	}

	public function test_an_api_tag_no_list_backs_is_an_error_beside_the_dead_member(): void {
		$said = self::said( __DIR__ . '/../../Fixtures/dead-code/phpstan.neon' );
		$tags = array_values( array_filter( $said, static fn( string $line ): bool => str_contains( $line, 'says @api' ) ) );
		self::assertCount( 1, $tags, implode( ' | ', $said ) );
		self::assertStringContainsString( 'Page::taggedAndUnnamed()', $tags[0] );
	}
}
