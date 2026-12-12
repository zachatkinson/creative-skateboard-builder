<?php
/**
 * The review's deck line with the shopper's graphic.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Front\BuilderView\GraphicShown;
use CreativeBranding\SkateboardBuilder\Support\ThemeClasses;
use PHPUnit\Framework\TestCase;

/**
 * #288 (D-2502): the review's deck line shows the placed graphic's display copy, whichever line of the review it is
 * and whether or not the deck had a picture of its own; the other lines are left as they are.
 */
final class GraphicShownTest extends TestCase {

	public function test_the_deck_line_shows_the_graphic_wherever_it_stands_and_with_no_picture_of_its_own(): void {
		$trucks = array(
			'key'          => 'trucks',
			'hasImage'     => false,
			'src'          => '',
			'photoClasses' => 'cbuild-review__photo',
		);
		$view   = array(
			'review' => array(
				'heading' => 'Your build',
				'items'   => array(
					$trucks,
					array(
						'key'          => 'deck',
						'name'         => 'Deck 8.0',
						'hasImage'     => false,
						'src'          => '',
						'srcset'       => '',
						'sizes'        => '',
						'width'        => 0,
						'height'       => 0,
						'photoClasses' => 'cbuild-review__photo ' . ThemeClasses::CLASS_REVIEW_DRAWN,
					),
				),
			),
		);
		$art    = array(
			'src'    => 'https://shop.test/graphic.webp',
			'pixels' => array(
				'width'  => 2400,
				'height' => 9600,
			),
		);
		$shown  = GraphicShown::reviewed( $view, $art );
		self::assertSame( 'Your build', $shown['review']['heading'] );
		self::assertSame( $trucks, $shown['review']['items'][0], 'another line, before the deck\'s, as it was' );
		self::assertSame(
			array(
				'hasImage'     => true,
				'src'          => 'https://shop.test/graphic.webp',
				'srcset'       => '',
				'sizes'        => '',
				'width'        => 2400,
				'height'       => 9600,
				'photoClasses' => 'cbuild-review__photo',
				'key'          => 'deck',
				'name'         => 'Deck 8.0',
			),
			$shown['review']['items'][1],
			'the deck\'s line, second here, with no picture of its own'
		);
	}

	public function test_the_address_names_the_order_only_where_staff_ask_through_one(): void {
		$token = str_repeat( 'a', 32 );
		self::assertStringContainsString( \CreativeBranding\SkateboardBuilder\Service\OrderGraphics::ORDER . '=31', GraphicShown::address( $token, 31 ) );
		self::assertStringNotContainsString( \CreativeBranding\SkateboardBuilder\Service\OrderGraphics::ORDER . '=', GraphicShown::address( $token ) );
	}

	public function test_a_view_with_no_deck_line_is_left_as_it_is(): void {
		$view = array(
			'review' => array(
				'items' => array(
					array(
						'key'      => 'trucks',
						'hasImage' => false,
					),
				),
			),
		);
		self::assertSame( $view, GraphicShown::reviewed( $view, array( 'src' => 'x' ) ) );
	}
}
