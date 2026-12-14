<?php
/**
 * The stage's picture of the build (S14-1, D-1142).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Domain\Kit\BuildAssembly;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Picture\Layout;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\ThemeClasses;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The stage's picture of the build.
 *
 * The board, its top, the side shown, and each part's labelled photo.
 *
 * @since 1.7.0
 */
final class PictureView {

	/**
	 * The picture.
	 *
	 * @param State                $state  The build's state.
	 * @param array<string, mixed> $answer The state's answer.
	 * @return array<string, mixed>
	 */
	public static function picture( State $state, array $answer ): array {
		$picture = self::hero( Cast::map( $answer['picture'] ?? null ) );
		$hero    = $picture['hero'];
		unset( $picture['hero'] );
		$board = BoardPicture::board( $picture, $state->id );
		$top   = BoardPicture::top( $picture, $state->id );
		return array(
			// A deck's words where the build is a deck alone (walkthrough D-4, D-2825).
			'heading'     => BuildAssembly::needed( $state->kit, $state->counted() ) ? __( 'Your board', 'creative-skateboard-builder' ) : __( 'Your deck', 'creative-skateboard-builder' ),
			'description' => Cast::str( $picture['description'] ?? null ),
			// With nothing picked, the stage says what to do where the board will be; the caption waits for a part.
			'captioned'   => array() !== Cast::items( $picture['items'] ?? null ),
			'empty'       => __( 'Pick a deck to start', 'creative-skateboard-builder' ),
			// The deck's photo in the board's place (#82).
			'hero'        => $hero,
			'board'       => $board,
			// The board's top (#46): each step opens on the side its part is seen on, the top for the hardware and
			// the grip and the underside for the rest and the review (F27, #127). The control by the board turns it,
			// with the script, until the shopper changes step. A deck with no layer image has no outline to draw the
			// top from.
			'top'         => $top,
			'turnable'    => $top['shown'],
			'turned'      => $top['shown'] && Layout::onTop( $state->step ),
			// The control by the board (F28, #128): a button a side, the side shown pressed.
			'sides'       => array(
				'under' => _x( 'Underside', 'the side of the board shown', 'creative-skateboard-builder' ),
				'top'   => _x( 'Top', 'the side of the board shown', 'creative-skateboard-builder' ),
			),
			'sided'       => $board['shown'],
			'seen'        => array(
				'under' => __( 'Seen from underneath.', 'creative-skateboard-builder' ),
				'top'   => __( 'Seen from the top.', 'creative-skateboard-builder' ),
			),
			// The same, as a line under the stage's heading.
			'side'        => array(
				'under' => __( 'Seen from underneath', 'creative-skateboard-builder' ),
				'top'   => __( 'Seen from the top', 'creative-skateboard-builder' ),
			),
			'items'       => self::items( $state, $picture ),
		);
	}

	/**
	 * A deck with no layer image is shown by its photo in the board's place, at the board's size, with every other
	 * part's labelled photo below it, as the review shows them; the other parts' layers wait for a deck to sit on (#82).
	 *
	 * @param array<string, mixed> $picture The answer's picture.
	 * @return array<string, mixed> The picture, with `hero` saying whether the deck's photo stands in.
	 */
	private static function hero( array $picture ): array {
		$first = Cast::map( Cast::items( $picture['items'] ?? null )[0] ?? null );
		$hero  = SlotKey::DECK === Cast::str( $first['slot'] ?? null ) && true !== ( $first['drawn'] ?? null ) && array() !== Cast::map( $first['image'] ?? null );
		if ( $hero ) {
			$picture['layers'] = array();
			$picture['top']    = array();
			$picture['items']  = array_map( static fn( mixed $item ): array => array( 'drawn' => false ) + Cast::map( $item ), Cast::items( $picture['items'] ?? null ) );
			// At the board's size, uncropped: the card's thumbnail may be a square crop of a long deck.
			$large = Cast::map( $first['large'] ?? null );
			if ( array() !== $large ) {
				$picture['items'][0]['image'] = $large;
			}
		}
		return array( 'hero' => $hero ) + $picture;
	}

	/**
	 * Each part's labelled photo.
	 *
	 * @param State                $state   The build's state.
	 * @param array<string, mixed> $picture The picture.
	 * @return list<array<string, mixed>>
	 */
	private static function items( State $state, array $picture ): array {
		return array_map(
			static function ( mixed $item, int $at ) use ( $state ): array {
						$item  = Cast::map( $item );
						$drawn = Cast::bool( $item['drawn'] ?? null );
						return array(
							'key'      => Cast::str( $item['slot'] ?? null ),
							'classes'  => PartClasses::flagged( array( ThemeClasses::CLASS_PICTURE_ITEM ), $state->id, Cast::str( $item['slot'] ?? null ), Cast::int( $item['part'] ?? null ) ),
							'label'    => Cast::str( $item['label'] ?? null ),
							'name'     => Cast::str( $item['name'] ?? null ),
							// A part the board draws has no labelled photo beside it (spec: The picture).
							'drawn'    => $drawn,
							// The first, the deck, is the page's largest paint (spec: The picture); the rest wait. A
							// drawn deck's photo is hidden, and a hidden eager image is still fetched, so it waits too.
							'loading'  => 0 === $at && ! $drawn ? 'eager' : 'lazy',
							'priority' => 0 === $at && ! $drawn ? 'high' : 'auto',
						) + AnswerImage::image( $item['image'] ?? null );
			},
			Cast::items( $picture['items'] ?? null ),
			array_keys( Cast::items( $picture['items'] ?? null ) )
		);
	}
}
