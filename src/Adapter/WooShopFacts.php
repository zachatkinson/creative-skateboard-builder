<?php
/**
 * What the shop says now of its products.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Kit\InvalidMoney;
use CreativeBranding\SkateboardBuilder\Domain\Pricing\MinorUnits;
use CreativeBranding\SkateboardBuilder\Port\PartFact;
use CreativeBranding\SkateboardBuilder\Port\ProductMeta;
use CreativeBranding\SkateboardBuilder\Port\SpecIndex;
use CreativeBranding\SkateboardBuilder\Support\BrandTaxonomy;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\KitType;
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
		// "Not offered in the builder" is read from each part's meta and its product's: together, not one a part.
		$owned  = OwnedParts::of( $this->products, $all, $this->meta );
		$owners = array();
		foreach ( $all as $id => $part ) {
			$owners[ $id ] = $part->is_type( 'variation' ) ? $part->get_parent_id() : $id;
		}
		$brands = $this->brands( ...array_values( $owners ) );
		$specs  = array() === $all ? array() : $this->index->specsOf( ...array_keys( $all ) );
		$reads  = array();
		foreach ( $all as $id => $part ) {
			$reads[ $id ] = self::read( $part, $owned[ $id ][1], $brands[ $owners[ $id ] ] ?? '', isset( $specs[ $id ] ) ? $specs[ $id ]->toIndex() : array() );
		}
		return ShopFactRules::of( $ids, $reads, $now );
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
	 * What WooCommerce holds of a product or variation, for ShopFactRules (TEST-1, D-2141).
	 *
	 * @param WC_Product            $part    The product or variation.
	 * @param WC_Product|null       $product A variation's product, null for a product or where it has none.
	 * @param string                $brand   Its product's brand.
	 * @param array<string, string> $specs   Its specs, as the index holds them.
	 * @return array{variation: bool, parent: int, price: int, attributes: mixed, variable: bool, kit: bool, status: string, visibility: string, password: string, purchasable: bool, in_stock: bool, managing: bool, backorders: bool, quantity: mixed, owner: array{status: string, visibility: string, password: string}|null, available: \Closure(): bool, brand: string, specs: array<string, string>, rank: int|null}
	 */
	private static function read( WC_Product $part, ?WC_Product $product, string $brand, array $specs ): array {
		$price = self::minor( $part );
		return array(
			'variation'   => $part->is_type( 'variation' ),
			'parent'      => $part->get_parent_id(),
			'price'       => $price ?? 0,
			'attributes'  => $part->get_attributes(),
			'variable'    => $part->is_type( 'variable' ),
			'kit'         => KitType::is( $part ),
			'status'      => $part->get_status(),
			'visibility'  => $part->get_catalog_visibility(),
			'password'    => Cast::str( $part->get_post_password() ),
			// A price past what the plugin can add up is no part a build can price, so none is sold (ROT-D-6, D-4211).
			'purchasable' => null !== $price && $part->is_purchasable(),
			'in_stock'    => $part->is_in_stock(),
			'managing'    => $part->managing_stock(),
			'backorders'  => $part->backorders_allowed(),
			'quantity'    => $part->get_stock_quantity(),
			'owner'       => null === $product ? null : array(
				'status'     => $product->get_status(),
				'visibility' => $product->get_catalog_visibility(),
				'password'   => Cast::str( $product->get_post_password() ),
			),
			'available'   => static fn(): bool => self::available( $part, $product ?? $part ),
			'brand'       => $brand,
			'specs'       => $specs,
			// Its rank, kept with the rest so a warm answer loads no product for smart swaps (D-434); a variation
			// with none takes its product's, as its other Part specs do.
			'rank'        => PartMeta::rank( $part, $product ),
		);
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
		return false !== apply_filters( 'cbuild_part_available', ! PartMeta::keptOut( $part, $owner ), $part->get_id(), $part );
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
		$terms = wp_get_object_terms(
			array_values( array_unique( $ids ) ),
			BrandTaxonomy::NAME,
			array(
				'fields'  => 'all_with_object_id',
				'orderby' => 'name',
				'order'   => 'ASC',
			)
		);
		$read  = array();
		foreach ( is_array( $terms ) ? $terms : array() as $term ) {
			// The product's ID is a property WordPress adds to the term for this query alone.
			$read[] = array( Cast::int( get_object_vars( $term )['object_id'] ?? 0 ), $term->slug );
		}
		return ShopFactRules::brands( $read );
	}

	/**
	 * The price of one as the shop shows it, in the currency's minor units, or none where the shop's decimals or the
	 * price are past what the plugin can add up (the 1.14.0 rotation's ROT-D-6, D-4211).
	 *
	 * @param WC_Product $part The part.
	 */
	private static function minor( WC_Product $part ): ?int {
		try {
			return MinorUnits::from( Cast::float( wc_get_price_to_display( $part ) ), wc_get_price_decimals() );
		} catch ( InvalidMoney ) {
			return null;
		}
	}
}
