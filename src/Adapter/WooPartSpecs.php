<?php
/**
 * What each product holds, from WooCommerce.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Spec\StoredSpecs;
use CreativeBranding\SkateboardBuilder\Port\PartSpecs;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\Options;
use WP_Query;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Products and variations through WooCommerce's CRUD. A write saves the product, which queues its index job as any
 * other save does (Hooks\IndexHooks).
 *
 * @since 0.3.0
 */
final class WooPartSpecs implements PartSpecs {

	/**
	 * The most products one query reads, and the SKUs it looks up: one fewer, so a page that fills has two products
	 * sharing a SKU, or more, and its SKUs are asked again one at a time.
	 */
	private const PAGE = 100;
	private const SKUS = self::PAGE - 1;

	/**
	 * Constructor.
	 *
	 * @since 0.3.0
	 *
	 * @param Products $products Loads a batch.
	 */
	public function __construct( private Products $products ) {}

	/**
	 * One page of every product and variation, by ID.
	 *
	 * @since 0.3.0
	 *
	 * @param int $page The page, from 1.
	 * @param int $size How many a page holds.
	 * @return list<int>
	 */
	public function page( int $page, int $size ): array {
		$found = wc_get_products(
			array(
				'type'    => array_merge( array_keys( wc_get_product_types() ), array( 'variation' ) ),
				'status'  => array_keys( get_post_stati() ),
				'limit'   => $size,
				'page'    => $page,
				'orderby' => 'ID',
				'order'   => 'ASC',
				'return'  => 'ids',
			)
		);
		return array_values( Cast::ints( $found ) );
	}

	/**
	 * What these products hold, by ID.
	 *
	 * @since 0.3.0
	 *
	 * @param int ...$ids Products' and variations' IDs.
	 * @return array<int, array{sku: string, name: string, fields: array<string, string>, table: int, size: string}>
	 */
	public function read( int ...$ids ): array {
		$held = array();
		foreach ( $this->products->load( ...$ids ) as $id => $product ) {
			$named       = StoredSpecs::named( $product->get_meta( Options::META_SPEC_TABLE, true ) );
			$held[ $id ] = array(
				'sku'    => $product->get_sku( 'edit' ),
				'name'   => $product->get_name(),
				'fields' => StoredSpecs::fields( $product->get_meta( Options::META_SPECS, true ) ),
				'table'  => $named['table'],
				'size'   => $named['size'],
			);
		}
		return $held;
	}

	/**
	 * The products with these SKUs, 99 SKUs a query (the 1.6.0 audit's S4-16), as
	 * `wc_get_product_id_by_sku()` finds each: a product or variation not in the bin, and WooCommerce's filter asked of
	 * the answer (D-1179).
	 *
	 * @since 0.3.0
	 *
	 * @param string ...$skus SKUs.
	 * @return array<string, int>
	 */
	public function bySku( string ...$skus ): array {
		$skus  = array_values( array_unique( array_filter( $skus, static fn( string $sku ): bool => '' !== $sku ) ) );
		$found = array();
		foreach ( array_chunk( $skus, self::SKUS ) as $chunk ) {
			$query = new WP_Query(
				array(
					'post_type'      => array( 'product', 'product_variation' ),
					'post_status'    => array_values( array_diff( array_keys( get_post_stati() ), array( 'trash' ) ) ),
					'posts_per_page' => self::PAGE,
					'orderby'        => 'ID',
					'order'          => 'ASC',
					'fields'         => 'ids',
					'no_found_rows'  => true,
					// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Once for an import's SKUs an admin sent, in place of one query a SKU.
					'meta_query'     => array(
						array(
							'key'     => '_sku',
							'value'   => $chunk,
							'compare' => 'IN',
						),
					),
				)
			);
			$posts  = array_values( Cast::ints( $query->posts ) );
			$full   = count( $posts ) >= self::PAGE;
			$loaded = $full ? array() : $this->products->load( ...$posts );
			ksort( $loaded );
			$ids = array();
			foreach ( $loaded as $id => $product ) {
				// Where two share a SKU, the lowest ID, as WooCommerce's own save refuses the second.
				$ids[ $product->get_sku( 'edit' ) ] ??= $id;
			}
			foreach ( $chunk as $sku ) {
				$id = $full ? wc_get_product_id_by_sku( $sku ) : Cast::int(
					apply_filters(
						// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own filter, asked as wc_get_product_id_by_sku() asks it.
						'woocommerce_get_product_id_by_sku',
						$ids[ $sku ] ?? 0,
						$sku
					)
				);
				if ( $id > 0 ) {
					$found[ $sku ] = $id;
				}
			}
		}
		return $found;
	}

	/**
	 * Store what a product holds.
	 *
	 * @since 0.3.0
	 *
	 * @param int                   $id     The product's or variation's ID.
	 * @param array<string, string> $fields Its own values.
	 * @param int                   $table  The spec table it names.
	 * @param string                $size   The size it names.
	 */
	public function write( int $id, array $fields, int $table, string $size ): void {
		$product = $this->products->load( $id )[ $id ] ?? null;
		if ( null === $product ) {
			return;
		}
		$kept = StoredSpecs::kept( $fields, $table, $size );
		foreach ( array(
			Options::META_SPECS      => $kept['fields'],
			Options::META_SPEC_TABLE => $kept['named'],
		) as $key => $value ) {
			if ( null === $value ) {
				$product->delete_meta_data( $key );
			} else {
				$product->update_meta_data( $key, $value );
			}
		}
		$product->save();
	}
}
