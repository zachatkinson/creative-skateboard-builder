<?php
/**
 * The placed graphic in the picture and the 3D view.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\ThemeClasses;
use CreativeBranding\SkateboardBuilder\Words\GraphicWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The shopper's placed graphic where the build is drawn (spec: Your own graphic, Where it shows; D-2162): over the
 * picture's deck and on the 3D deck's underside, on every step, as the server placed it.
 *
 * @since 1.9.0
 */
final class ArtDrawn {

	/**
	 * A view with the placed graphic drawn where the deck is (spec: Where it shows, D-2162): the picture's underside
	 * gains a layer over the deck's, the graphic cropped to the deck's outline, and the 3D view's deck takes it as its
	 * underside's texture, with where it sits; where the picture shows the deck's photo, the graphic takes the photo's
	 * place (D-2250). Both are the server's, as the editor's are. Where the editor is shown and nothing is placed yet,
	 * the layer is there with no image, hidden, for the editor's script to fill.
	 *
	 * @since 1.9.0
	 *
	 * @param array<string, mixed>      $view    The builder's view.
	 * @param array<string, mixed>|null $art     The placed graphic, as `ArtView::of()` gives it, or null for none.
	 * @param bool                      $editing Whether the editor is shown.
	 * @return array<string, mixed>
	 */
	public static function onto( array $view, ?array $art, bool $editing ): array {
		$picture = Cast::map( $view['picture'] ?? null );
		if ( ( null !== $art || $editing ) && is_array( $picture['board'] ?? null ) ) {
			$picture['board'] = self::layered( $picture['board'], $art ?? ArtView::none() );
			$view['picture']  = self::described( self::photo( $picture, $art ?? ArtView::none() ), null !== $art );
		}
		// The review's deck line shows the graphic too, as the review's picture beside it does (#288, D-2502).
		if ( null !== $art ) {
			$view = GraphicShown::reviewed( $view, $art );
		}
		$scene = $view['scene'] ?? null;
		if ( null !== $art && is_array( $scene ) && is_array( $scene['deck'] ?? null ) ) {
			$scene['deck']['texture'] = array( 'bottom' => $art['src'] ?? null ) + Cast::map( $scene['deck']['texture'] ?? null );
			$scene['deck']['art']     = $art['place'] ?? null;
			$view['scene']            = $scene;
		}
		return $view;
	}

	/**
	 * The picture's description with the graphic said (UX-11, D-2265): in `graphic`, for the editor's script to show
	 * once one is placed, and in the description itself where one is.
	 *
	 * @param array<string, mixed> $picture The picture.
	 * @param bool                 $placed  Whether a graphic is placed.
	 * @return array<string, mixed>
	 */
	private static function described( array $picture, bool $placed ): array {
		$picture['graphic'] = GraphicWords::described( Cast::str( $picture['description'] ?? null ) );
		if ( $placed ) {
			$picture['description'] = $picture['graphic'];
		}
		return $picture;
	}

	/**
	 * The picture with the shopper's graphic in the deck's photo's place, where a deck with no layer image is drawn by
	 * its photo (#82, D-2250): the photo has no outline to cut the graphic by, so the graphic is cut by the cut line's
	 * box, its ends rounded. A picture that draws the board is left as it is.
	 *
	 * @param array<string, mixed> $picture The picture, as `PictureView::picture()` gives it.
	 * @param array<string, mixed> $art     The placed graphic, as `ArtView::of()` gives it.
	 * @return array<string, mixed>
	 */
	private static function photo( array $picture, array $art ): array {
		$items = Cast::items( $picture['items'] ?? null );
		if ( true !== ( $picture['hero'] ?? null ) || array() === $items ) {
			return $picture;
		}
		$styles           = Cast::map( $art['styles'] ?? null );
		$items[0]         = array(
			'art' => array(
				'src'   => Cast::str( $art['src'] ?? null ),
				'shape' => Cast::str( $styles['shape'] ?? null ),
				'inner' => Cast::str( $styles['deck'] ?? null ),
			),
		) + Cast::map( $items[0] );
		$picture['items'] = $items;
		return $picture;
	}

	/**
	 * The board with the shopper's graphic over the deck's layer (spec: Where it shows, D-2162): in the deck's box, cut
	 * by the deck's own outline, its layer image's largest file as the mask, with the maple where the graphic does not
	 * reach; the graphic placed in that box as the server placed it. A board with no deck's layer is left as it is.
	 *
	 * @param array<mixed>         $board The board, as `BoardPicture::board()` gives it.
	 * @param array<string, mixed> $art   The placed graphic, as `ArtView::of()` gives it.
	 * @return array<mixed>
	 */
	private static function layered( array $board, array $art ): array {
		$pixels = Cast::map( $art['pixels'] ?? null );
		$layers = array();
		foreach ( Cast::items( $board['layers'] ?? null ) as $layer ) {
			$layer    = Cast::map( $layer );
			$layers[] = $layer;
			if ( SlotKey::DECK . '-1' === ( $layer['key'] ?? null ) ) {
				$layers[] = array(
					'key'      => 'graphic-1',
					'classes'  => ThemeClasses::CLASS_LAYER . ' cbuild-board__layer--graphic',
					'style'    => Cast::str( $layer['style'] ?? null ) . ';--cbuild-mask:' . LayerFile::style( $layer ),
					'src'      => Cast::str( $art['src'] ?? null ),
					'width'    => Cast::int( $pixels['width'] ?? null ),
					'height'   => Cast::int( $pixels['height'] ?? null ),
					'sizes'    => '',
					'sources'  => array(),
					'priority' => 'auto',
					'inner'    => Cast::str( Cast::map( $art['styles'] ?? null )['deck'] ?? null ),
				);
			}
		}
		$board['layers'] = $layers;
		return $board;
	}
}
