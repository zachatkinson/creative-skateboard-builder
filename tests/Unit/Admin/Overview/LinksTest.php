<?php
/**
 * Links: where the Overview's links lead.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Overview;

use CreativeBranding\SkateboardBuilder\Admin\Overview\Links;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use CreativeBranding\SkateboardBuilder\Tests\Support\WordPressAddress;
use PHPUnit\Framework\TestCase;

/**
 * #391 (D-4065, D-4141).
 */
final class LinksTest extends TestCase {

	/**
	 * The 1.14.0 audit's ADM-103 (D-4141): the shop's settings tab, the Products list and a new product's address, each
	 * written once in the Builder's admin.
	 */
	public function test_the_overviews_addresses_are_each_written_once(): void {
		$admin = WordPressAddress::HOME . '/wp-admin/';
		self::assertSame( $admin . 'admin.php?page=wc-settings&tab=cbuild', Links::settingsUrl() );
		self::assertSame( $admin . 'edit.php?post_type=product', Links::productsUrl() );
		self::assertSame( $admin . 'post-new.php?post_type=product', Links::newProductUrl() );
		self::assertSame( array( 'Admin/Overview/Links.php' ), SourceCode::holding( "'admin.php?page=wc-settings&tab='" ) );
		self::assertSame( array( 'Admin/Overview/Links.php' ), SourceCode::holding( "'edit.php?post_type=product'" ) );
		self::assertSame( array( 'Admin/Overview/Links.php' ), SourceCode::holding( "'post-new.php?post_type=product'" ) );
		self::assertSame( array( 'Admin/OverviewScreen.php' ), SourceCode::holding( 'BuilderPage::url( BuilderTabs::OVERVIEW )' ), 'the Overview\'s own address, OverviewScreen::url()' );
	}
}
