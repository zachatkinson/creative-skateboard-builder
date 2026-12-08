<?php
/**
 * PRIVACY.md names each class that has a cookie set.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Docs;

use PHPUnit\Framework\TestCase;

/**
 * The 1.9.0 release audit's DOCS-7 (D-2314): from 1.9.0 a visitor's first upload starts WooCommerce's session and
 * sets its cookie, and PRIVACY.md, the list a shop builds its cookie notice from, said only that the plugin sets no
 * cookie of its own. Each class in `src/` that sets a cookie, its own or WooCommerce's session's, is named there.
 */
final class SessionCookieDocsTest extends TestCase {

	private const ROOT = __DIR__ . '/../../../';

	public function test_privacy_names_each_class_that_sets_a_cookie(): void {
		$privacy = (string) file_get_contents( self::ROOT . 'docs/PRIVACY.md' );
		$setters = array();
		foreach ( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( self::ROOT . 'src', \FilesystemIterator::SKIP_DOTS ) ) as $file ) {
			$path = (string) $file;
			if ( str_ends_with( $path, '.php' ) && 1 === preg_match( '/\b(?:set_customer_session_cookie|setcookie|setrawcookie)\s*\(/', (string) file_get_contents( $path ) ) ) {
				$setters[] = str_replace( '/', '\\', substr( $path, strlen( self::ROOT . 'src/' ), -4 ) );
			}
		}
		sort( $setters );
		self::assertNotSame( array(), $setters, 'the 1.9.0 graphics set WooCommerce\'s session cookie' );
		$unnamed = array_values( array_filter( $setters, static fn( string $class ): bool => ! str_contains( $privacy, '`' . $class . '`' ) ) );
		self::assertSame( array(), $unnamed );
	}
}
