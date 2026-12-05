<?php
/**
 * The shop's mixed wheel packs, from WooCommerce.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\PartSlots;
use CreativeBranding\SkateboardBuilder\Port\WheelPacks;
use CreativeBranding\SkateboardBuilder\Support\PackMeta;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads and writes `_cbuild_pack` through WooCommerce's CRUD, and asks the kits which parts their wheels slot takes.
 * Each read is batched: the products a call names are loaded in one go, every pack is read a page at a time, and the
 * slots of every part are asked at once, so an import page of 100 rows of four wheels costs what one row does
 * (D-1901, D-2010).
 *
 * @since 1.8.0
 */
final class WooWheelPacks implements WheelPacks {

	/**
	 * The packs read a query at a time, as the Catalogue check pages the catalogue.
	 */
	private const int PAGE = 100;

	/**
	 * Constructor.
	 *
	 * @since 1.8.0
	 *
	 * @param Kits     $kits     The kits, for the slots that take each part.
	 * @param Products $products The products a call names, loaded in one go.
	 */
	public function __construct( private Kits $kits, private Products $products ) {}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.8.0
	 *
	 * @param int ...$parts Products' and variations' IDs.
	 * @return list<int>
	 */
	public function wheelParts( int ...$parts ): array {
		$published = self::published( ...$parts );
		if ( array() === $published ) {
			return array();
		}
		$kits = array_values( array_column( $this->kits->all(), 'kit' ) );
		// The shop's kits answer for every part at once; a kits that can't, a part at a time.
		$many  = self::many( $this->kits );
		$slots = null !== $many ? $many->slotsOfEach( $published, ...$kits ) : array_map( fn( int $part ): array => $this->kits->slotsOf( $part, ...$kits ), array_combine( $published, $published ) );
		return array_values( array_filter( $published, static fn( int $part ): bool => in_array( SlotKey::WHEELS, $slots[ $part ] ?? array(), true ) ) );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.8.0
	 *
	 * @param int ...$packs Products' IDs.
	 * @return array<int, array{wheels: list<int>, mixed: bool}>
	 */
	public function held( int ...$packs ): array {
		$loaded = array() === $packs ? array() : $this->products->load( ...$packs );
		$held   = array();
		foreach ( $packs as $id ) {
			$pack = isset( $loaded[ $id ] ) ? PackMeta::read( $loaded[ $id ]->get_meta( PackMeta::KEY, true ) ) : null;
			if ( null !== $pack && PackMeta::holds( $pack ) ) {
				$held[ $id ] = $pack;
			}
		}
		return $held;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.8.0
	 *
	 * @return array<int, array{wheels: list<int>, mixed: bool}>
	 */
	public function all(): array {
		$all  = array();
		$page = 0;
		do {
			$found = wc_get_products(
				array(
					'limit'        => self::PAGE,
					'page'         => ++$page,
					'status'       => array_values( array_diff( array_keys( get_post_stati() ), array( 'trash', 'auto-draft' ) ) ),
					'orderby'      => 'ID',
					'order'        => 'ASC',
					// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Once a Catalogue check run, for the few products that hold a pack.
					'meta_key'     => PackMeta::KEY,
					'meta_compare' => 'EXISTS',
				)
			);
			$found = is_array( $found ) ? $found : array();
			$full  = count( $found ) >= self::PAGE;
			foreach ( $found as $product ) {
				$pack = $product instanceof WC_Product ? PackMeta::read( $product->get_meta( PackMeta::KEY, true ) ) : null;
				if ( $product instanceof WC_Product && null !== $pack && PackMeta::holds( $pack ) ) {
					$all[ $product->get_id() ] = $pack;
				}
			}
		} while ( $full );
		return $all;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.8.0
	 *
	 * @param int       $pack   The product's ID.
	 * @param list<int> $wheels The wheels, in order.
	 * @param bool|null $ticked The tick, or null to keep it.
	 */
	public function write( int $pack, array $wheels, ?bool $ticked = null ): void {
		$product = wc_get_product( $pack );
		if ( ! $product instanceof WC_Product ) {
			return;
		}
		PackMeta::put( $product, $wheels, $ticked ?? PackMeta::read( $product->get_meta( PackMeta::KEY, true ) )['mixed'] );
		$product->save();
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.8.0
	 *
	 * @param int ...$parts Products' and variations' IDs.
	 * @return array<int, string>
	 */
	public function skus( int ...$parts ): array {
		$loaded = array() === $parts ? array() : $this->products->load( ...$parts );
		$skus   = array();
		foreach ( $parts as $id ) {
			if ( isset( $loaded[ $id ] ) ) {
				$skus[ $id ] = $loaded[ $id ]->get_sku( 'edit' );
			}
		}
		return $skus;
	}

	/**
	 * The kits as they answer for many parts at once, where they can.
	 *
	 * @param Kits $kits The kits.
	 */
	private static function many( Kits $kits ): ?PartSlots {
		return $kits instanceof PartSlots ? $kits : null;
	}

	/**
	 * Those of these products and variations that are published, a variation's product too, in the order asked: their
	 * posts read in one query, and the variations' products in one more.
	 *
	 * @param int ...$parts The products' and variations' IDs.
	 * @return list<int>
	 */
	private static function published( int ...$parts ): array {
		$parts = array_values( array_filter( $parts, static fn( int $part ): bool => $part > 0 ) );
		_prime_post_caches( $parts, false, false );
		$parents = array();
		foreach ( $parts as $part ) {
			if ( 'product_variation' === get_post_type( $part ) ) {
				$parents[] = (int) wp_get_post_parent_id( $part );
			}
		}
		_prime_post_caches( array_values( array_filter( $parents, static fn( int $owner ): bool => $owner > 0 ) ), false, false );
		return array_values(
			array_filter(
				$parts,
				static function ( int $part ): bool {
					$type = get_post_type( $part );
					if ( 'publish' !== get_post_status( $part ) || ! in_array( $type, array( 'product', 'product_variation' ), true ) ) {
						return false;
					}
					return 'product' === $type || 'publish' === get_post_status( (int) wp_get_post_parent_id( $part ) );
				}
			)
		);
	}
}
