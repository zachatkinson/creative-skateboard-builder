<?php
/**
 * What the shop says now of its products.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Pricing\MinorUnits;
use CreativeBranding\SkateboardBuilder\Port\PartFact;
use CreativeBranding\SkateboardBuilder\Port\ProductMeta;
use CreativeBranding\SkateboardBuilder\Port\SpecIndex;
use CreativeBranding\SkateboardBuilder\Support\BrandTaxonomy;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\KitType;
use CreativeBranding\SkateboardBuilder\Support\NotOffered;
use CreativeBranding\SkateboardBuilder\Support\PartRank;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads what the shop says now of products and their variations, every one loaded, as the rows kept of them: whether
 * each is a part a shopper could buy, its brand, price, stock, own values, specs and rank (S4-5).
 *
 * @since 1.7.0
 */
final class WooShopFacts {
	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param Products         $products Loads products in batches.
	 * @param SpecIndex        $index    The parts' specs.
	 * @param ProductMeta|null $meta     Reads several products' meta in one query, or none in a container of 1.1.0.
	 */
	public function __construct( private Products $products, private SpecIndex $index, private ?ProductMeta $meta ) {}

	/**
	 * What the shop says now of these products and, for a variable product, of each of its variations: every one
	 * loaded. A product that is not there is said to be no part, so that it is not looked for on every request.
	 *
	 * @since 1.7.0
	 *
	 * @param int $now    The time, a UTC timestamp.
	 * @param int ...$ids Products' and variations' IDs.
	 * @return array<int, PartFact> By ID.
	 */
	public function of( int $now, int ...$ids ): array {
		$products = $this->products->load( ...$ids );
		$all      = $products + $this->products->load( ...self::children( $products ) );
		$parents  = $this->products->parentsOf( $all ) + $all;
		$owners   = array();
		foreach ( $all as $id => $part ) {
			$owners[ $id ] = $part->is_type( 'variation' ) ? $part->get_parent_id() : $id;
		}
		// "Not offered in the builder" is read from each part's meta and its product's: together, not one a part.
		$this->meta?->prime( ...array_keys( $parents ) );
		$brands = $this->brands( ...array_values( $owners ) );
		$specs  = array() === $all ? array() : $this->index->specsOf( ...array_keys( $all ) );
		$facts  = array();
		foreach ( $ids as $id ) {
			$facts[ $id ] = new PartFact( $id, 0, false, '', 0, false, null, array(), array(), $now );
		}
		foreach ( $all as $id => $part ) {
			$parent       = $part->is_type( 'variation' ) ? ( $parents[ $part->get_parent_id() ] ?? null ) : null;
			$facts[ $id ] = self::fact( $id, $part, $parent, $brands[ $owners[ $id ] ] ?? '', isset( $specs[ $id ] ) ? $specs[ $id ]->toIndex() : array(), $now );
		}
		return $facts;
	}

	/**
	 * The variations of the variable products among these.
	 *
	 * @param array<int, WC_Product> $products The products.
	 * @return array<int>
	 */
	private static function children( array $products ): array {
		$children = array();
		foreach ( $products as $product ) {
			if ( $product->is_type( 'variable' ) ) {
				$children = array_merge( $children, Cast::ints( $product->get_children() ) );
			}
		}
		return $children;
	}

	/**
	 * One part's facts, as the shop holds them now.
	 *
	 * @param int                   $id     The part's ID.
	 * @param WC_Product            $part   The part.
	 * @param WC_Product|null       $product A variation's product, where it was loaded; null for a product.
	 * @param string                $brand  Its brand, or its product's.
	 * @param array<string, string> $specs  Its indexed specs.
	 * @param int                   $now    When they were read.
	 */
	private static function fact( int $id, WC_Product $part, ?WC_Product $product, string $brand, array $specs, int $now ): PartFact {
		$variation = $part->is_type( 'variation' );
		$price     = self::minor( $part );
		$own       = array();
		foreach ( $variation ? Cast::map( $part->get_attributes() ) : array() as $taxonomy => $value ) {
			$own[ (string) $taxonomy ] = Cast::str( $value );
		}
		return new PartFact(
			$id,
			$variation ? $part->get_parent_id() : 0,
			// A price below nothing, which a filter can give: no part.
			$price >= 0 && self::sellable( $part, $variation ? $product : $part ),
			$brand,
			max( 0, $price ),
			$part->is_in_stock(),
			self::stock( $part ),
			$own,
			$specs,
			$now,
			// Its rank, kept with the rest so a warm answer loads no product for smart swaps (D-434); a variation
			// with none takes its product's, as its other Part specs do.
			PartRank::own( $part ) ?? ( null === $product ? null : PartRank::own( $product ) )
		);
	}

	/**
	 * Whether a shopper could be shown this part and could buy it. WooCommerce's own answer lets a person who may
	 * edit a product buy it unpublished; this one does not ask who is looking.
	 *
	 * @param WC_Product      $part  The part.
	 * @param WC_Product|null $owner The part itself, or a variation's parent.
	 */
	private static function sellable( WC_Product $part, ?WC_Product $owner ): bool {
		return null !== $owner
			&& ! $part->is_type( 'variable' ) && ! KitType::is( $part )
			&& 'publish' === $part->get_status()
			&& 'publish' === $owner->get_status()
			&& 'hidden' !== $owner->get_catalog_visibility()
			&& '' === $owner->get_post_password()
			&& $part->is_purchasable()
			&& self::available( $part, $owner );
	}

	/**
	 * Whether the shop and no plugin rules the part out (spec: Pricing, stock, assembly and returns). The shop's "Not
	 * offered in the builder", on the part or a variation's product, is the filter's first value (1.2.0, #116, D-351),
	 * so a plugin still answers last; it is read from the products already loaded.
	 *
	 * @param WC_Product $part  A part a shopper could be shown and could buy.
	 * @param WC_Product $owner The part itself, or a variation's parent.
	 */
	private static function available( WC_Product $part, WC_Product $owner ): bool {
		/**
		 * Filter whether a product or a variation may be a part of a build. A plugin that knows something of a part
		 * WooCommerce does not, such as stock held elsewhere, rules it out here, and the builder then neither offers
		 * nor sells it in any kit. It is asked only of a part a shopper could be shown and could buy, and anything but
		 * false leaves the part in.
		 *
		 * @since 0.4.0
		 * @since 1.2.0 Starts false where the shop ticks "Not offered in the builder" on the part or its product.
		 *
		 * @param bool       $available Whether the part may be used. Default true, or false where the shop keeps it out.
		 * @param int        $id        The product's or the variation's ID.
		 * @param WC_Product $part      The product or the variation.
		 */
		return false !== apply_filters( 'cbuild_part_available', ! NotOffered::keptOut( $part, $owner ), $part->get_id(), $part );
	}

	/**
	 * Each product's brand: the slug of its brand, the first by name when it has several.
	 *
	 * @param int ...$ids Products' IDs.
	 * @return array<int, string>
	 */
	private function brands( int ...$ids ): array {
		if ( ! taxonomy_exists( BrandTaxonomy::NAME ) ) {
			return array();
		}
		$terms  = wp_get_object_terms(
			array_values( array_unique( $ids ) ),
			BrandTaxonomy::NAME,
			array(
				'fields'  => 'all_with_object_id',
				'orderby' => 'name',
				'order'   => 'ASC',
			)
		);
		$brands = array();
		foreach ( is_array( $terms ) ? $terms : array() as $term ) {
			// The product's ID is a property WordPress adds to the term for this query alone.
			$brands[ Cast::int( get_object_vars( $term )['object_id'] ?? 0 ) ] ??= $term->slug;
		}
		return $brands;
	}

	/**
	 * The price of one as the shop shows it, in the currency's minor units.
	 *
	 * @param WC_Product $part The part.
	 */
	private static function minor( WC_Product $part ): int {
		return MinorUnits::from( Cast::float( wc_get_price_to_display( $part ) ), wc_get_price_decimals() );
	}

	/**
	 * How many the shop holds, when it counts them and sells no more than it holds.
	 *
	 * @param WC_Product $part The part.
	 */
	private static function stock( WC_Product $part ): ?int {
		if ( ! $part->managing_stock() || $part->backorders_allowed() ) {
			return null;
		}
		return max( 0, Cast::int( $part->get_stock_quantity() ) );
	}
}
