<?php
/**
 * Parts' looks, from WooCommerce.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Port\LookFact;
use CreativeBranding\SkateboardBuilder\Port\PartFacts;
use CreativeBranding\SkateboardBuilder\Port\PartLooks;
use CreativeBranding\SkateboardBuilder\Port\PriceContext;
use CreativeBranding\SkateboardBuilder\Port\ProductMeta;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\LayerMeta;
use CreativeBranding\SkateboardBuilder\Support\PlainText;
use WC_Product;
use WP_Post;
use WP_Term;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads a part's look from the product through WooCommerce's CRUD (D-240, D-243):
 *
 * - its product, a variation's parent or itself;
 * - its photo (`WC_Product::get_image_id()`, which gives a variation with none its parent's) and its layer image,
 *   its own or its parent's;
 * - its global attributes' values: a variation's own, then those its parent holds and it does not vary;
 * - the product's star, sales count and date made, for the default order; and from 1.5.0 its menu order, for the
 *   shop's own (D-661), read from the post each time, never kept with the look: WooCommerce's Sorting writes it
 *   with no save, so no stamp changes, and cleans the post's cache (`ProductsOrderingMoveService::apply()`).
 *
 * Each part's look is kept for each price context it was asked in, against the same stamp as its card (`KeptByStamp`,
 * D-1119): read again once the part or its parent is saved. A term renamed without a save shows its old name until
 * the hour ends. What forgets a part's card forgets its look (`WooPartCards::settle()`). The posts are primed in one
 * query (`PartPosts`), the products that missed in one more, and each taxonomy's terms in one.
 *
 * @since 1.0.0
 */
final class WooPartLooks implements PartLooks {

	/**
	 * Keeps each look for each price context against its part's stamp.
	 *
	 * @var KeptByStamp
	 */
	private KeptByStamp $kept;

	/**
	 * What a price depends on beside the part, which a look is kept for as a card is.
	 *
	 * @var PriceContext
	 */
	private PriceContext $prices;

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 *
	 * @param Products    $products Loads products in one query.
	 * @param ProductMeta $meta     Reads the products' meta in one query.
	 * @param PartFacts   $facts    Keeps each look beside its part's facts (D-289).
	 */
	public function __construct( private Products $products, private ProductMeta $meta, PartFacts $facts ) {
		$this->kept   = new KeptByStamp( $facts );
		$this->prices = new WooPriceContext();
	}

	/**
	 * A copy that asks this for what a price depends on. Called only from the container's additions (D-208).
	 *
	 * @since 1.7.0
	 *
	 * @param PriceContext $prices What a price depends on beside the part.
	 */
	public function withPrices( PriceContext $prices ): self {
		$copy         = clone $this;
		$copy->prices = $prices;
		return $copy;
	}

	/**
	 * The facts of these parts, by ID, in the order asked.
	 *
	 * @since 1.0.0
	 *
	 * @param list<int> $ids Parts' IDs.
	 * @return array<int, LookFact>
	 */
	public function looks( array $ids ): array {
		$posts   = PartPosts::of( $ids );
		$facts   = $this->kept->of(
			'look',
			$this->prices->key(),
			array_map( PartPosts::stamp( ... ), $posts ),
			self::read( ... ),
			fn( array $missed ): array => $this->fresh( $missed )
		);
		$ordered = array();
		foreach ( $posts as $id => $post ) {
			$fact = $facts[ $id ] ?? null;
			if ( null !== $fact ) {
				// The product's own menu order: a variation's parent's, which Sorting sets (D-661).
				$owner          = $post->post_parent > 0 ? get_post( $post->post_parent ) : $post;
				$ordered[ $id ] = new LookFact( $fact->product, $fact->photo, $fact->layer, $fact->name, $fact->attributes, $fact->labels, $fact->featured, $fact->sales, $fact->created, $owner instanceof WP_Post ? $owner->menu_order : 0 );
			}
		}
		return $ordered;
	}

	/**
	 * These parts' looks read from the shop, their values named, by ID.
	 *
	 * @param list<int> $ids Parts' IDs.
	 * @return array<int, array<mixed>>
	 */
	private function fresh( array $ids ): array {
		$products = $this->products->load( ...$ids );
		$owners   = $this->products->parentsOf( $products );
		// The layer image is the products' meta, which WooCommerce reads a product at a time unless it is primed.
		$this->meta->prime( ...array_merge( array_keys( $products ), array_keys( $owners ) ) );
		$read = array();
		foreach ( $products as $id => $product ) {
			$read[ $id ] = self::readPart( $product, $owners[ $product->get_parent_id() ] ?? null );
		}
		$labels = self::labels( $read );
		foreach ( $read as $id => $one ) {
			foreach ( $one['attributes'] as $taxonomy => $slugs ) {
				foreach ( $slugs as $slug ) {
					$read[ $id ]['labels'][ $taxonomy ][ $slug ] = $labels[ $taxonomy ][ $slug ] ?? $slug;
				}
			}
		}
		return $read;
	}

	/**
	 * A part's look, before its values are named.
	 *
	 * @param WC_Product      $product  The part.
	 * @param WC_Product|null $variable A variation's parent.
	 * @return array{product: int, photo: int, layer: int, name: string, attributes: array<string, list<string>>, labels: array<string, array<string, string>>, featured: bool, sales: int, created: int}
	 */
	private static function readPart( WC_Product $product, ?WC_Product $variable ): array {
		$owner      = $variable ?? $product;
		$attributes = null === $variable ? array() : self::chosen( $product );
		foreach ( $owner->get_attributes() as $held ) {
			if ( ! $held instanceof \WC_Product_Attribute || ! $held->is_taxonomy() || isset( $attributes[ $held->get_name() ] ) ) {
				continue;
			}
			// A variation's own values are the ones it chose: an attribute its product varies by and it leaves at "Any"
			// says nothing of it.
			$slugs = null !== $variable && $held->get_variation() ? array() : self::slugs( $held );
			if ( array() !== $slugs ) {
				$attributes[ $held->get_name() ] = $slugs;
			}
		}
		$created = $owner->get_date_created();
		return array(
			'product'    => $owner->get_id(),
			'photo'      => Cast::int( $product->get_image_id() ),
			'layer'      => LayerMeta::inUse( $product, $variable ),
			// WordPress stores a title with its entities written out; this is plain text, which the edge escapes.
			'name'       => PlainText::of( $owner->get_name() ),
			'attributes' => $attributes,
			'labels'     => array(),
			'featured'   => $owner->is_featured(),
			'sales'      => Cast::int( $owner->get_total_sales() ),
			'created'    => null === $created ? 0 : $created->getTimestamp(),
		);
	}

	/**
	 * The global attributes' values a variation chose.
	 *
	 * @param WC_Product $variation The variation.
	 * @return array<string, list<string>>
	 */
	private static function chosen( WC_Product $variation ): array {
		$chosen = array();
		foreach ( $variation->get_attributes() as $taxonomy => $value ) {
			// "Any" is an empty value: the variation says nothing of it.
			if ( is_string( $taxonomy ) && str_starts_with( $taxonomy, 'pa_' ) && is_string( $value ) && '' !== $value ) {
				$chosen[ $taxonomy ] = array( $value );
			}
		}
		return $chosen;
	}

	/**
	 * A global attribute's terms' slugs.
	 *
	 * @param \WC_Product_Attribute $held The attribute.
	 * @return list<string>
	 */
	private static function slugs( \WC_Product_Attribute $held ): array {
		$slugs = array();
		foreach ( $held->get_terms() ?? array() as $term ) {
			if ( $term instanceof WP_Term ) {
				$slugs[] = $term->slug;
			}
		}
		return $slugs;
	}

	/**
	 * The shop's names of these global attributes, from WooCommerce's cached list of them
	 * (`wc_get_attribute_taxonomy_labels()`, woocommerce/includes/wc-attribute-functions.php:121).
	 *
	 * @since 1.0.0
	 *
	 * @param list<string> $taxonomies Attributes' taxonomies, `pa_…`.
	 * @return array<string, string>
	 */
	public function attributes( array $taxonomies ): array {
		if ( array() === $taxonomies ) {
			return array();
		}
		$labels = wc_get_attribute_taxonomy_labels();
		$names  = array();
		foreach ( $taxonomies as $taxonomy ) {
			$label = str_starts_with( $taxonomy, 'pa_' ) ? ( $labels[ substr( $taxonomy, 3 ) ] ?? null ) : null;
			if ( is_string( $label ) ) {
				$names[ $taxonomy ] = html_entity_decode( $label, ENT_QUOTES, 'UTF-8' );
			}
		}
		return $names;
	}

	/**
	 * The names of the values the looks hold, by taxonomy and slug: one query a taxonomy.
	 *
	 * @param array<int, array{attributes: array<string, list<string>>}> $looks The looks read.
	 * @return array<string, array<string, string>>
	 */
	private static function labels( array $looks ): array {
		$asked = array();
		foreach ( $looks as $look ) {
			foreach ( $look['attributes'] as $taxonomy => $slugs ) {
				foreach ( $slugs as $slug ) {
					$asked[ $taxonomy ][ $slug ] = true;
				}
			}
		}
		$labels = array();
		foreach ( $asked as $taxonomy => $slugs ) {
			$terms = get_terms(
				array(
					'taxonomy'               => $taxonomy,
					'slug'                   => array_map( 'strval', array_keys( $slugs ) ),
					'hide_empty'             => false,
					'update_term_meta_cache' => false,
				)
			);
			foreach ( is_array( $terms ) ? $terms : array() as $term ) {
				if ( $term instanceof WP_Term ) {
					$labels[ $taxonomy ][ $term->slug ] = html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' );
				}
			}
		}
		return $labels;
	}

	/**
	 * The entry's key for a part (`KeptByStamp::key()`), kept for a 1.6.0 container (D-208).
	 *
	 * @since 1.0.0
	 * @api
	 *
	 * @param int $id The part's ID.
	 */
	public static function key( int $id ): string {
		return KeptByStamp::key( 'look', $id );
	}

	/**
	 * A kept look, when it is one: a cache can hand back anything.
	 *
	 * @param mixed $kept What the entry holds.
	 */
	private static function read( mixed $kept ): ?LookFact {
		if ( ! is_array( $kept ) ) {
			return null;
		}
		$product    = $kept['product'] ?? null;
		$photo      = $kept['photo'] ?? null;
		$layer      = $kept['layer'] ?? null;
		$name       = $kept['name'] ?? null;
		$featured   = $kept['featured'] ?? null;
		$sales      = $kept['sales'] ?? null;
		$created    = $kept['created'] ?? null;
		$attributes = self::lists( $kept['attributes'] ?? null );
		$labels     = self::names( $kept['labels'] ?? null );
		if ( ! is_int( $product ) || ! is_int( $photo ) || ! is_int( $layer ) || ! is_string( $name ) || ! is_bool( $featured ) || ! is_int( $sales ) || ! is_int( $created ) || null === $attributes || null === $labels ) {
			return null;
		}
		return new LookFact( $product, $photo, $layer, $name, $attributes, $labels, $featured, $sales, $created );
	}

	/**
	 * Lists of strings by string key, or null when the value is not that.
	 *
	 * @param mixed $value The value.
	 * @return array<string, list<string>>|null
	 */
	private static function lists( mixed $value ): ?array {
		if ( ! is_array( $value ) ) {
			return null;
		}
		$lists = array();
		foreach ( $value as $key => $list ) {
			if ( ! is_string( $key ) || ! is_array( $list ) ) {
				return null;
			}
			foreach ( $list as $one ) {
				if ( ! is_string( $one ) ) {
					return null;
				}
				$lists[ $key ][] = $one;
			}
		}
		return $lists;
	}

	/**
	 * Names by slug, by taxonomy, or null when the value is not that.
	 *
	 * @param mixed $value The value.
	 * @return array<string, array<string, string>>|null
	 */
	private static function names( mixed $value ): ?array {
		if ( ! is_array( $value ) ) {
			return null;
		}
		$names = array();
		foreach ( $value as $key => $named ) {
			if ( ! is_string( $key ) || ! is_array( $named ) ) {
				return null;
			}
			foreach ( $named as $slug => $name ) {
				if ( ! is_string( $name ) ) {
					return null;
				}
				// PHP keeps a numeric slug, as a wheel's 52, as an integer key.
				$names[ $key ][ (string) $slug ] = $name;
			}
		}
		return $names;
	}
}
