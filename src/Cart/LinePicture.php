<?php
/**
 * A kit's cart line's picture: the build's composed picture, or the deck's photo until it is made.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

use Closure;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\GraphicShown;
use CreativeBranding\SkateboardBuilder\Service\ComposedPictures;
use CreativeBranding\SkateboardBuilder\Support\ThemeClasses;
use CreativeBranding\SkateboardBuilder\Words\ProofWords;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Spec, The kit's thumbnail: the kit's line shows the build's composed picture once it's made, and the deck's photo
 * until then (D-199). What the classic cart's thumbnail and the Store API's images of the line are, said once for
 * both: which picture stands, and the deck's photo only where another plugin draws the deck as it is (D-309). The
 * hooks pass WooCommerce's own answer through for any other line (the 1.8.0 release audit's COH-4, D-2054). Which
 * picture stands is CartPicture's; this loads the deck and its attachments through WordPress (TEST-1, D-2141).
 *
 * @since 1.8.0 From 0.7.0 to 1.7.0, in `Cart\ThumbnailHooks`.
 */
final class LinePicture {

	/**
	 * Constructor.
	 *
	 * @since 1.8.0
	 *
	 * @param Closure(): ComposedPictures $pictures Builds the pictures' service, when a kit's line is shown.
	 */
	public function __construct( private Closure $pictures ) {}

	/**
	 * The classic cart's and the mini cart's thumbnail of a kit's line, or WooCommerce's as it made it. A kit's line and
	 * a deck's line whose build carries the shopper's own graphic show the graphic, never the stock deck (D-2815).
	 *
	 * @since 1.8.0
	 * @since 1.10.0 The shopper's own graphic.
	 *
	 * @param mixed $html The product's image, as WooCommerce made it.
	 * @param mixed $line The cart line.
	 * @return mixed
	 */
	public function html( mixed $html, mixed $line ): mixed {
		$graphic = CartGraphic::token( $line );
		if ( null !== $graphic ) {
			[ $width, $height ] = ComposedPictures::CANVASES[ ComposedPictures::CART ];
			return GraphicShown::img( GraphicShown::address( $graphic ), ProofWords::own(), 'attachment-woocommerce_thumbnail ' . ThemeClasses::CLASS_CART_PICTURE, $width, $height );
		}
		$picture = $this->picture( $line );
		if ( null === $picture ) {
			return $html;
		}
		if ( null !== $picture['src'] ) {
			return CartPicture::img( $picture['src'], $picture['name'] );
		}
		$deck = $picture['deck'];
		return null === $deck ? $html : $deck->get_image( 'woocommerce_thumbnail', array( 'alt' => $picture['name'] ) );
	}

	/**
	 * The Store API's images of a kit's line: the composed picture, or the deck's own images, or WooCommerce's as it
	 * gave them; the shopper's own graphic, for a kit's line or a deck's line whose build carries one (D-2815).
	 *
	 * @since 1.8.0
	 * @since 1.10.0 The shopper's own graphic.
	 *
	 * @param mixed $images The kit product's images, as ImageAttachmentSchema's objects.
	 * @param mixed $line   The cart line.
	 * @return mixed
	 */
	public function images( mixed $images, mixed $line ): mixed {
		$graphic = CartGraphic::token( $line );
		if ( null !== $graphic ) {
			$src = GraphicShown::address( $graphic );
			return array( CartPicture::image( 0, $src, $src, '', '', ProofWords::own(), ProofWords::own() ) );
		}
		$picture = $this->picture( $line );
		if ( null === $picture ) {
			return $images;
		}
		if ( null !== $picture['src'] ) {
			return array( CartPicture::image( 0, $picture['src'], $picture['src'], '', '', $picture['name'], $picture['name'] ) );
		}
		$image = null === $picture['deck'] ? 0 : (int) $picture['deck']->get_image_id();
		$full  = $image > 0 ? wp_get_attachment_image_src( $image, 'full' ) : false;
		$small = $image > 0 ? wp_get_attachment_image_src( $image, 'woocommerce_thumbnail' ) : false;
		if ( false === $full || false === $small ) {
			return $images;
		}
		return array( CartPicture::image( $image, $full[0], $small[0], (string) wp_get_attachment_image_srcset( $image, 'full' ), (string) wp_get_attachment_image_sizes( $image, 'full' ), get_the_title( $image ), $picture['name'] ) );
	}

	/**
	 * A kit's line's picture: the composed picture's address, or null while it is not made, with the deck whose photo
	 * stands in until then, or null where it may not (D-309), and the kit's name for the alt text. Null for a line that
	 * is no kit's, or a build with no deck. A picture not made is asked for, as a page asks: one drawn when the cart
	 * was filled is no longer found once another plugin's answer for a part changes, and the new one is drawn (D-309).
	 *
	 * @param mixed $line The cart line.
	 * @return array{src: string|null, deck: WC_Product|null, name: string}|null
	 */
	private function picture( mixed $line ): ?array {
		$picture = CartPicture::of( $line, $this->pictures );
		if ( null === $picture ) {
			return null;
		}
		$kit   = is_array( $line ) ? ( $line['data'] ?? null ) : null;
		$photo = $picture['deck'] > 0 ? wc_get_product( $picture['deck'] ) : null;
		return array(
			'src'  => $picture['src'],
			'deck' => $photo instanceof WC_Product ? $photo : null,
			'name' => $kit instanceof WC_Product ? wp_strip_all_tags( $kit->get_name() ) : '',
		);
	}
}
