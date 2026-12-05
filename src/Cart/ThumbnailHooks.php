<?php
/**
 * The kit's line in the cart shows its build's composed picture.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

use Closure;
use CreativeBranding\SkateboardBuilder\Hookable;
use CreativeBranding\SkateboardBuilder\Service\ComposedPictures;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Spec, The kit's thumbnail: "In every cart, the kit's line shows the build's composed picture once it's made,
 * through the Store API's cart item images and `woocommerce_cart_item_thumbnail`, and the deck's photo until then.
 * Every part sits under it as its own line with its own photo." (D-199.) Checked in WooCommerce 11.3.0:
 * `woocommerce_cart_item_thumbnail` with the product's image, the line and its key (templates/cart/cart.php:102,
 * templates/cart/mini-cart.php:52); `woocommerce_store_api_cart_item_images` with the line's images, as
 * ImageAttachmentSchema's objects, the line and its key, where an image with no `id`, or a `src` or `thumbnail`
 * with no host, is dropped (src/StoreApi/Schemas/V1/CartItemSchema.php:168). The part lines are left as they are.
 * Which picture a line shows, and how it is written, is `Cart\LinePicture`'s (the 1.8.0 release audit's COH-4,
 * D-2054).
 *
 * @since 0.7.0
 */
final class ThumbnailHooks implements Hookable {

	/**
	 * A kit's line's picture.
	 *
	 * @var LinePicture
	 */
	private LinePicture $picture;

	/**
	 * Constructor. It still takes the pictures' service as a closure, as 1.7.0's container builds it (D-208).
	 *
	 * @since 0.7.0
	 *
	 * @param Closure(): ComposedPictures $pictures Builds the pictures' service, when a kit's line is shown.
	 */
	public function __construct( Closure $pictures ) {
		$this->picture = new LinePicture( $pictures );
	}

	/**
	 * Attach hooks.
	 *
	 * @since 0.7.0
	 */
	public function register(): void {
		add_filter( 'woocommerce_cart_item_thumbnail', array( $this, 'thumbnail' ), 10, 2 );
		add_filter( 'woocommerce_store_api_cart_item_images', array( $this, 'images' ), 10, 2 );
	}

	/**
	 * The classic cart's and the mini cart's thumbnail of a kit's line.
	 *
	 * @since 0.7.0
	 *
	 * @param mixed $html The product's image, as WooCommerce made it.
	 * @param mixed $line The cart line.
	 * @return mixed
	 */
	public function thumbnail( mixed $html, mixed $line ): mixed {
		return $this->picture->html( $html, $line );
	}

	/**
	 * The Store API's images of a kit's line: the composed picture, or the deck's own images.
	 *
	 * @since 0.7.0
	 *
	 * @param mixed $images The kit product's images, as ImageAttachmentSchema's objects.
	 * @param mixed $line   The cart line.
	 * @return mixed
	 */
	public function images( mixed $images, mixed $line ): mixed {
		return $this->picture->images( $images, $line );
	}
}
