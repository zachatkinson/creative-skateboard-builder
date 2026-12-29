<?php
/**
 * A deck's image, small, on its card and its review row (C-2, D-1281).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Support\Cast;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A deck's image, small, on its card and its review row.
 *
 * What a deck's card fetches as the shopper points at it, and the cut-out deck a compact card or a review row draws.
 *
 * @since 1.7.0
 */
final class DeckThumbnail {

	/**
	 * A deck's height on its compact card, in CSS pixels: the stylesheet's 7rem (F14, #99).
	 */
	public const int CARD_DECK = 112;

	/**
	 * What the store fetches for a deck's card as the shopper points at it (D-308): the files and sizes the picture
	 * will draw the deck's board with once it is picked, each type's `srcset`, so the store asks for the one the
	 * browser will choose. Nothing shown for a deck with no layer image, or a card on another step.
	 *
	 * @param array<string, mixed> $board The board the deck would draw alone, from the answer.
	 * @return array{shown: bool, src: string, avif: string, webp: string, sizes: string}
	 */
	public static function preload( array $board ): array {
		$height = Cast::int( $board['height'] ?? null );
		$layer  = self::layer( $board );
		$image  = Cast::map( $layer['image'] ?? null );
		$src    = Cast::str( $image['src'] ?? null );
		if ( $height <= 0 || '' === $src ) {
			return array(
				'shown' => false,
				'src'   => '',
				'avif'  => '',
				'webp'  => '',
				'sizes' => '',
			);
		}
		$sets = ImageSources::sets( $image );
		return array(
			'shown' => true,
			'src'   => $src,
			'avif'  => Cast::str( $sets['image/avif'] ?? null ),
			'webp'  => Cast::str( $sets['image/webp'] ?? null ),
			'sizes' => BoardPicture::sizes( Cast::int( $layer['width'] ?? null ) / $height ),
		);
	}

	/**
	 * A deck's small picture on its compact card (F14, #99): its board's layer image, cut out, upright and
	 * CARD_DECK pixels tall, so its `sizes` is that height times the image's shape. Its `srcset` is the WebP
	 * renditions made for the picture, which every browser WordPress supports reads; the smallest is already more than
	 * a sharp screen needs. Null where the deck has no layer image, or none made smaller than the shop's own file, which
	 * would be too large to list: the card shows the photo.
	 *
	 * @param array<string, mixed> $board The board the deck would draw alone, from the answer.
	 * @return array{hasImage: bool, drawn: bool, src: string, srcset: string, sizes: string, width: int, height: int}|null
	 */
	public static function drawn( array $board ): ?array {
		$image  = Cast::map( self::layer( $board )['image'] ?? null );
		$width  = Cast::int( $image['width'] ?? null );
		$height = Cast::int( $image['height'] ?? null );
		$sets   = ImageSources::sets( $image );
		$srcset = Cast::str( $sets['image/webp'] ?? null );
		if ( '' === $srcset || $width <= 0 || $height <= 0 ) {
			return null;
		}
		return array(
			'hasImage' => true,
			'drawn'    => true,
			'src'      => Cast::str( $image['src'] ?? null ),
			'srcset'   => $srcset,
			'sizes'    => ceil( self::CARD_DECK * $width / $height ) . 'px',
			'width'    => $width,
			'height'   => $height,
		);
	}

	/**
	 * The board's first layer, the deck's, which the preload and the card's small picture both draw from (FRT-308).
	 *
	 * @param array<string, mixed> $board The board the deck would draw alone, from the answer.
	 * @return array<string, mixed>
	 */
	private static function layer( array $board ): array {
		return Cast::map( Cast::items( $board['layers'] ?? null )[0] ?? null );
	}
}
