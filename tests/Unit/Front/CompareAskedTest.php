<?php
/**
 * The builds My builds is asked to compare, read apart from the table.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Front\CompareAsked;
use CreativeBranding\SkateboardBuilder\Front\CompareView;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 whole read's FRT-104 (m23's F6-11): the class that builds the compare's table also read the request. It
 * covers the reading and that the table's class reads no request; what My builds shows is MyBuildsPageTest's.
 */
#[CoversClass( CompareAsked::class )]
final class CompareAskedTest extends TestCase {

	private const string ONE = '0f8fad5b-d9cb-469f-a165-70867728950e';

	private const string TWO = '7c9e6679-7425-40de-944b-e07fc1f90ae7';

	protected function tearDown(): void {
		unset( $_GET[ CompareView::PARAM ] );
		parent::tearDown();
	}

	public function test_none_asked_is_null_and_each_uuid_is_kept_once_in_the_order_sent(): void {
		self::assertNull( CompareAsked::uuids() );
		$_GET[ CompareView::PARAM ] = array( self::TWO, 'not-a-uuid', self::ONE, self::TWO, array( self::ONE ) );
		self::assertSame( array( self::TWO, self::ONE ), CompareAsked::uuids() );
		self::assertSame( CompareAsked::uuids(), CompareView::asked(), '1.13.0\'s callers read the same' );
		$_GET[ CompareView::PARAM ] = self::ONE;
		self::assertSame( array(), CompareAsked::uuids(), 'a single value is no list' );
	}

	public function test_the_table_reads_no_request(): void {
		self::assertStringNotContainsString( '$_GET', SourceCode::code( 'src/Front/CompareView.php' ) );
	}
}
