<?php
/**
 * Each static callback is hooked by one class.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Support;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * M15's audit: `PartlySaved::messages` was added to `post_updated_messages` by both the Build tab's hooks and Part
 * specs'. WordPress keeps one of the two, so nothing showed twice, but a change to one registration (its priority) would
 * leave the other behind. A static callback, a class's method or a function by name, is hooked in one place.
 */
final class HooksRegisteredOnceTest extends TestCase {

	public function test_no_static_callback_is_hooked_to_the_same_hook_twice(): void {
		$seen  = array();
		$twice = array();
		$files = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( dirname( __DIR__, 3 ) . '/src' ) );
		foreach ( $files as $file ) {
			if ( ! $file->isFile() || 'php' !== $file->getExtension() ) {
				continue;
			}
			$code = (string) file_get_contents( $file->getPathname() );
			preg_match_all( "/add_(?:filter|action)\\(\\s*'([^']+)',\\s*(array\\(\\s*[A-Za-z_\\\\]+::class,\\s*'[A-Za-z_]+'\\s*\\)|'[A-Za-z_\\\\]+')/", $code, $found, PREG_SET_ORDER );
			foreach ( $found as $hook ) {
				$key = $hook[1] . ' ' . preg_replace( '/\s+/', ' ', $hook[2] );
				if ( isset( $seen[ $key ] ) ) {
					$twice[] = $key . ' in ' . $seen[ $key ] . ' and ' . $file->getFilename();
				}
				$seen[ $key ] = $file->getFilename();
			}
		}
		self::assertNotEmpty( $seen, 'the scan finds the plugin\'s hooks' );
		self::assertSame( array(), $twice );
	}
}
