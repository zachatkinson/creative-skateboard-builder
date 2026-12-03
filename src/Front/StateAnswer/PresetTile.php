<?php
/**
 * A preset's tile picture.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\StateAnswer;

use Closure;
use CreativeBranding\SkateboardBuilder\Port\PartCards;
use CreativeBranding\SkateboardBuilder\Service\ComposedPictures;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Chooses a preset's tile picture, and says whether it is drawn from the parts' layers: the rider photo it names,
 * else the build's composed picture once made, at the cart's square, else its first part's photo (D-252, D-282,
 * D-461; C-74, D-1348).
 *
 * @since 1.7.0
 */
final readonly class PresetTile {

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param PartCards                                        $cards    Reads a rider photo.
	 * @param (Closure(int, array<string, int>): ?string)|null $pictures A preset's composed picture's address, or none
	 *                                                                    from an earlier release's container (D-208).
	 */
	public function __construct( private PartCards $cards, private ?Closure $pictures ) {}

	/**
	 * The tile's picture and whether it is drawn. A tile not shown, or on a build begun, asks for no picture to be
	 * made: its first part's photo will do, whole, as a tile shows every picture (D-461), drawn where that part has no
	 * photo but its layer image (D-282).
	 *
	 * @since 1.7.0
	 *
	 * @param int                                                                                                                                                                                                             $kit   The kit product's ID.
	 * @param array<string, int>                                                                                                                                                                                              $picks The preset's picks.
	 * @param int|null                                                                                                                                                                                                        $image The rider photo it names, or null.
	 * @param bool                                                                                                                                                                                                            $begun Whether the build is begun, or the tile not shown.
	 * @param array<int, array{image: array{src: string, width: int, height: int, srcset: string, sizes: string}|null, photo: bool, large?: array{src: string, width: int, height: int, srcset: string, sizes: string}|null}> $cards The parts' cards.
	 * @return array{image: array{src: string, width: int, height: int, srcset: string, sizes: string}|null, drawn: bool}
	 */
	public function of( int $kit, array $picks, ?int $image, bool $begun, array $cards ): array {
		$tile = $this->chosen( $kit, $picks, $image, $begun );
		if ( null !== $tile ) {
			return $tile;
		}
		$first = PresetAnswers::first( $picks );
		return array(
			'image' => null === $first ? null : ( $cards[ $first ]['large'] ?? $cards[ $first ]['image'] ?? null ),
			'drawn' => null !== $first && false === ( $cards[ $first ]['photo'] ?? null ),
		);
	}

	/**
	 * The rider photo it names, else the build's composed picture once made; null for the first part's photo
	 * meanwhile, and on a build begun, which shows no tiles (D-252).
	 *
	 * @param int                $kit   The kit product's ID.
	 * @param array<string, int> $picks The preset's picks.
	 * @param int|null           $image The rider photo it names, or null.
	 * @param bool               $begun Whether the build is begun.
	 * @return array{image: array{src: string, width: int, height: int, srcset: string, sizes: string}, drawn: bool}|null The picture, and whether it is drawn from the layers.
	 */
	private function chosen( int $kit, array $picks, ?int $image, bool $begun ): ?array {
		if ( $begun ) {
			return null;
		}
		$photo = null === $image ? null : $this->cards->photo( $image );
		if ( null !== $photo ) {
			return array(
				'image' => $photo,
				'drawn' => false,
			);
		}
		$url                = null === $this->pictures ? null : ( $this->pictures )( $kit, $picks );
		[ $width, $height ] = ComposedPictures::CANVASES[ ComposedPictures::CART ];
		return null === $url ? null : array(
			'image' => array(
				'src'    => $url,
				'width'  => $width,
				'height' => $height,
				'srcset' => '',
				'sizes'  => '',
			),
			'drawn' => true,
		);
	}
}
