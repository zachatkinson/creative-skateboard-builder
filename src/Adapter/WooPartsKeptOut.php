<?php
/**
 * The parts the shop keeps out of the builder, from WooCommerce.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Port\AnyValues;
use CreativeBranding\SkateboardBuilder\Port\PartsKeptOut;
use CreativeBranding\SkateboardBuilder\Port\ProductMeta;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\Options;
use WC_Product;
use WC_Product_Variation;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads each part's box through WooCommerce's CRUD: the parts' posts, meta and terms read together, and their products'
 * together, however many parts there are (D-202, D-308, D-351).
 *
 * @since 1.2.0
 */
final class WooPartsKeptOut implements PartsKeptOut, AnyValues {

	/**
	 * Constructor.
	 *
	 * @since 1.2.0
	 *
	 * @param ProductMeta $meta Reads several products' meta in one query.
	 */
	public function __construct( private ProductMeta $meta ) {}

	/**
	 * Which of these parts the shop keeps out, and by whose box.
	 *
	 * @since 1.2.0
	 *
	 * @param int ...$parts Product or variation IDs.
	 * @return array<int, string>
	 */
	public function keptOut( int ...$parts ): array {
		$this->prime( $parts );
		$kept = array_map(
			static fn( array $found ): string => $found[1] ? self::PRODUCT : self::OWN,
			OwnOrParent::of(
				$parts,
				static function ( int $part ): ?array {
					$product = wc_get_product( $part );
					return $product instanceof WC_Product ? array( (int) PartMeta::notOffered( $product ), $product->is_type( 'variation' ) ? $product->get_parent_id() : 0 ) : null;
				},
				fn( array $parents ) => $this->prime( $parents ),
				static function ( int $owner ): int {
					$product = wc_get_product( $owner );
					return (int) ( $product instanceof WC_Product && PartMeta::notOffered( $product ) );
				}
			)
		);
		ksort( $kept );
		return $kept;
	}

	/**
	 * The attributes each of these variations takes any value of, by their labels as the shop shows them (D-2377). A
	 * product, or a variation with a value of its own for each, is not said.
	 *
	 * @since 1.9.0
	 *
	 * @param int ...$parts Product or variation IDs.
	 * @return array<int, list<string>>
	 */
	public function takingAny( int ...$parts ): array {
		$this->prime( $parts );
		$any = array();
		foreach ( $parts as $part ) {
			$variation = wc_get_product( $part );
			if ( ! $variation instanceof WC_Product_Variation ) {
				continue;
			}
			$names = array();
			foreach ( Cast::map( $variation->get_attributes() ) as $name => $value ) {
				if ( '' === $value ) {
					$names[] = wc_attribute_label( (string) $name, $variation );
				}
			}
			if ( array() !== $names ) {
				$any[ $part ] = $names;
			}
		}
		return $any;
	}

	/**
	 * Offers these parts in the builder again, through WooCommerce's CRUD.
	 *
	 * @since 1.5.0
	 *
	 * @param int ...$parts Product or variation IDs.
	 * @return list<int>
	 */
	public function offer( int ...$parts ): array {
		$kept  = $this->keptOut( ...$parts );
		$boxes = KeptOutBoxes::of(
			$kept,
			static function ( int $part ): int {
				$product = wc_get_product( $part );
				return $product instanceof WC_Product ? $product->get_parent_id() : 0;
			}
		);
		foreach ( $boxes as $id ) {
			$box = wc_get_product( $id );
			if ( $box instanceof WC_Product ) {
				$box->delete_meta_data( Options::META_NOT_OFFERED );
				$box->save();
				/** This action is documented in src/Hooks/CardHooks.php */
				do_action( 'cbuild_parts_changed', array( $id ) );
			}
		}
		// A variation whose own box and its product's were both ticked is still kept out by its product's.
		$still = $this->keptOut( ...array_keys( $kept ) );
		return array_values( array_diff( array_keys( $kept ), array_keys( $still ) ) );
	}

	/**
	 * Read products' meta into WooCommerce's cache, and their posts, meta and terms into WordPress's, where they are
	 * not there yet: a few queries for them all, not two for each, as the layer images are read (D-308).
	 *
	 * @param array<int> $ids Product or variation IDs.
	 */
	private function prime( array $ids ): void {
		$this->meta->prime( ...$ids );
		$cold = array_values( array_filter( array_unique( $ids ), static fn( int $id ): bool => false === wp_cache_get( $id, 'post_meta' ) ) );
		if ( count( $cold ) > 1 ) {
			_prime_post_caches( $cold, true, true );
		}
	}
}
