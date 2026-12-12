<?php
/**
 * The plugin's own code asks the words' new homes, not the delegates Words keeps for the previous release.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Front\Words;
use PHPUnit\Framework\TestCase;

/**
 * The M17 second pass's ADMIN-3 (D-1634) and the 1.7.0 release audit's DIFF-4 and COH-1: every `@api` delegate
 * `Words` keeps stays for 1.6.0's container (D-208), and every caller in src and the templates asks the piece the
 * method moved to, so the delegates can go once the previous release is 1.7.0.
 */
final class WordsDelegatesTest extends TestCase {

	private const ROOT = __DIR__ . '/../../../';

	/**
	 * The names of the methods `Words` keeps as delegates: each public one whose docblock says `@api`.
	 *
	 * @return list<string>
	 */
	private static function delegates(): array {
		$names = array();
		foreach ( ( new \ReflectionClass( Words::class ) )->getMethods( \ReflectionMethod::IS_PUBLIC ) as $method ) {
			if ( str_contains( (string) $method->getDocComment(), '@api' ) ) {
				$names[] = $method->getName();
			}
		}
		return $names;
	}

	// M20's 1.10.0 removals (D-2583): the delegates are the nine 1.9.0's container lists for the class
	// (`tests/Fixtures/previous-release/services.json`); the twenty it does not list, which no 1.9.0 code reaches, go.
	public function test_the_delegates_are_the_ones_the_previous_releases_container_lists(): void {
		$listed = (array) json_decode( (string) file_get_contents( self::ROOT . 'tests/Fixtures/previous-release/services.json' ), true );
		$kept   = array_keys( (array) ( $listed[ Words::class ] ?? array() ) );
		$have   = self::delegates();
		sort( $kept );
		sort( $have );
		self::assertSame( array( 'either', 'hidden', 'measure', 'named', 'only', 'refusal', 'short', 'span', 'style' ), $kept );
		self::assertSame( $kept, $have );
	}

	public function test_nothing_calls_the_kept_delegates(): void {
		$callers = array();
		// The short name, or the class named in full.
		$pattern = '/(?:(?<![\w\\\\])|\\\\Front\\\\)Words::(?:' . implode( '|', self::delegates() ) . ')\(/';
		foreach ( array( 'src', 'templates' ) as $folder ) {
			foreach ( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( self::ROOT . $folder, \FilesystemIterator::SKIP_DOTS ) ) as $file ) {
				$name = str_replace( '\\', '/', substr( (string) $file, strlen( self::ROOT ) ) );
				if ( 'src/Front/Words.php' === $name || ! str_ends_with( $name, '.php' ) ) {
					continue;
				}
				$code = (string) file_get_contents( (string) $file );
				if ( preg_match_all( $pattern, $code, $found ) > 0 ) {
					$callers[] = $name . ': ' . implode( ', ', $found[0] );
				}
			}
		}
		self::assertSame( array(), $callers );
	}
}
