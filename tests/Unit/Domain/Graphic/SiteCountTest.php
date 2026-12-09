<?php
/**
 * SiteCount and SiteCountState.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\SiteCount;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\SiteCountState;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * #297 (D-2732): the site's count against `graphic_site_count`, so Site Health warns before uploads are refused: near
 * from four fifths of the limit, full at it, on both sides of each edge, at the least limit and the default.
 */
#[CoversClass( SiteCount::class )]
final class SiteCountTest extends TestCase {

	/**
	 * @return iterable<string, array{int, int, SiteCountState}>
	 */
	public static function counts(): iterable {
		yield 'none kept' => array( 0, 200, SiteCountState::Room );
		yield 'one under four fifths of 200' => array( 159, 200, SiteCountState::Room );
		yield 'four fifths of 200' => array( 160, 200, SiteCountState::Near );
		yield 'one under 200' => array( 199, 200, SiteCountState::Near );
		yield '200 of 200' => array( 200, 200, SiteCountState::Full );
		yield 'past 200, the limit lowered' => array( 214, 200, SiteCountState::Full );
		yield 'one under four fifths of 10' => array( 7, 10, SiteCountState::Room );
		yield 'four fifths of 10' => array( 8, 10, SiteCountState::Near );
		yield '9 of 10' => array( 9, 10, SiteCountState::Near );
		yield '10 of 10' => array( 10, 10, SiteCountState::Full );
		yield 'four fifths of 11 not whole: 8 is under it' => array( 8, 11, SiteCountState::Room );
		yield 'and 9 is past it' => array( 9, 11, SiteCountState::Near );
	}

	#[DataProvider( 'counts' )]
	public function test_the_count_is_room_near_from_four_fifths_and_full_at_the_limit( int $held, int $limit, SiteCountState $state ): void {
		$count = new SiteCount( $held, $limit );
		self::assertSame( $state, $count->state() );
		self::assertSame( array( $held, $limit ), array( $count->held, $count->limit ) );
	}
}
