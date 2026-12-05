<?php
/**
 * A kit's cart line's picture: the build's composed picture, or the deck's photo until it is made.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Service\ComposedPictures;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Spec, The kit's thumbnail: the kit's line shows the build's composed picture once it's made, and the deck's photo
 * until then (D-199). What the classic cart's thumbnail and the Store API's images of the line are, said once for
 * both: which picture stands, and the deck's photo only where another plugin draws the deck as it is (D-309). The
 * hooks pass WooCommerce's own answer through for any other line (the 1.8.0 release audit's COH-4, D-2054).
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
	 * The classic cart's and the mini cart's thumbnail of a kit's line, or WooCommerce's as it made it.
	 *
	 * @since 1.8.0
	 *
	 * @param mixed $html The product's image, as WooCommerce made it.
	 * @param mixed $line The cart line.
	 * @return mixed
	 */
	public function html( mixed $html, mixed $line ): mixed {
		$picture = $this->picture( $line );
		if ( null === $picture ) {
			return $html;
		}
		if ( null !== $picture['src'] ) {
			return sprintf(
				'<img src="%1$s" width="%2$d" height="%3$d" alt="%4$s" class="attachment-woocommerce_thumbnail cbuild-cart-picture" loading="lazy" decoding="async" />',
				esc_url( $picture['src'] ),
				ComposedPictures::CANVASES[ ComposedPictures::CART ][0],
				ComposedPictures::CANVASES[ ComposedPictures::CART ][1],
				esc_attr( $picture['name'] )
			);
		}
		$deck = $picture['deck'];
		return null === $deck ? $html : $deck->get_image( 'woocommerce_thumbnail', array( 'alt' => $picture['name'] ) );
	}

	/**
	 * The Store API's images of a kit's line: the composed picture, or the deck's own images, or WooCommerce's as it
	 * gave them.
	 *
	 * @since 1.8.0
	 *
	 * @param mixed $images The kit product's images, as ImageAttachmentSchema's objects.
	 * @param mixed $line   The cart line.
	 * @return mixed
	 */
	public function images( mixed $images, mixed $line ): mixed {
		$picture = $this->picture( $line );
		if ( null === $picture ) {
			return $images;
		}
		if ( null !== $picture['src'] ) {
			return array( self::image( 0, $picture['src'], $picture['src'], '', '', $picture['name'], $picture['name'] ) );
		}
		$image = null === $picture['deck'] ? 0 : (int) $picture['deck']->get_image_id();
		$full  = $image > 0 ? wp_get_attachment_image_src( $image, 'full' ) : false;
		$small = $image > 0 ? wp_get_attachment_image_src( $image, 'woocommerce_thumbnail' ) : false;
		if ( false === $full || false === $small ) {
			return $images;
		}
		return array( self::image( $image, $full[0], $small[0], (string) wp_get_attachment_image_srcset( $image, 'full' ), (string) wp_get_attachment_image_sizes( $image, 'full' ), get_the_title( $image ), $picture['name'] ) );
	}

	/**
	 * One image as the Store API's ImageAttachmentSchema gives it.
	 *
	 * @param int    $id        The attachment's ID, or 0 for the composed picture.
	 * @param string $src       Its address.
	 * @param string $thumbnail Its thumbnail's address.
	 * @param string $srcset    Its sources.
	 * @param string $sizes     Its sizes.
	 * @param string $name      Its name.
	 * @param string $alt       Its alt text.
	 */
	private static function image( int $id, string $src, string $thumbnail, string $srcset, string $sizes, string $name, string $alt ): object {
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
		$build = LineRoles::build( $line );
		$deck  = $build?->picks[ SlotKey::DECK ] ?? null;
		if ( null === $build || null === $deck ) {
			return null;
		}
		$kit      = is_array( $line ) && ( $line['data'] ?? null ) instanceof WC_Product ? $line['data'] : null;
		$pictures = ( $this->pictures )();
		// One read of the build a call, and the queue asked once a picture a request (the auditor's 1.1.0 minor 7).
		$src = $pictures->wanted( $build->kit, $build->picks, ComposedPictures::CART );
		// The deck's photo stands in only where another plugin draws it as it is (D-309), and only while the picture is
		// not made.
		$shown = $pictures->shown( $build->kit, SlotKey::DECK, $deck, ComposedPictures::CART );
		$photo = null === $src && $shown ? wc_get_product( $deck ) : null;
		return array(
			'src'  => $src,
			'deck' => $photo instanceof WC_Product ? $photo : null,
			'name' => null === $kit ? '' : wp_strip_all_tags( $kit->get_name() ),
		);
	}
}
