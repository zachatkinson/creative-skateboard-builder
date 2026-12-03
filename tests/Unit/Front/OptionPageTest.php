<?php
/**
 * Tests for a step's page of options.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\StateAnswer\OptionPage;
use PHPUnit\Framework\TestCase;

/**
 * The cohesion review's C-73 (D-1347): how many a page of a step's list is, and how many the next shows, are the
 * page's, not the answer's.
 */
final class OptionPageTest extends TestCase {

	public function test_a_page_is_24_or_as_many_as_the_address_has_asked_for(): void {
		self::assertSame( 24, OptionPage::SHOWN );
		self::assertSame( 24, OptionPage::size( new BuildLink() ) );
		self::assertSame( 24, OptionPage::size( new BuildLink( shown: 10 ) ), 'never fewer than a page' );
		self::assertSame( 48, OptionPage::size( new BuildLink( shown: 48 ) ) );
	}

	public function test_the_next_page_adds_a_page_up_to_the_most_and_none_where_the_list_ends(): void {
		self::assertSame( 48, OptionPage::more( 25, 24 ) );
		self::assertNull( OptionPage::more( 24, 24 ), 'the list ends on this page' );
		self::assertSame( 72, OptionPage::more( 100, 48 ) );
		self::assertSame( BuildLink::MOST, OptionPage::more( BuildLink::MOST + 10, BuildLink::MOST - 10 ), 'up to the most' );
		self::assertNull( OptionPage::more( BuildLink::MOST + 10, BuildLink::MOST ), 'and no more past it' );
	}
}
