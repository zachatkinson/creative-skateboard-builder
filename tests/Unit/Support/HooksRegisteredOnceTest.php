<?php
/**
 * Each static callback is hooked by one class.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Support;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * M15's audit: `PartlySaved::messages` was added to `post_updated_messages` by both the Build tab's hooks and Part
 * specs'. WordPress keeps one of the two, so nothing showed twice, but a change to one registration (its priority) would
 * leave the other behind. A static callback, a class's method or a function by name, is hooked in one place.
 */
final class HooksRegisteredOnceTest extends TestCase {

	/**
	 * Read by `SourceCode`, comments left out (the 1.11.0 release audit's ALL-K5-3).
	 */
	public function test_no_static_callback_is_hooked_to_the_same_hook_twice(): void {
		$seen  = array();
		$twice = array();
		foreach ( SourceCode::files() as $file ) {
			preg_match_all( "/add_(?:filter|action)\\(\\s*'([^']+)',\\s*(array\\(\\s*[A-Za-z_\\\\]+::class,\\s*'[A-Za-z_]+'\\s*\\)|'[A-Za-z_\\\\]+')/", SourceCode::code( $file ), $found, PREG_SET_ORDER );
			foreach ( $found as $hook ) {
				$key = $hook[1] . ' ' . preg_replace( '/\s+/', ' ', $hook[2] );
				if ( isset( $seen[ $key ] ) ) {
					$twice[] = $key . ' in ' . $seen[ $key ] . ' and ' . basename( $file );
				}
				$seen[ $key ] = basename( $file );
			}
		}
		self::assertNotEmpty( $seen, 'the scan finds the plugin\'s hooks' );
		self::assertSame( array(), $twice );
	}
}
