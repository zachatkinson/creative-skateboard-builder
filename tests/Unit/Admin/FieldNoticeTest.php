<?php
/**
 * The notice that leads to a refused field, written once.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.13.0 release audit's ADM-5 (D-3896): the Build tab and Part specs each wrote WooCommerce's notice that links to
 * a refused field, its markup and its escaping. One class writes it; both tabs ask it.
 */
final class FieldNoticeTest extends TestCase {

	public function test_one_class_writes_the_notice_that_leads_to_a_field(): void {
		self::assertSame( array( 'Admin/FieldNotice.php' ), SourceCode::holding( 'WC_Admin_Meta_Boxes::add_error' ) );
	}

	public function test_both_tabs_ask_it(): void {
		self::assertStringContainsString( 'FieldNotice::add( $field, $text )', SourceCode::code( 'src/Admin/BuildTab/RefusalPlaces.php' ) );
		self::assertStringContainsString( 'FieldNotice::add( $field, $words )', SourceCode::code( 'src/Admin/PartSpecs/RefusalNotice.php' ) );
	}
}
