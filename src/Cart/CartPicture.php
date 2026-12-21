<?php
/**
 * Which picture a kit's line shows in the cart.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Service\ComposedPictures;
use CreativeBranding\SkateboardBuilder\Support\ThemeClasses;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What LinePicture shows (D-199, D-309): the build's composed picture once it is made, else the deck's photo where no
 * other plugin draws the deck as it is, as the classic cart's image and as the Store API's. LinePicture loads the deck
 * and its attachments through WordPress, so this is unit tested apart from it (TEST-1, D-2141).
 *
 * @since 1.9.0 Until 1.8.0, `LinePicture::picture()`, `::image()` and part of `::html()`.
 */
final class CartPicture {

	/**
	 * The line's picture: the composed picture's address, or the deck whose photo stands for it until it is made, or
	 * null where the line is no kit's or its build has no deck.
	 *
	 * @since 1.9.0
	 *
	 * @param mixed                       $line     The cart line.
	 * @param Closure(): ComposedPictures $pictures Builds the pictures' service, for a kit's line alone.
	 * @return array{src: string|null, deck: int}|null `deck` is 0 where no photo stands.
	 */
	public static function of( mixed $line, Closure $pictures ): ?array {
		$build = LineRoles::build( $line );
		$deck  = null === $build ? null : $build->picks[ SlotKey::DECK ] ?? null;
		if ( null === $deck ) {
			return null;
		}
		$pictures = $pictures();
		// One read of the build a call, and the queue asked once a picture a request (the auditor's 1.1.0 minor 7).
		$src = $pictures->wanted( $build->kit, $build->picks, ComposedPictures::CART );
		// The deck's photo stands in only where another plugin draws it as it is (D-309), and only while the picture is
		// not made.
		return array(
			'src'  => $src,
			'deck' => null === $src && $pictures->shown( $build->kit, SlotKey::DECK, $deck, ComposedPictures::CART ) ? $deck : 0,
		);
	}

	/**
	 * The composed picture, as the classic cart's thumbnail.
	 *
	 * @since 1.9.0
	 *
	 * @param string $src  Its address.
	 * @param string $name The kit's name, its alt text.
	 */
	public static function img( string $src, string $name ): string {
		[ $width, $height ] = ComposedPictures::CANVASES[ ComposedPictures::CART ];
		return sprintf(
			'<img src="%1$s" width="%2$d" height="%3$d" alt="%4$s" class="attachment-woocommerce_thumbnail %5$s" loading="lazy" decoding="async" />',
			esc_url( $src ),
			$width,
			$height,
			esc_attr( $name ),
			esc_attr( ThemeClasses::CLASS_CART_PICTURE )
		);
	}

	/**
	 * One image as the Store API's ImageAttachmentSchema gives it.
	 *
	 * @since 1.9.0
	 *
	 * @param int    $id        The attachment's ID, or 0 for the composed picture.
	 * @param string $src       Its address.
	 * @param string $thumbnail Its thumbnail's address.
	 * @param string $srcset    Its sources.
	 * @param string $sizes     Its sizes.
	 * @param string $name      Its name.
	 * @param string $alt       Its alt text.
	 */
	public static function image( int $id, string $src, string $thumbnail, string $srcset, string $sizes, string $name, string $alt ): object {
		return (object) array(
			'id'        => $id,
			'src'       => $src,
			'thumbnail' => $thumbnail,
			'srcset'    => $srcset,
			'sizes'     => $sizes,
			'name'      => $name,
			'alt'       => $alt,
		);
	}
}
