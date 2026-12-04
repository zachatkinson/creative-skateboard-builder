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
use CreativeBranding\SkateboardBuilder\Port\WheelPacks;
use CreativeBranding\SkateboardBuilder\Support\PackMeta;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads and writes `_cbuild_pack` through WooCommerce's CRUD, and asks the kits which parts their wheels slot takes,
 * a part at a time (D-1901).
 *
 * @since 1.8.0
 */
final class WooWheelPacks implements WheelPacks {

	/**
	 * Constructor.
	 *
	 * @since 1.8.0
	 *
	 * @param Kits $kits The kits, for the slots that take each part.
	 */
	public function __construct( private Kits $kits ) {}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.8.0
	 *
	 * @param int ...$parts Products' and variations' IDs.
	 * @return list<int>
	 */
	public function wheelParts( int ...$parts ): array {
		$published = array_values( array_filter( $parts, self::published( ... ) ) );
		if ( array() === $published ) {
			return array();
		}
		$kits  = array_values( array_column( $this->kits->all(), 'kit' ) );
		$slots = array();
		// A pack lists four wheels, and the Catalogue check asks of the few packs' wheels: a part at a time.
		foreach ( $published as $part ) {
			$slots[ $part ] = $this->kits->slotsOf( $part, ...$kits );
		}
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
		$held = array();
		foreach ( $packs as $id ) {
			$product = wc_get_product( $id );
			$pack    = $product instanceof WC_Product ? PackMeta::read( $product->get_meta( PackMeta::KEY, true ) ) : null;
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
	 * @return array<int, array{wheels: list<int>, mixed: bool, gallery: int}>
	 */
	public function all(): array {
		$ids = wc_get_products(
			array(
				'limit'        => -1,
				'status'       => array_values( array_diff( array_keys( get_post_stati() ), array( 'trash', 'auto-draft' ) ) ),
				'return'       => 'ids',
				'orderby'      => 'ID',
				'order'        => 'ASC',
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Once a Catalogue check run, for the few products that hold a pack.
				'meta_key'     => PackMeta::KEY,
				'meta_compare' => 'EXISTS',
			)
		);
		$all = array();
		foreach ( is_array( $ids ) ? $ids : array() as $id ) {
			$product = is_int( $id ) ? wc_get_product( $id ) : null;
			if ( ! $product instanceof WC_Product ) {
				continue;
			}
			$pack = PackMeta::read( $product->get_meta( PackMeta::KEY, true ) );
			if ( PackMeta::holds( $pack ) ) {
				$all[ $product->get_id() ] = $pack + array( 'gallery' => count( $product->get_gallery_image_ids( 'edit' ) ) );
			}
		}
		return $all;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.8.0
	 *
	 * @param int       $pack   The product's ID.
	 * @param list<int> $wheels The wheels, in order.
	 */
	public function write( int $pack, array $wheels ): void {
		$product = wc_get_product( $pack );
		if ( ! $product instanceof WC_Product ) {
			return;
		}
		PackMeta::put( $product, $wheels, PackMeta::read( $product->get_meta( PackMeta::KEY, true ) )['mixed'] );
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
	public function named( int ...$parts ): array {
		$named = array();
		foreach ( $parts as $id ) {
			$product = wc_get_product( $id );
			if ( $product instanceof WC_Product ) {
				$sku          = $product->get_sku( 'edit' );
				$named[ $id ] = '' === $sku ? self::BY_ID . $id : $sku;
			}
		}
		return $named;
	}

	/**
	 * Whether a product or variation is published, and a variation's product too.
	 *
	 * @param int $part The product's or variation's ID.
	 */
	private static function published( int $part ): bool {
		$product = wc_get_product( $part );
		if ( ! $product instanceof WC_Product || 'publish' !== $product->get_status( 'edit' ) ) {
			return false;
		}
		return ! $product->is_type( 'variation' ) || 'publish' === get_post_status( $product->get_parent_id() );
	}
}
