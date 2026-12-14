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

	// The release audit's SEC-10 (D-2876): an address is kept in logs, histories and referrers, so it carries no nonce
	// that signs another request: its own, good for reading this graphic alone.
	public function test_the_address_carries_a_nonce_for_reading_that_graphic_alone_and_no_rest_nonce(): void {
		$token = str_repeat( 'a', 32 );
		foreach ( array( GraphicShown::address( $token ), GraphicShown::address( $token, 31 ) ) as $address ) {
			self::assertStringNotContainsString( '_wpnonce', $address );
			self::assertStringNotContainsString( 'wp_rest', $address );
			self::assertStringContainsString( 'nonce=nonce-cbuild_graphic_read_' . $token, $address );
		}
		self::assertStringContainsString( 'size=view', GraphicShown::address( $token ) );
		self::assertStringContainsString( 'nonce=nonce-cbuild_graphic_read_' . $token, GraphicShown::original( $token, 31 ), 'the original\'s too' );
		self::assertStringNotContainsString( 'size=', GraphicShown::original( $token, 31 ) );
		self::assertStringContainsString( 'order=31', GraphicShown::original( $token, 31 ) );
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

	// #288 (D-2815, D-2816): the graphic's picture wherever a build is shown after the review, whole in its box, from its
	// address or, in an email, its inline part.
	public function test_the_picture_is_the_graphic_whole_in_its_box_from_an_address_or_an_inline_part(): void {
		self::assertSame(
			'<img src="https://shop.test/graphic.webp" width="480" height="300" alt="Your own graphic" class="a b" style="aspect-ratio:480/300;object-fit:contain" loading="lazy" decoding="async" />',
			GraphicShown::img( 'https://shop.test/graphic.webp', 'Your own graphic', 'a b', 480, 300 )
		);
		self::assertStringStartsWith( '<img src="cid:cbuild-graphic-aaaa" width="48" height="48" alt=""', GraphicShown::img( 'cid:cbuild-graphic-aaaa', '', '', 48, 48 ) );
		self::assertStringStartsWith( '<img src="http://shop.test/graphic.webp" ', GraphicShown::img( 'http://shop.test/graphic.webp', '', '', 48, 48 ), 'a shop without TLS' );
		self::assertStringStartsWith( '<img src="" ', GraphicShown::img( 'javascript:alert(1)', '', '', 48, 48 ), 'no other scheme' );
	}
}
