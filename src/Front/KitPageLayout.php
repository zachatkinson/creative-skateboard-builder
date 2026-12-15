<?php
/**
 * A kit's own page, laid out for its builder.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use CreativeBranding\SkateboardBuilder\Support\Inline;
use CreativeBranding\SkateboardBuilder\Support\Sheets;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A kit's own page, where its builder is: the builder takes the content's width (Cowork's review, should-fix 2,
 * D-174). A kit has no photo of its own, so a classic template's gallery and sale badge go, and the price under its
 * title, which is the assembly fee and read as the board's (should-fix 3). The body class lets the page's styles widen
 * the summary column, or a block template's column, and the builder's stylesheet goes in the head with them, so that
 * nothing moves as the builder arrives. `PageHooks::kitLayout()` asks it, and holds none of it (the 1.11.0 release
 * audit's after-fixes AP-1, D-3626).
 *
 * @since 1.11.0
 */
final class KitPageLayout {

	/**
	 * The body class the page's styles read.
	 */
	private const string BODY_CLASS = 'cbuild-kit-page';

	/**
	 * Constructor.
	 *
	 * @since 1.11.0
	 *
	 * @param int $kit The kit whose own page this is.
	 */
	public function __construct( private int $kit ) {}

	/**
	 * Lay the page out, with the builder drawn full width before a classic theme's summary.
	 *
	 * @since 1.11.0
	 *
	 * @param callable(): void $wide Draws the builder full width.
	 */
	public function apply( callable $wide ): void {
		// WooCommerce 11.3.0, includes/wc-template-hooks.php:40, :127 and :153.
		remove_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_sale_flash', 10 );
		remove_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_images', 20 );
		remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_price', 10 );
		// A classic theme's product page: the builder takes the page's width before the summary, and prints the
		// product's name as the page's h1 in place of the summary's title; the summary's form goes with it (spec:
		// Where it renders; D-238). WooCommerce 11.3.0, includes/wc-template-hooks.php:126 and :131.
		remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_title', 5 );
		remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart', 30 );
		add_action( 'woocommerce_before_single_product_summary', $wide, 5, 0 );
		add_filter( 'body_class', array( $this, 'bodyClass' ), 10, 1 );
		// A block template prints the price through the Product Price block, which asks the product the same.
		add_filter( 'woocommerce_get_price_html', array( $this, 'price' ), 10, 2 );
		wp_enqueue_style( BuilderPage::STYLE );
		// The page's own rules, around the builder: the theme's and WooCommerce's classes (D-174).
		wp_add_inline_style( BuilderPage::STYLE, Inline::text( Sheets::KIT_PAGE ) );
	}

	/**
	 * The page's body classes, with the kit page's.
	 *
	 * @since 1.11.0
	 *
	 * @param mixed $classes The body's classes.
	 * @return mixed
	 */
	public function bodyClass( mixed $classes ): mixed {
		return is_array( $classes ) ? array( ...$classes, self::BODY_CLASS ) : $classes;
	}

	/**
	 * No price for the kit itself: its price is the assembly fee, which reads as the board's.
	 *
	 * @since 1.11.0
	 *
	 * @param mixed $html    The price's markup.
	 * @param mixed $product The product it is the price of.
	 * @return mixed
	 */
	public function price( mixed $html, mixed $product = null ): mixed {
		return $product instanceof WC_Product && $this->kit === $product->get_id() ? '' : $html;
	}
}
