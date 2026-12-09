<?php
/**
 * A shared build's card as the page's own tags and as Yoast's.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Front\ShareTags;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2141): the tags a card prints, and what Yoast is given of it.
 */
#[CoversClass( ShareTags::class )]
final class ShareTagsTest extends TestCase {

	/**
	 * A card.
	 *
	 * @param array{src: string, width: int, height: int, type: string}|null $image Its image.
	 * @return array{title: string, description: string, url: string, image: array{src: string, width: int, height: int, type: string}|null, waiting: bool}
	 */
	private static function card( ?array $image, string $description = 'Deck, trucks & wheels' ): array {
		return array(
			'title'       => 'Street "complete"',
			'description' => $description,
			'url'         => 'https://shop.test/build/?cbuild%5Bdeck%5D=101&a=b+c',
			'image'       => $image,
			'waiting'     => false,
		);
	}

	public function test_a_card_with_an_image_prints_every_tag_its_addresses_as_urls(): void {
		$image = array(
			'src'    => 'https://shop.test/p.png?x=1&y=2',
			'width'  => 1200,
			'height' => 630,
			'type'   => 'image/png',
		);
		self::assertSame(
			'<meta property="og:type" content="website" />' . "\n"
			. '<meta property="og:site_name" content="Shop &amp; co" />' . "\n"
			. '<meta property="og:title" content="Street &quot;complete&quot;" />' . "\n"
			. '<meta property="og:description" content="Deck, trucks &amp; wheels" />' . "\n"
			. '<meta property="og:url" content="' . esc_url( 'https://shop.test/build/?cbuild%5Bdeck%5D=101&a=b+c' ) . '" />' . "\n"
			. '<meta property="og:image" content="' . esc_url( 'https://shop.test/p.png?x=1&y=2' ) . '" />' . "\n"
			. '<meta property="og:image:width" content="1200" />' . "\n"
			. '<meta property="og:image:height" content="630" />' . "\n"
			. '<meta property="og:image:type" content="image/png" />' . "\n"
			. '<meta name="twitter:card" content="summary_large_image" />' . "\n"
			. '<meta name="twitter:title" content="Street &quot;complete&quot;" />' . "\n"
			. '<meta name="twitter:description" content="Deck, trucks &amp; wheels" />' . "\n"
			. '<meta name="twitter:image" content="' . esc_url( 'https://shop.test/p.png?x=1&y=2' ) . '" />' . "\n",
			ShareTags::of( self::card( $image ), 'Shop & co' )
		);
	}

	public function test_an_image_of_unknown_size_leaves_its_size_out_and_no_image_is_a_summary(): void {
		$image = array(
			'src'    => 'https://shop.test/p.png',
			'width'  => 0,
			'height' => 0,
			'type'   => '',
		);
		$sized = ShareTags::of( self::card( $image, '' ), '' );
		self::assertStringNotContainsString( 'og:image:', $sized );
		self::assertStringNotContainsString( 'description', $sized );
		self::assertStringNotContainsString( 'site_name', $sized );
		self::assertStringContainsString( '<meta property="og:image" content="https://shop.test/p.png" />', $sized );
		$one = array( 'width' => 1 ) + $image;
		self::assertStringContainsString( '<meta property="og:image:width" content="1" />', ShareTags::of( self::card( $one ), '' ) );
		$one = array( 'height' => 1 ) + $image;
		self::assertStringContainsString( '<meta property="og:image:height" content="1" />', ShareTags::of( self::card( $one ), '' ) );
		$plain = ShareTags::of( self::card( null ), 'Shop' );
		self::assertStringContainsString( '<meta name="twitter:card" content="summary" />', $plain );
		self::assertStringNotContainsString( 'image', $plain );
	}

	public function test_yoast_is_given_the_cards_title_description_and_link_or_keeps_its_own(): void {
		$card = self::card( null );
		self::assertSame( 'Street "complete"', ShareTags::title( $card, 'Yoast' ) );
		self::assertSame( 'Yoast', ShareTags::title( null, 'Yoast' ) );
		self::assertSame( 'Deck, trucks & wheels', ShareTags::description( $card, 'Yoast' ) );
		self::assertSame( 'Yoast', ShareTags::description( self::card( null, '' ), 'Yoast' ) );
		self::assertSame( 'Yoast', ShareTags::description( null, 'Yoast' ) );
		self::assertSame( 'https://shop.test/build/?cbuild%255Bdeck%255D=101&a=b%2Bc', ShareTags::url( $card, 'https://shop.test/build/' ) );
		self::assertSame( 'https://shop.test/build/', ShareTags::url( null, 'https://shop.test/build/' ) );
	}

	public function test_yoasts_presentation_takes_the_cards_image_alone(): void {
		$image        = array(
			'src'    => 'https://shop.test/p.png',
			'width'  => 1200,
			'height' => 630,
			'type'   => 'image/png',
		);
		$presentation = (object) array( 'open_graph_images' => array( 'other' => array() ) );
		$said         = ShareTags::presentation( self::card( $image ), $presentation );
		self::assertSame( $presentation, $said );
		self::assertSame(
			array(
				'https://shop.test/p.png' => array(
					'url'    => 'https://shop.test/p.png',
					'width'  => 1200,
					'height' => 630,
					'type'   => 'image/png',
				),
			),
			$presentation->open_graph_images
		);
		$kept = (object) array( 'open_graph_images' => array( 'other' => array() ) );
		self::assertSame( array( 'other' => array() ), ShareTags::presentation( self::card( null ), $kept )->open_graph_images ?? null );
		self::assertSame( array( 'other' => array() ), ShareTags::presentation( null, $kept )->open_graph_images ?? null );
		self::assertSame( 'page', ShareTags::presentation( self::card( $image ), 'page' ) );
		$none = new \stdClass();
		self::assertSame( array(), get_object_vars( ShareTags::presentation( self::card( $image ), $none ) ) );
	}
}
