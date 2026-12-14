<?php
/**
 * The staff's capability, asked in one place.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Support;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * The 1.10.0 audit's ALL-G-7: the shop manager's capability was asked by name in nine places beside
 * `Admin\Capability::held()`. Each asks `Support\StaffCapability::held()` now, which every layer may reach, and which
 * writes the capability out once, as Plugin Check reads the capability a call names (D-2346). The two places that
 * hand WordPress the capability's name rather than ask it, the menu's `add_submenu_page()` and the private post types'
 * capabilities, write it out too, for the same reason.
 */
final class StaffCapabilityTest extends TestCase {

	public function test_the_shop_managers_capability_is_asked_in_one_place(): void {
		$root  = dirname( __DIR__, 3 ) . '/';
		$asked = array();
		foreach ( array( 'src', 'templates' ) as $folder ) {
			foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root . $folder ) ) as $file ) {
				if ( ! $file instanceof SplFileInfo || 'php' !== $file->getExtension() ) {
					continue;
				}
				$path = substr( $file->getPathname(), strlen( $root ) );
				$code = (string) file_get_contents( $file->getPathname() );
				if ( 'src/Support/StaffCapability.php' !== $path && 1 === preg_match( "/current_user_can\(\s*'manage_woocommerce'\s*\)/", $code ) ) {
					$asked[] = $path;
				}
			}
		}
		sort( $asked );
		self::assertSame( array(), $asked );
	}
}
