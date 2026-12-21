<?php
/**
 * The IDs the Builder block's sidebar links lead to, handed to its editor script (COH-T-9, D-3105).
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin;

use CreativeBranding\SkateboardBuilder\Admin\BlockLinks;
use CreativeBranding\SkateboardBuilder\Tests\Support\WordPressAddress;
use PHPUnit\Framework\TestCase;

/**
 * BlockLinks.
 */
final class BlockLinksTest extends TestCase {

	private const string HANDLE = 'creative-skateboard-builder-builder-editor-script';

	// Cleared before as well as after, so a record a test reads exactly holds its own calls alone (ALL-K-5).
	protected function setUp(): void {
		unset( $GLOBALS['cbuild_test_scripts'], $GLOBALS['cbuild_test_script_calls'] );
	}

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_scripts'], $GLOBALS['cbuild_test_script_calls'] );
	}

	public function test_the_editor_script_is_handed_the_two_controls_ids_before_it_runs(): void {
		$GLOBALS['cbuild_test_scripts'] = array( self::HANDLE );
		BlockLinks::hand();
		// From 1.13.0 the two pages' addresses too, the kit's with %d for its ID, so the script writes neither (F3-7).
		$admin = str_replace( '/', '\\/', WordPressAddress::HOME . '/wp-admin/' );
		self::assertSame(
			array( array( self::HANDLE, 'var cbuildBlockLinks = {"kit":"cbuild-kit-settings-start_button","shop":"cbuild-terms-switch_start_button","types":["cbuild_kit"],"edit":"' . $admin . 'post.php?post=%d&action=edit","defaults":"' . $admin . 'admin.php?page=wc-settings&tab=cbuild"};', 'before' ) ),
			$GLOBALS['cbuild_test_script_calls'] ?? array()
		);
	}

	public function test_nothing_is_handed_where_the_editor_script_is_not_registered(): void {
		$GLOBALS['cbuild_test_scripts'] = array();
		BlockLinks::hand();
		self::assertSame( array(), $GLOBALS['cbuild_test_script_calls'] ?? array() );
	}
}
