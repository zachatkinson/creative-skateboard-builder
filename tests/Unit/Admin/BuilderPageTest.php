<?php
/**
 * The Builder page's address, built once.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin;

use CreativeBranding\SkateboardBuilder\Admin\BuilderHooks;
use CreativeBranding\SkateboardBuilder\Admin\BuilderTabs;
use CreativeBranding\SkateboardBuilder\Admin\CheckScreen;
use CreativeBranding\SkateboardBuilder\Admin\ImportScreen;
use CreativeBranding\SkateboardBuilder\Admin\OverviewScreen;
use CreativeBranding\SkateboardBuilder\Admin\SpecTablesScreen;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use CreativeBranding\SkateboardBuilder\Tests\Support\WordPressAddress;
use PHPUnit\Framework\TestCase;

/**
 * The 1.13.0 release audit's ADM-11 (D-3898): the Builder page's address was built four times, in the tabs' list and
 * in each tab's `url()`, which differed only in the tab. One class builds it; each `url()` stays, as 1.12.0 reaches
 * them, and asks it.
 */
final class BuilderPageTest extends TestCase {

	public function test_one_class_builds_the_builder_pages_address(): void {
		self::assertSame( array( 'Admin/BuilderPage.php' ), SourceCode::holding( "admin_url( 'admin.php' )" ) );
	}

	public function test_each_tabs_address_is_the_one_it_was(): void {
		$page = WordPressAddress::HOME . '/wp-admin/admin.php?page=' . BuilderHooks::PAGE;
		self::assertSame( $page . '&tab=' . BuilderHooks::TAB_CHECK, CheckScreen::url() );
		self::assertSame( $page . '&tab=' . BuilderHooks::TAB_IMPORT . '&notice=started', ImportScreen::url( array( 'notice' => 'started' ) ) );
		// From 1.14.0 the page's own address is the Overview's, and Spec tables moves to its tab (#391, D-4073).
		self::assertSame( $page . '&tab=' . BuilderTabs::TABLES . '&table=7', SpecTablesScreen::url( array( 'table' => 7 ) ) );
		self::assertSame( $page, OverviewScreen::url() );
		self::assertSame(
			array( $page, $page . '&tab=' . BuilderTabs::TABLES, $page . '&tab=' . BuilderHooks::TAB_IMPORT, $page . '&tab=' . BuilderHooks::TAB_CHECK ),
			array_column( BuilderHooks::tabs( '' ), 'url' )
		);
	}
}
