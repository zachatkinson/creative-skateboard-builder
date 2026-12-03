<?php
/**
 * The plugin's own code asks the words' new homes, not the delegates Words keeps for the previous release.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use PHPUnit\Framework\TestCase;

/**
 * The M17 second pass's ADMIN-3 (D-1634): `Words::joined()`, `::style()` and `::refusal()` stay for 1.6.0's container
 * (D-208), and every caller in src and the templates asks `ListWords`, `GuideWords` and `RefusalWords`, so the
 * delegates can go once the previous release is 1.7.0.
 */
final class WordsDelegatesTest extends TestCase {

	private const ROOT = __DIR__ . '/../../../';

	public function test_nothing_calls_the_kept_delegates(): void {
		$callers = array();
		foreach ( array( 'src', 'templates' ) as $folder ) {
			foreach ( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( self::ROOT . $folder, \FilesystemIterator::SKIP_DOTS ) ) as $file ) {
				$name = str_replace( '\\', '/', substr( (string) $file, strlen( self::ROOT ) ) );
				if ( 'src/Front/Words.php' === $name || ! str_ends_with( $name, '.php' ) ) {
					continue;
				}
				$code = (string) file_get_contents( (string) $file );
				if ( preg_match_all( '/(?<![\w\\\\])Words::(?:joined|style|refusal)\(/', $code, $found ) > 0 ) {
					$callers[] = $name . ': ' . implode( ', ', $found[0] );
				}
			}
		}
		self::assertSame( array(), $callers );
	}
}
