<?php
/**
 * One deck line's graphic review, read from its order.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicLine;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Placement;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Review;
use CreativeBranding\SkateboardBuilder\Service\ReviewLine;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphicReviews;
use PHPUnit\Framework\TestCase;

/**
 * The whole service read's W1-10 (D-3928): a line's review was read from its order's lines by hand in each service.
 */
final class ReviewLineTest extends TestCase {

	public function test_a_line_is_read_from_its_order_and_another_is_none(): void {
		$reviews                  = new InMemoryGraphicReviews();
		$line                     = array(
			'line'   => new GraphicLine( 'cccccccccccccccccccccccccccccccc', 7, 101, new Placement( 0, 0, 215900, 0 ), 300, 215900, 812800 ),
			'review' => Review::pending(),
			'print'  => '',
		);
		$reviews->orders[31][1] = $line;
		self::assertSame( $line, ReviewLine::of( $reviews, 31, 1 ) );
		self::assertNull( ReviewLine::of( $reviews, 31, 2 ), 'another line' );
		self::assertNull( ReviewLine::of( $reviews, 32, 1 ), 'another order' );
	}
}
