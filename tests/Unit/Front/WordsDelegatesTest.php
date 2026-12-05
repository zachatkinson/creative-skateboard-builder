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

	public function test_the_delegates_are_read_from_the_class(): void {
		self::assertContains( 'joined', self::delegates() );
		self::assertContains( 'problem', self::delegates() );
		self::assertContains( 'measure', self::delegates(), 'a length is Words\\MeasureWords\'s (D-2001)' );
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
