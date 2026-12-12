<?php
/**
 * Which of the kits' slots take a part.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotSources;
use CreativeBranding\SkateboardBuilder\Support\Cast;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Which slots take a product or variation, and which products a slot's sources find, asked the other way round from
 * a step: of a part, not of a slot. It reads the part through WooCommerce's CRUD and the finds through
 * `WooSourceFinds`, once a request for each narrowing. It was a third of `WooKits`, beside reading the kits and
 * what is kept of their parts (the 1.10.0 audit's ALL-E4, D-2982, as D-2051 did for the offers). `WooKits` still
 * answers `Port\Kits` and `Port\PartSlots`, as 1.9.0's container binds them (D-208), and passes each of these on.
 *
 * @since 1.10.0
 */
final class WooPartSlots {

	/**
	 * The products each slot's sources find, read once a request by slotsOf(), by the sources and the terms' last change.
	 *
	 * @var array<string, list<int>>
	 */
	private array $finds = array();

	/**
	 * The attribute values each slot's sources ask for, by slug, read once a request beside `$finds` (C-65).
	 *
	 * @var array<string, array<string, list<string>>>
	 */
	private array $slugged = array();

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param Products $products Loads products in batches.
	 */
	public function __construct( private Products $products ) {}

	/**
	 * The keys of the slots, in these kits, whose sources take a product or variation: named by a slot, or among the
	 * products the slot's categories, brands and attributes find, up to MAX_PARTS, as a step finds them (S4-5).
	 *
	 * @since 1.10.0
	 *
	 * @param int $product The product's or variation's ID.
	 * @param Kit ...$kits The kits.
	 * @return list<string>
	 */
	public function slotsOf( int $product, Kit ...$kits ): array {
		$part = array() === $kits ? null : ( $this->products->load( $product )[ $product ] ?? null );
		return null === $part ? array() : $this->slotsTaking( $product, $part, $kits );
	}

	/**
	 * The same for several parts, their products loaded together (`Port\PartSlots::slotsOfEach()`).
	 *
	 * @since 1.10.0
	 *
	 * @param array<int> $parts   Products' and variations' IDs.
	 * @param Kit        ...$kits The kits.
	 * @return array<int, list<string>>
	 */
	public function slotsOfEach( array $parts, Kit ...$kits ): array {
		$loaded = array() === $kits ? array() : $this->products->load( ...$parts );
		$slots  = array();
		foreach ( $parts as $product ) {
			$part              = $loaded[ $product ] ?? null;
			$slots[ $product ] = null === $part ? array() : $this->slotsTaking( $product, $part, $kits );
		}
		return $slots;
	}

	/**
	 * Every product and variation a slot's sources find or name (`Port\PartSlots::found()`).
	 *
	 * @since 1.10.0
	 *
	 * @param SlotSources $sources A slot's sources.
	 * @return list<int>
	 */
	public function found( SlotSources $sources ): array {
		$found = array_values( array_unique( array( ...WooSourceFinds::found( $sources ), ...$sources->products ) ) );
		if ( array() === $found ) {
			return array();
		}
		// A variable product stands for its variations, which are the parts: their IDs in one query, no post loaded.
		$variations = ( new \WP_Query(
			array(
				'post_type'       => 'product_variation',
				'post_parent__in' => $found,
				'post_status'     => 'any',
				'fields'          => 'ids',
				'posts_per_page'  => WooKits::MAX_PARTS * 10, // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_posts_per_page -- IDs alone, bounded by what the slot's sources find.
				'orderby'         => 'ID',
				'order'           => 'ASC',
				'no_found_rows'   => true,
			)
		) )->posts;
		return array_values( array_unique( array( ...$found, ...array_map( Cast::int( ... ), is_array( $variations ) ? $variations : array() ) ) ) );
	}

	/**
	 * Whether each of these sources takes a part (`Port\PartSlots::takenBy()`).
	 *
	 * @since 1.10.0
	 *
	 * @param int         $product    The product's or variation's ID.
	 * @param SlotSources ...$sources The slots' sources.
	 * @return list<bool>
	 */
	public function takenBy( int $product, SlotSources ...$sources ): array {
		$part = array() === $sources ? null : ( $this->products->load( $product )[ $product ] ?? null );
		if ( null === $part ) {
			return array_fill( 0, count( $sources ), false );
		}
		[ $owner, $own ] = self::owned( $product, $part );
		$taken           = array();
		foreach ( $sources as $one ) {
			$taken[] = $this->takes( $one, $product, $owner, $own );
		}
		return $taken;
	}

	/**
	 * The product whose terms a loaded product or variation is found by, and a variation's own attribute values.
	 *
	 * @param int         $product The product's or variation's ID.
	 * @param \WC_Product $part    It, loaded.
	 * @return array{int, array<string, string>}
	 */
	private static function owned( int $product, \WC_Product $part ): array {
		$variation = $part->is_type( 'variation' );
		return array( $variation ? $part->get_parent_id() : $product, $variation ? array_map( Cast::str( ... ), Cast::map( $part->get_attributes() ) ) : array() );
	}

	/**
	 * The keys of the slots, in these kits, that take a loaded product or variation.
	 *
	 * @param int         $product The product's or variation's ID.
	 * @param \WC_Product $part    It, loaded.
	 * @param array<Kit>  $kits    The kits.
	 * @return list<string>
	 */
	private function slotsTaking( int $product, \WC_Product $part, array $kits ): array {
		[ $owner, $own ] = self::owned( $product, $part );
		$keys            = array();
		foreach ( $kits as $kit ) {
			foreach ( $kit->slots->all() as $slot ) {
				if ( $this->takes( $slot->sources, $product, $owner, $own ) ) {
					$keys[ $slot->key ] = $slot->key;
				}
			}
		}
		return array_values( $keys );
	}

	/**
	 * Whether a slot's sources take a part. What the sources find and the values they ask for are read once a request
	 * for each narrowing.
	 *
	 * @param SlotSources           $sources Where the slot's parts come from.
	 * @param int                   $product The part's ID.
	 * @param int                   $owner   Its product's ID: its own, or a variation's parent's.
	 * @param array<string, string> $own     A variation's own attribute values, by taxonomy.
	 */
	private function takes( SlotSources $sources, int $product, int $owner, array $own ): bool {
		$narrowing                 = WooSourceFinds::narrowing( $sources );
		$finds                     = wp_cache_get_last_changed( 'terms' ) . (string) wp_json_encode( $narrowing );
		$this->finds[ $finds ]   ??= array() === $narrowing ? array() : WooSourceFinds::found( $sources );
		$this->slugged[ $finds ] ??= array() === $narrowing ? array() : WooSlotParts::slugged( $sources->attributes );
		return WooSlotParts::takes( $sources, $product, $owner, $own, $this->finds[ $finds ], $this->slugged[ $finds ] );
	}
}
