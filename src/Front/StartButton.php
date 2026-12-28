<?php
/**
 * "Build a complete with this deck" on a deck's own page.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use Closure;
use CreativeBranding\SkateboardBuilder\Hookable;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Support\Cast;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The way in from a deck's own product page (spec: Ways in that skip the hunt, D-253): a button after its add-to-cart
 * form, `woocommerce_after_add_to_cart_form` (WooCommerce 11.3.0, templates/single-product/add-to-cart/simple.php:54,
 * variable.php:125, external.php:32, grouped.php:145), that opens a kit's builder with the deck picked. The deck brings
 * its width, so the builder skips the question.
 *
 * - **Which kit.** One whose first slot offers the product, or one of its variations, in stock, and whose Build tab
 *   leaves Show "Build a complete with this deck" on its parts' pages on (1.2.0, #115); where more than one does, the
 *   first by menu order, then by ID.
 * - **Which deck.** The product, or its first variation the kit offers in stock; on a variable product's page, the
 *   variation the shopper chooses in its form, where the kit offers it in stock (the spec reviewer's M10 minor M3).
 * - **What a shop changes.** `cbuild_start_button`.
 * - **How it is drawn** (#133, D-377). As the theme's own button, `button` for a classic theme and `wp-element-button`
 *   for a block theme, and never Add to cart's `single_add_to_cart_button`, which WooCommerce's scripts bind to, nor
 *   `alt`. A script after it gives it Add to cart's font and height as the page draws them, and where the theme draws
 *   it in Add to cart's fill it takes Add to cart's colour as an outline, so it reads as the page's second action.
 *   Words that do not read on its own fill take Add to cart's, or black or white with the outline (#149, D-416).
 *   Where the page draws no Add to cart, on a deck sold only with artwork, it stands in for it as the page's main
 *   action, WooCommerce's `button alt` (#419, D-4122).
 *
 * @since 1.0.0
 */
final class StartButton implements Hookable {

	/**
	 * Where the button goes unless a shop moves it.
	 */
	private const string HOOK = 'woocommerce_after_add_to_cart_form';

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 *
	 * @param Closure(): Kits $kits The kits and their parts, built on a product's page alone.
	 */
	public function __construct( private Closure $kits ) {}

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
	 * Attach hooks: the button is placed once the request knows its product, so a shop's filter can move it.
	 *
	 * @since 1.0.0
	 */
	public function register(): void {
		add_action( 'wp', array( $this, 'place' ) );
	}

	/**
	 * On a product's page, the button where the shop wants it, if any kit offers the product first.
	 *
	 * @since 1.0.0
	 */
	public function place(): void {
		if ( ! is_singular( 'product' ) ) {
			return;
		}
		$product  = get_queried_object_id();
		$found    = wc_get_product( $product );
		$children = $found instanceof \WC_Product ? array_map( Cast::int( ... ), $found->get_children() ) : null;
		$kits     = ( $this->kits )();
		$start    = null === $children ? null : StartChoice::first( $kits, $product, $children );
		$button   = null === $start ? false : $start + array(
			'text'     => __( 'Build a complete with this deck', 'creative-skateboard-builder' ),
			'hook'     => self::HOOK,
			'priority' => 10,
		);
		/**
		 * Filters "Build a complete with this deck" on a product's page. The button is an array with `kit` (the kit
		 * product's ID), `part` (the product or variation it opens picked), `slot` (the kit's slot it is picked in: the first, or another of the kit's slots), `text`, `hook` (the action it prints on,
		 * `woocommerce_after_add_to_cart_form` by default) and `priority`, and from 1.13.0 may take `step` (a slot of
		 * the kit's to open on, where the builder opens on the step after the part's without it) and `alone` (true opens
		 * the builder in deck-alone mode, the deck step alone, then the deck on its own or a complete built with it); or false where no kit offers the product in
		 * its first slot. Return false to leave the button out, or an array to choose the kit, move it or word it. A
		 * kit a visitor may not see shows no button, and the builder checks the part as it checks any link.
		 *
		 * @since 1.0.0
		 * @since 1.13.0 Takes `step` and `alone`.
		 *
		 * @param array{kit: int, part: int, slot: string, text: string, hook: string, priority: int, step?: string, alone?: bool}|false $button  The button, or false.
		 * @param int                                                                                       $product The product's ID.
		 */
		$chosen = StartChoice::chosen( apply_filters( 'cbuild_start_button', $button, $product ), $kits );
		if ( null === $chosen ) {
			return;
		}
		$base = KitAddress::of( $this->address, $chosen['kit'], $chosen['read'] );
		$link = ( new BuildLink() )->pick( $chosen['slot']->key, $chosen['part'] );
		$url  = ( '' === $chosen['step'] ? $link : $link->at( $chosen['step'] ) )->address( $base, $chosen['read']->slots );
		// From 1.13.0 the step it opens on, where the filter names one (#373, D-3808): each variation's link too.
		$starts = $found instanceof \WC_Product_Variable ? StartChoice::variations( $kits, $children ?? array(), $chosen['kit'], $chosen['slot'], $chosen['read'], $base, $chosen['step'] ) : array();
		// From 1.13.0 deck-alone mode, where the filter asks for it (#374, D-3812): each variation's link too.
		if ( $chosen['alone'] ) {
			$url    = AloneMode::onto( $url );
			$starts = array_map( AloneMode::onto( ... ), $starts );
		}
		// From 1.14.0 drawn as the page's main action where it stands in for Add to cart (#419, D-4122).
		$drawn = new StartPrint( $url, $chosen['text'], $starts, $found instanceof \WC_Product && ! CartShown::on( $found ) );
		self::print( $chosen['hook'], $chosen['priority'], $drawn, array() !== $starts );
	}

	/**
	 * Print the button on its hook, with the script that matches it to Add to cart, and its rules; on a variable
	 * product's page, the script that follows the variation chosen too. Each callback is a named method of
	 * `StartPrint`, which holds what this page prints (the 1.11.0 audit's NF-6, D-3645).
	 *
	 * @param string     $hook     The action it prints on.
	 * @param int        $priority Its priority there.
	 * @param StartPrint $start    What the page prints.
	 * @param bool       $follows  Whether the page is a variable product's, with each variation's address.
	 */
	private static function print( string $hook, int $priority, StartPrint $start, bool $follows ): void {
		add_action( $hook, array( $start, 'button' ), $priority );
		add_action( 'wp_enqueue_scripts', array( $start, 'styles' ) );
		if ( $follows ) {
			// After WooCommerce registers its variation script (class-wc-frontend-scripts.php:56, :238 in 11.3.0).
			add_action( 'wp_enqueue_scripts', array( $start, 'follow' ), 20 );
		}
	}
}
