<?php
/**
 * The page's title on a builder's page.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Front\PageTitle;
use PHPUnit\Framework\TestCase;

/**
 * Spec, Keyboard and screen readers: the step goes before the page's own title through one pattern (D-149).
 */
final class PageTitleTest extends TestCase {

	public function test_the_step_goes_before_the_pages_own_title(): void {
		self::assertSame(
			array(
				'before' => '',
				'after'  => ' - Build a complete - Shop',
			),
			PageTitle::around( 'Build a complete - Shop' )
		);
	}

	public function test_a_page_title_that_holds_a_placeholder_is_kept_as_it_is(): void {
		self::assertSame( ' - 100%1$s off %s', PageTitle::around( '100%1$s off %s' )['after'] );
		self::assertSame( " - A \u{E000} B", PageTitle::around( "A \u{E000} B" )['after'], 'a title holding the mark itself, from a private-use font' );
	}

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_document_title'] );
	}

	// TEST-1 (D-2140): the page's own title is read as text, while the plugin's own filter knows it is the one asking.
	public function test_the_pages_own_title_is_read_as_text_while_the_plugin_is_asking(): void {
		$asked                                  = array();
		$GLOBALS['cbuild_test_document_title'] = static function () use ( &$asked ): string {
			$asked[] = PageTitle::asking();
			return '<b>Tom&#039;s &quot;Shop&quot; &amp; co</b>';
		};
		self::assertFalse( PageTitle::asking() );
		self::assertSame( 'Tom\'s "Shop" & co', PageTitle::base() );
		self::assertSame( array( true ), $asked, 'asking while WordPress makes the title' );
		self::assertFalse( PageTitle::asking(), 'and not after' );
	}

	public function test_a_title_that_fails_leaves_the_plugin_no_longer_asking(): void {
		$GLOBALS['cbuild_test_document_title'] = static function (): string {
			throw new \RuntimeException( 'A theme\'s filter failed.' );
		};
		try {
			PageTitle::base();
			self::fail( 'The failure is not hidden.' );
		} catch ( \RuntimeException ) {
			self::assertFalse( PageTitle::asking() );
		}
	}
}
