<?php
/**
 * The staff's capability, asked in one place.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Support;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.10.0 audit's ALL-G-7: the shop manager's capability was asked by name in nine places beside
 * `Admin\Capability::held()`. Each asks `Support\StaffCapability::held()` now, which every layer may reach, and which
 * writes the capability out once, as Plugin Check reads the capability a call names (D-2346). The two places that
 * hand WordPress the capability's name rather than ask it, the menu's `add_submenu_page()` and the private post types'
 * capabilities, write it out too, for the same reason.
 */
final class StaffCapabilityTest extends TestCase {

	/**
	 * Read by `SourceCode`, comments left out, over the code and the templates: the capability asked of the current
	 * user or of any user, in either quotes (the 1.11.0 release audit's ALL-K5-3, ALL-K5-16).
	 */
	public function test_the_shop_managers_capability_is_asked_in_one_place(): void {
		$asked = array();
		foreach ( array_merge( SourceCode::files(), SourceCode::files( 'templates' ) ) as $file ) {
			if ( 'src/Support/StaffCapability.php' !== $file && 1 === preg_match( '/\b(?:current_)?user_can\(\s*(?:[^,()]+,\s*)?[\'"]manage_woocommerce[\'"]/', SourceCode::code( $file ) ) ) {
				$asked[] = $file;
			}
		}
		self::assertSame( array(), $asked );
		self::assertSame( array( 'Support/StaffCapability.php' ), SourceCode::matching( '/current_user_can\(\s*[\'"]manage_woocommerce/' ), 'the one place is read' );
	}
}
