<?php
/**
 * Tests for a tile's picture, read from a part's card.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Service\TileImage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The whole service read's W1-2 (D-3925): the guided start's tiles and the presets' tiles read a card's picture by one
 * rule, where they drifted on a card with no picture and no photo.
 */
final class TileImageTest extends TestCase {

	/**
	 * Each card, and the tile read from it.
	 *
	 * @return iterable<string, array{array<string, mixed>|null, array{image: mixed, drawn: bool}}>
	 */
	public static function cards(): iterable {
		yield 'no card' => array(
			null,
			array(
				'image' => null,
				'drawn' => false,
			),
		);
		yield 'a photo, its large size first' => array(
			array(
				'image' => 'photo.jpg',
				'photo' => true,
				'large' => 'photo-large.jpg',
			),
			array(
				'image' => 'photo-large.jpg',
				'drawn' => false,
			),
		);
		yield 'a layer image, drawn' => array(
			array(
				'image' => 'layer.png',
				'photo' => false,
				'large' => null,
			),
			array(
				'image' => 'layer.png',
				'drawn' => true,
			),
		);
		yield 'a card that does not say is a photo' => array(
			array( 'image' => 'shown.jpg' ),
			array(
				'image' => 'shown.jpg',
				'drawn' => false,
			),
		);
		yield 'no picture at all is not drawn' => array(
			array(
				'image' => null,
				'photo' => false,
			),
			array(
				'image' => null,
				'drawn' => false,
			),
		);
	}

	/**
	 * The tile read from each card.
	 *
	 * @param array<string, mixed>|null          $card The card.
	 * @param array{image: mixed, drawn: bool} $tile The tile.
	 */
	#[DataProvider( 'cards' )]
	public function test_a_tile_is_read_from_its_card( ?array $card, array $tile ): void {
		self::assertSame( $tile, TileImage::of( $card ) );
	}
}
