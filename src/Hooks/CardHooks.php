<?php
/**
 * The hooks that keep parts' cards current.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Hooks;

use CreativeBranding\SkateboardBuilder\Support\BrandTaxonomy;
use CreativeBranding\SkateboardBuilder\Domain\Spec\AttributeTaxonomy;
use Closure;
use CreativeBranding\SkateboardBuilder\Hookable;
use CreativeBranding\SkateboardBuilder\Port\CheckRuns;
use CreativeBranding\SkateboardBuilder\Port\KitCache;
use CreativeBranding\SkateboardBuilder\Port\PartCards;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\Options;
use WC_Product;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A part's card is kept for an hour (`Adapter\WooPartCards`), and forgotten the moment its product is saved, its
 * stock or its stock status moves, a sale on it starts or ends, or it is deleted. Checked in WooCommerce 11.2.2:
 * `woocommerce_update_product` (includes/data-stores/class-wc-product-data-store-cpt.php:398) and
 * `woocommerce_update_product_variation` (class-wc-product-variation-data-store-cpt.php:279);
 * `woocommerce_product_set_stock` and `woocommerce_variation_set_stock` with the product
 * (includes/wc-stock-functions.php:71, :75; class-wc-product-data-store-cpt.php:934, :943);
 * `woocommerce_product_set_stock_status` and `woocommerce_variation_set_stock_status` with its ID first (:958, :969);
 * `wc_after_products_starting_sales` and `wc_after_products_ending_sales` with the IDs
 * (includes/wc-product-functions.php:876, :896). And in WordPress 7.1.4, `deleted_post` (wp-includes/post.php:3996).
 *
 * What is kept of each part in the parts table (`Port\Kits::offered()`, D-116) is forgotten with its card, and
 * also when:
 *
 * - a product or a variation is made, since a new variation changes what its parent's row answers for
 *   (`woocommerce_new_product`, class-wc-product-data-store-cpt.php:263; `woocommerce_new_product_variation`,
 *   class-wc-product-variation-data-store-cpt.php:174);
 * - a product's terms are set, for its brand (`set_object_terms`, wp-includes/taxonomy.php:3007);
 * - a term is edited or deleted, for a brand's slug and a variation's attribute values (`edited_term` and
 *   `delete_term`, wp-includes/taxonomy.php:3515, :2235);
 * - a product's status moves by any road, the bin included (`transition_post_status`, wp-includes/post.php:5922);
 * - the index is written: the part its job indexed, and every part after a batch of a reindex, since a row holds
 *   its part's specs;
 * - a plugin says so with `cbuild_parts_changed`, for what it knows and WooCommerce does not.
 *
 * Which products a slot's categories hold is asked of the shop on every request and needs nothing forgotten.
 *
 * From 1.5.0 each of these also marks the Catalogue check's last run out of date, where it was not already: what it
 * found may have moved (D-790).
 *
 * @since 0.4.0
 */
final class CardHooks implements Hookable {

	/**
	 * The post types a part has.
	 */
	private const array TYPES = array( 'product', 'product_variation' );

	/**
	 * Constructor.
	 *
	 * @since 0.4.0
	 *
	 * @param Closure(): PartCards        $cards Builds the cards, when one of the hooks fires.
	 * @param Closure(): KitCache         $kits  Builds what is kept of the kits' parts, when one does (D-1823).
	 * @param (Closure(): CheckRuns)|null $runs  Builds the Catalogue check's last run, when one does (1.5.0, D-790).
	 */
	public function __construct( private Closure $cards, private Closure $kits, private ?Closure $runs = null ) {}

	/**
	 * The Catalogue check's last run no longer says how the catalogue stands.
	 */
	private function stale(): void {
		if ( null !== $this->runs ) {
			( $this->runs )()->changed();
		}
	}

	/**
	 * Attach hooks.
	 *
	 * @since 0.4.0
	 */
	public function register(): void {
		foreach ( array(
			'woocommerce_update_product',
			'woocommerce_update_product_variation',
			'woocommerce_product_set_stock',
			'woocommerce_variation_set_stock',
			'woocommerce_product_set_stock_status',
			'woocommerce_variation_set_stock_status',
			'wc_after_products_starting_sales',
			'wc_after_products_ending_sales',
		) as $moved ) {
			add_action( $moved, array( $this, 'moved' ), 10, 1 );
		}
		add_action( 'deleted_post', array( $this, 'deleted' ), 10, 2 );
		foreach ( array( 'woocommerce_new_product', 'woocommerce_new_product_variation' ) as $kept ) {
			add_action( $kept, array( $this, 'changed' ), 10, 1 );
		}
		add_action( 'set_object_terms', array( $this, 'terms' ), 10, 1 );
		// After the job itself, which Hooks\IndexHooks runs at 10: a row holds its part's specs as the index had them.
		// A batch of the reindex tells of its own parts (`Service\IndexJobs`).
		add_action( Options::JOB_INDEX_PART, array( $this, 'changed' ), 20, 1 );
		add_action( 'edited_term', array( $this, 'term' ), 10, 3 );
		add_action( 'delete_term', array( $this, 'term' ), 10, 3 );
		add_action( 'transition_post_status', array( $this, 'status' ), 10, 3 );
		/**
		 * Do this action when something the builder keeps of a part changed and WooCommerce was not told: a plugin's
		 * answer to `cbuild_part_available`, or a price a plugin sets with no product saved. What is kept of the
		 * products named is read from the shop again by the next request that needs it, or of every product when
		 * none is named.
		 *
		 * @since 0.4.0
		 *
		 * @param int[] $ids The products' and variations' IDs. Left out or empty: every part.
		 */
		add_action( 'cbuild_parts_changed', array( $this, 'changed' ), 10, 1 );
	}

	/**
	 * Something a card shows may have moved.
	 *
	 * @since 0.4.0
	 *
	 * @param mixed $what A product, its ID, or a list of IDs, as each hook gives it.
	 */
	public function moved( mixed $what ): void {
		$ids = $what instanceof WC_Product ? array( $what->get_id() ) : Cast::ints( is_array( $what ) ? $what : array( $what ) );
		( $this->cards )()->forget( ...array_values( $ids ) );
		$this->stale();
		if ( array() !== $ids ) {
			( $this->kits )()->forget( ...array_values( $ids ) );
		}
	}

	/**
	 * What is kept of these parts may have moved, where their cards have not: of every part when none is named,
	 * which only `cbuild_parts_changed` does.
	 *
	 * @since 0.4.0
	 *
	 * @param mixed $what A product's ID or a list of them, as each hook gives it; nothing, for every part.
	 */
	public function changed( mixed $what = array() ): void {
		$this->stale();
		( $this->kits )()->forget( ...array_values( Cast::ints( is_array( $what ) ? $what : array( $what ) ) ) );
	}

	/**
	 * A post was deleted for good: a product's or a variation's takes its card and its rows with it. Any other
	 * post costs nothing.
	 *
	 * @since 0.4.0
	 *
	 * @param mixed $id   The post's ID.
	 * @param mixed $post The post as it was.
	 */
	public function deleted( mixed $id, mixed $post ): void {
		if ( $post instanceof WP_Post && in_array( $post->post_type, self::TYPES, true ) ) {
			$this->moved( $id );
		}
	}

	/**
	 * An object's terms were set: a product's or a variation's decide which slots it fills. WordPress says so of
	 * every post, once for each taxonomy, and any other post costs nothing.
	 *
	 * @since 0.4.0
	 *
	 * @param mixed $id The object's ID.
	 */
	public function terms( mixed $id ): void {
		$id = Cast::int( $id );
		if ( in_array( get_post_type( $id ), self::TYPES, true ) ) {
			$this->stale();
			( $this->kits )()->forget( $id );
		}
	}

	/**
	 * A term was edited or deleted.
	 *
	 * @since 0.4.0
	 *
	 * @param mixed $term     The term's ID.
	 * @param mixed $ttId     The term taxonomy ID.
	 * @param mixed $taxonomy The taxonomy.
	 */
	public function term( mixed $term, mixed $ttId, mixed $taxonomy ): void {
		unset( $term, $ttId );
		$taxonomy = Cast::str( $taxonomy );
		// A brand's slug and an attribute's values are in each part's row; a slot reads its categories. No other
		// taxonomy is a part's: a blog category, a tag or a menu moves nothing (PERF-2, D-1772).
		$inRows = AttributeTaxonomy::inRows( $taxonomy, BrandTaxonomy::NAME );
		if ( ! $inRows && 'product_cat' !== $taxonomy ) {
			return;
		}
		$this->stale();
		if ( $inRows ) {
			( $this->kits )()->termMoved( $taxonomy );
		}
	}

	/**
	 * A post's status moved: a product's or a variation's decides whether it is a part.
	 *
	 * @since 0.4.0
	 *
	 * @param mixed $now    The status it has.
	 * @param mixed $before The status it had.
	 * @param mixed $post   The post.
	 */
	public function status( mixed $now, mixed $before, mixed $post ): void {
		if ( $now !== $before && $post instanceof WP_Post && in_array( $post->post_type, self::TYPES, true ) ) {
			$this->stale();
			( $this->kits )()->forget( $post->ID );
		}
	}
}
