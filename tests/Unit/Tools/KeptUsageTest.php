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
	 * What PHPStan said of the fixture plugin, as `line message` for each error.
	 *
	 * @param string $config The neon to read.
	 * @return list<string>
	 */
	private static function said( string $config ): array {
		$root = dirname( __DIR__, 3 );
		$out  = array();
		exec( escapeshellarg( $root . '/vendor/bin/phpstan' ) . ' analyse -c ' . escapeshellarg( $config ) . ' --no-progress --error-format=raw --memory-limit=1G 2>&1', $out );
		$said = array();
		foreach ( $out as $line ) {
			if ( 1 === preg_match( '#/src/(\w+)\.php:(\d+):(.*)$#', $line, $m ) ) {
				$said[] = $m[1] . ':' . $m[2] . ':' . trim( $m[3] );
			}
		}
		return $said;
	}

	public function test_a_member_a_template_or_the_previous_release_names_is_used_and_a_planted_one_is_dead(): void {
		$said  = self::said( __DIR__ . '/../../Fixtures/dead-code/phpstan.neon' );
		$dead  = array_values( array_filter( $said, static fn( string $line ): bool => str_contains( $line, 'shipmonk.dead' ) ) );
		$names = array_map( static fn( string $line ): string => (string) preg_replace( '/^.*::(\w+) \[.*$/', '$1', $line ), $dead );
		sort( $names );
		self::assertSame( array( 'planted', 'taggedAndUnnamed' ), $names, 'a template\'s static call and call on a variable, its constant, and what the previous release reaches are used: ' . implode( ' | ', $said ) );
	}

	public function test_an_api_tag_no_list_backs_is_an_error_beside_the_dead_member(): void {
		$said = self::said( __DIR__ . '/../../Fixtures/dead-code/phpstan.neon' );
		$tags = array_values( array_filter( $said, static fn( string $line ): bool => str_contains( $line, 'says @api' ) ) );
		self::assertCount( 1, $tags, implode( ' | ', $said ) );
		self::assertStringContainsString( 'Page::taggedAndUnnamed()', $tags[0] );
	}
}
