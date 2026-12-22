<?php
/**
 * Tests for a preset's tile picture.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Front\StateAnswer\PresetTile;
use CreativeBranding\SkateboardBuilder\Service\ComposedPictures;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPartCards;
use PHPUnit\Framework\TestCase;

/**
 * The cohesion review's C-74 (D-1348): choosing a tile's picture is a piece of its own, beside the presets' answer.
 */
final class PresetTileTest extends TestCase {

	private const array PICKS = array(
		'deck'   => 11,
		'wheels' => 12,
	);

	/**
	 * A picture as a card holds it.
	 *
	 * @return array{src: string, width: int, height: int, srcset: string, sizes: string}
	 */
	private static function picture( string $src ): array {
		return array(
			'src'    => $src,
			'width'  => 600,
			'height' => 600,
			'srcset' => '',
			'sizes'  => '',
		);
	}

	/**
	 * The cards of the preset's two parts: the deck with a photo and a large one, the wheels drawn from their layer.
	 *
	 * @return array<int, array{image: array{src: string, width: int, height: int, srcset: string, sizes: string}|null, photo: bool, large?: array{src: string, width: int, height: int, srcset: string, sizes: string}|null}>
	 */
	private static function cards(): array {
		return array(
			11 => array(
				'image' => self::picture( 'deck.jpg' ),
				'photo' => true,
				'large' => self::picture( 'deck-large.jpg' ),
			),
			12 => array(
				'image' => self::picture( 'wheels-layer.png' ),
				'photo' => false,
			),
		);
	}

	public function test_the_rider_photo_it_names_comes_first(): void {
		$cards             = new InMemoryPartCards();
		$cards->photos[90] = self::picture( 'rider.jpg' );
		$tile              = new PresetTile( $cards, static fn(): string => 'composed.png' );
		self::assertSame(
			array(
				'image' => self::picture( 'rider.jpg' ),
				'drawn' => false,
			),
			$tile->of( 5, self::PICKS, 90, false, self::cards() )
		);
	}

	public function test_then_the_builds_composed_picture_at_the_carts_square(): void {
		$asked = array();
		$tile  = new PresetTile(
			new InMemoryPartCards(),
			static function ( int $kit, array $picks ) use ( &$asked ): string {
				$asked[] = array( $kit, $picks );
				return 'composed.png';
			}
		);
		[ $width, $height ] = ComposedPictures::CANVASES[ ComposedPictures::CART ];
		self::assertSame(
			array(
				'image' => array(
					'src'    => 'composed.png',
					'width'  => $width,
					'height' => $height,
					'srcset' => '',
					'sizes'  => '',
				),
				'drawn' => true,
			),
			$tile->of( 5, self::PICKS, 90, false, self::cards() ),
			'a rider photo that does not read is passed over'
		);
		self::assertSame( array( array( 5, self::PICKS ) ), $asked );
	}

	public function test_else_the_first_parts_large_photo_and_a_tile_not_shown_asks_for_no_picture(): void {
		$asked = 0;
		$tile  = new PresetTile(
			new InMemoryPartCards(),
			static function () use ( &$asked ): ?string {
				++$asked;
				return null;
			}
		);
		$photo = array(
			'image' => self::picture( 'deck-large.jpg' ),
			'drawn' => false,
		);
		self::assertSame( $photo, $tile->of( 5, self::PICKS, null, false, self::cards() ), 'not made yet' );
		self::assertSame( 1, $asked );
		self::assertSame( $photo, $tile->of( 5, self::PICKS, null, true, self::cards() ), 'begun, or not shown' );
		self::assertSame( 1, $asked, 'and nothing asked of the pictures' );
		self::assertSame( $photo, ( new PresetTile( new InMemoryPartCards(), null ) )->of( 5, self::PICKS, null, false, self::cards() ), 'an earlier release\'s container' );
	}

	public function test_a_first_part_with_no_photo_is_drawn_and_a_preset_with_no_picks_has_no_picture(): void {
		$tile = new PresetTile( new InMemoryPartCards(), null );
		self::assertSame(
			array(
				'image' => self::picture( 'wheels-layer.png' ),
				'drawn' => true,
			),
			$tile->of( 5, array( 'wheels' => 12 ), null, false, self::cards() )
		);
		self::assertSame(
			array(
				'image' => null,
				'drawn' => false,
			),
			$tile->of( 5, array(), null, false, self::cards() )
		);
	}

	// The whole service read's W1-2: a guided tile and a preset tile read a card's picture by one rule (TileImage). A
	// first part with no picture at all is not drawn, as a guided tile's deck with none is not.
	public function test_a_first_part_with_no_picture_is_not_drawn(): void {
		$cards = array(
			12 => array(
				'image' => null,
				'photo' => false,
			),
		);
		self::assertSame(
			array(
				'image' => null,
				'drawn' => false,
			),
			( new PresetTile( new InMemoryPartCards(), null ) )->of( 5, array( 'wheels' => 12 ), null, false, $cards )
		);
	}
}
