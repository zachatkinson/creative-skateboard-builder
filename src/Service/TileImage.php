<?php
/**
 * A tile's picture, read from a part's card.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The one rule a tile's picture is read from a part's card by, which the guided start's tiles and the presets' tiles
 * both ask (the whole service read's W1-2, D-3925). A tile shows its picture whole (D-461): a photo in the shop's
 * single-product size, never cropped, not its thumbnail, which WooCommerce crops square; a layer image as the card has
 * it, never cropped either. The card's picture is its layer image where the part has no photo (D-282), and it is marked
 * drawn, as the card's is; a card with no picture is not drawn, and one that does not say which it shows is taken for
 * a photo.
 *
 * @since 1.13.0
 */
final class TileImage {

	/**
	 * The tile's picture and whether it is drawn from the part's layer image.
	 *
	 * @since 1.13.0
	 *
	 * @template T
	 * @param array{image?: T|null, photo?: bool, large?: T|null}|null $card The part's card, or null for none.
	 * @return array{image: T|null, drawn: bool}
	 */
	public static function of( ?array $card ): array {
		$image = $card['image'] ?? null;
		return array(
			'image' => $card['large'] ?? $image,
			'drawn' => null !== $image && false === ( $card['photo'] ?? true ),
		);
	}
}
