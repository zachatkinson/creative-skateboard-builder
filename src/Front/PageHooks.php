<?php
/**
 * Where the builder renders.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use Closure;
use CreativeBranding\SkateboardBuilder\Hookable;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\Inline;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\Sheets;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The builder's two ways onto a page (spec: The builder, ways in; Security, performance and compatibility): the kit's
 * own product page, where WooCommerce asks a product's type for its add-to-cart area, and the Builder block, which a
 * shop places on any page. Both call one renderer and hold nothing else.
 *
 * @since 0.6.0
 */
final class PageHooks implements Hookable {

	/**
	 * The block's name.
	 *
	 * @since 0.6.0
	 */
	public const string BLOCK = Options::BLOCK;

	/**
	 * The block template kits take in a block theme: a slug no product can be read as, since a product's own
	 * template is `single-product-<slug>` (spec: Where it renders).
	 *
	 * @since 1.0.0
	 */
	public const string TEMPLATE = 'cbuild-kit';

	/**
	 * The renderer, once made.
	 *
	 * @var BuilderPage|null
	 */
	private ?BuilderPage $built = null;

	/**
	 * The page's own title, once made.
	 *
	 * @var OwnTitle|null
	 */
	private ?OwnTitle $own = null;

	/**
	 * The step's title, once asked for.
	 *
	 * @var StepTitle|null
	 */
	private ?StepTitle $titles = null;

	/**
	 * Constructor.
	 *
	 * @since 0.6.0
	 *
	 * @param Closure(): BuilderPage     $page Makes the renderer, the first time a page asks for a builder: a request that
	 *                                         shows none builds none of its services.
	 * @param BuilderPlace               $place Which kit a page shows.
	 * @param (Closure(): OwnTitle)|null $title The page's own title, shared with the renderer and made at its first
	 *                                          ask (1.7.0, D-1799). 1.6.0's container passes none, and the hook
	 *                                          then holds its own.
	 */
	public function __construct( private Closure $page, private BuilderPlace $place, private ?Closure $title = null ) {}

	/**
	 * Where each kit's builder is, as its Build tab chose (1.2.0, #113): none in a copy an earlier release's container
	 * built, which asks `BuilderUrl::of()` as 1.1.0 did (D-208).
	 *
	 * @var BuilderAddress|null
	 */
	private ?BuilderAddress $address = null;

	/**
	 * The same, sending shoppers to the Builder page each kit's Build tab chose (#113, D-348). Only this release's
	 * container calls it (D-208).
	 *
	 * @since 1.2.0
	 *
	 * @param BuilderAddress $address Where each kit's builder is.
	 */
	public function withAddress( BuilderAddress $address ): self {
		$copy          = clone $this;
		$copy->address = $address;
		return $copy;
	}

	/**
	 * The page's own title, the one the renderer reads where the container shares it.
	 */
	private function own(): OwnTitle {
		$this->own ??= null === $this->title ? new OwnTitle() : ( $this->title )();
		return $this->own;
	}

	/**
	 * The renderer, made once.
	 */
	private function page(): BuilderPage {
		$this->built ??= ( $this->page )();
		return $this->built;
	}

	/**
	 * Attach hooks.
	 *
	 * @since 0.6.0
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'block' ), 10, 0 );
		add_action( 'init', array( $this, 'template' ), 10, 0 );
		// WordPress 7.1.5, wp-includes/template.php:62 (`{$type}_template_hierarchy`), read by the block template's
		// resolver, wp-includes/block-template.php:153.
		add_filter( 'single_template_hierarchy', array( $this, 'hierarchy' ), 10, 1 );
		// WooCommerce 11.3.0: includes/wc-template-functions.php:2174, and the Add to Cart form block at
		// src/Blocks/BlockTypes/AddToCartForm.php:227. Each fires `woocommerce_<type>_add_to_cart`.
		foreach ( Options::productTypes() as $type ) {
			add_action( 'woocommerce_' . $type . '_add_to_cart', array( $this, 'kitPage' ), 10, 0 );
		}
		add_action( 'template_redirect', array( $this, 'toBuilder' ), 10, 0 );
		// Once the query is known and before the template: the kit's own page makes room for its builder.
		add_action( 'wp', array( $this, 'kitLayout' ), 10, 0 );
		// After an SEO plugin's own, such as Yoast SEO's at 15, whose title it keeps (D-149).
		add_filter( 'pre_get_document_title', array( $this, 'title' ), 20, 1 );
		// Before WordPress prints the page's script modules, at 10 on both (wp-includes/class-wp-script-modules.php:433-447).
		add_action( 'wp_head', array( $this, 'storeFirst' ), 9, 0 );
		add_action( 'wp_footer', array( $this, 'storeFirst' ), 9, 0 );
	}

	/**
	 * Print the builder's script module before every other module on the page, so the builder's store is there before
	 * the first region is hydrated (#93, D-2080), as `ModuleOrder` does it (the 1.11.0 release audit's D-15, D-3547).
	 *
	 * @since 1.9.0
	 */
	public function storeFirst(): void {
		ModuleOrder::builderFirst();
	}

	/**
	 * The page's title on a page with a build in its address: the builder's step before the page's own. The clean
	 * page keeps its own, for search. `StepTitle` works it out (D-15, D-3547).
	 *
	 * @since 0.6.0
	 *
	 * @param mixed $title The title an SEO plugin has written, or an empty string for WordPress's own.
	 * @return mixed
	 */
	public function title( mixed $title ): mixed {
		$this->titles ??= new StepTitle( $this->place, fn(): BuilderPage => $this->page(), fn(): OwnTitle => $this->own() );
		return $this->titles->of( $title );
	}

	/**
	 * A kit's own page, where its builder is: the builder takes the content's width (Cowork's review, should-fix 2,
	 * D-174). A kit has no photo of its own, so a classic template's gallery and sale badge go, and the price under
	 * its title, which is the assembly fee and read as the board's (should-fix 3). The body class lets the page's
	 * styles widen the summary column, or a block template's column, and the builder's stylesheet goes in the head
	 * with them, so that nothing moves as the builder arrives.
	 *
	 * @since 0.6.0
	 */
	public function kitLayout(): void {
		$kit = $this->ownKit();
		if ( $kit < 1 || null !== $this->elsewhere() ) {
			return;
		}
		// WooCommerce 11.3.0, includes/wc-template-hooks.php:40, :127 and :153.
		remove_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_sale_flash', 10 );
		remove_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_images', 20 );
		remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_price', 10 );
		// A classic theme's product page: the builder takes the page's width before the summary, and prints the
		// product's name as the page's h1 in place of the summary's title; the summary's form goes with it (spec:
		// Where it renders; D-238). WooCommerce 11.3.0, includes/wc-template-hooks.php:126 and :131.
		remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_title', 5 );
		remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart', 30 );
		add_action( 'woocommerce_before_single_product_summary', array( $this, 'kitWide' ), 5, 0 );
		add_filter(
			'body_class',
			static function ( mixed $classes ): mixed {
				return is_array( $classes ) ? array( ...$classes, 'cbuild-kit-page' ) : $classes;
			}
		);
		// A block template prints the price through the Product Price block, which asks the product the same.
		add_filter(
			'woocommerce_get_price_html',
			static function ( mixed $html, mixed $product = null ) use ( $kit ): mixed {
				return $product instanceof WC_Product && $kit === $product->get_id() ? '' : $html;
			},
			10,
			2
		);
		wp_enqueue_style( BuilderPage::STYLE );
		// The page's own rules, around the builder: the theme's and WooCommerce's classes (D-174).
		wp_add_inline_style( BuilderPage::STYLE, Inline::text( Sheets::KIT_PAGE ) );
	}

	/**
	 * Send a visitor on a kit's page to the page its builder is on, with the build they came with (D-008, D-146).
	 *
	 * @since 0.6.0
	 */
	public function toBuilder(): void {
		$to = $this->elsewhere();
		// A 302: the shop may move its builder, and a browser that kept a 301 would not follow.
		if ( null !== $to && wp_safe_redirect( $to, 302, 'Creative Skateboard Builder' ) ) {
			exit;
		}
	}

	/**
	 * Where a visitor on a kit's page goes instead, or null where the builder is on the page they are on.
	 *
	 * @since 0.6.0
	 */
	private function elsewhere(): ?string {
		$kit = $this->ownKit();
		return $kit < 1 ? null : ( new KitRedirect( $this->address ) )->of( $kit );
	}

	/**
	 * The kit whose own page this is, or 0 on any other page.
	 */
	private function ownKit(): int {
		return is_singular( 'product' ) ? $this->place->kit( get_queried_object_id(), 'product' ) : 0;
	}

	/**
	 * Register the block from what the build wrote. A site with no built assets (a checkout of the source) has no
	 * block, and says nothing.
	 *
	 * @since 0.6.0
	 */
	public function block(): void {
		$built = CBUILD_PATH . 'build/builder/';
		if ( ! is_readable( $built . 'block.json' ) ) {
			return;
		}
		// The render is a callback, not the metadata's render file: the file would need the renderer from a service
		// locator, which the plugin does not have (docs/STANDARDS.md: PHP).
		register_block_type( $built, array( 'render_callback' => array( $this, 'renderBlock' ) ) );
	}

	/**
	 * The kit's own page: the builder in place of the add-to-cart form.
	 *
	 * @since 0.6.0
	 */
	public function kitPage(): void {
		global $product;
		if ( ! $product instanceof WC_Product ) {
			return;
		}
		$kit = $product->get_id();
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the template's every value is set by the HTML API's processing of its directives, which escapes each; the failure sentence is escaped where it is made.
		echo $this->page()->render( $kit, RequestedBuild::link(), (string) get_permalink( $kit ) );
	}

	/**
	 * A classic theme's kit page: the builder full width before the summary, with the product's name as its h1.
	 *
	 * @since 1.0.0
	 */
	public function kitWide(): void {
		global $product;
		if ( ! $product instanceof WC_Product ) {
			return;
		}
		$kit = $product->get_id();
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- as kitPage(): the HTML API's processing escapes every value.
		echo $this->page()->render( $kit, RequestedBuild::link(), (string) get_permalink( $kit ), true, true );
	}

	/**
	 * Register the template kits take in a block theme: the theme's header, the builder at the page's width with the
	 * product's name as the h1, the product's description, specs and reviews, and the theme's footer. The shop can
	 * edit it in the Site Editor (spec: Where it renders).
	 *
	 * @since 1.0.0
	 */
	public function template(): void {
		// WordPress 7.1.5, wp-includes/block-template.php:506.
		register_block_template(
			'creative-skateboard-builder//' . self::TEMPLATE,
			array(
				'title'       => __( 'Builder kit', 'creative-skateboard-builder' ),
				'description' => __( 'A kit product: its builder at the page\'s width, then its description, specs and reviews.', 'creative-skateboard-builder' ),
				'post_types'  => array( 'product' ),
				'content'     => self::markup(),
			)
		);
	}

	/**
	 * The kit template's block markup, from the plugin's own file.
	 */
	private static function markup(): string {
		ob_start();
		require CBUILD_PATH . 'templates/block/kit.php';
		return (string) ob_get_clean();
	}

	/**
	 * Put the kit template first for a kit's own page, in a block theme. A kit whose builder is on another page
	 * keeps the theme's own template, as the visitor is sent on.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $templates The template slugs, most specific first.
	 * @return mixed
	 */
	public function hierarchy( mixed $templates ): mixed {
		if ( ! is_array( $templates ) || ! wp_is_block_theme() ) {
			return $templates;
		}
		$kit = $this->ownKit();
		if ( $kit < 1 || null !== $this->elsewhere() ) {
			return $templates;
		}
		return array( self::TEMPLATE, ...$templates );
	}

	/**
	 * The block's markup.
	 *
	 * @since 0.6.0
	 *
	 * @param mixed $attributes The block's attributes.
	 */
	public function renderBlock( mixed $attributes ): string {
		$attributes = Cast::map( $attributes );
		$kit        = Cast::int( $attributes['kit'] ?? null );
		// From 1.0.0, a block with no kit on a kit's own page, as the kit template has it, is that kit's builder.
		if ( $kit < 1 ) {
			$kit = $this->ownKit();
		}
		if ( $kit < 1 ) {
			return '';
		}
		$base = is_singular() ? (string) get_permalink( get_queried_object_id() ) : (string) get_permalink( $kit );
		return BlockWrapper::wrap( $this->page()->render( $kit, RequestedBuild::link(), $base, false, Cast::bool( $attributes['title'] ?? null ) ) );
	}
}
