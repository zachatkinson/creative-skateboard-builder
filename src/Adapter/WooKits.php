<?php
/**
 * The shop's kits, from WooCommerce.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Slot;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotSources;
use CreativeBranding\SkateboardBuilder\Port\Clock;
use CreativeBranding\SkateboardBuilder\Port\DocumentSchemas;
use CreativeBranding\SkateboardBuilder\Port\KitCache;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\PartFacts;
use CreativeBranding\SkateboardBuilder\Port\PartRows;
use CreativeBranding\SkateboardBuilder\Port\PartSlots;
use CreativeBranding\SkateboardBuilder\Port\PriceContext;
use CreativeBranding\SkateboardBuilder\Port\ProductMeta;
use CreativeBranding\SkateboardBuilder\Port\Queue;
use CreativeBranding\SkateboardBuilder\Port\SpecIndex;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\KitType;
use CreativeBranding\SkateboardBuilder\Support\PartTerms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Kits are products of the kit type (D-099), read through WooCommerce's CRUD. A slot's sources become parts as
 * D-101 sets out:
 *
 * - categories, brands and attribute values each narrow: a product is found when it is in one of the categories,
 *   and of one of the brands, and has one of the values of each attribute, for whichever of the three are given;
 * - a named product is added to those, whatever it is in;
 * - a variable product stands for its variations, and a variation that sets an attribute to one value is held to
 *   that value;
 * - a part is only what a shopper could be shown and could buy: published, not hidden from the catalogue, without
 *   a password, with a price, and no kit. Who is asking changes nothing. A part that is sold out is still a part.
 *
 * It answers the `Kits` port: `WooKitReading` reads a kit, `WooSourceFinds` finds a slot's products, `WooSlotParts`
 * makes them parts, `WooShopFacts` reads the shop and `KeptPartFacts` keeps the rows (D-1116). What the slots offer
 * is `WooKitOffers`', which answers `Port\KitOffers` (the 1.8.0 release audit's COH-16, D-2051).
 *
 * @since 0.4.0
 */
final class WooKits implements Kits, KitCache, PartSlots {

	/**
	 * The most kits a shop's list holds.
	 *
	 * @since 0.4.0
	 */
	public const int MAX_KITS = 200;

	/**
	 * The most products a slot's categories, brands and attributes find, and the most parts a slot holds.
	 *
	 * @since 0.4.0
	 */
	public const int MAX_PARTS = 2000;

	/**
	 * The parts' rows, kept between requests.
	 *
	 * @var KeptPartFacts
	 */
	private KeptPartFacts $kept;

	/**
	 * What the kits' slots offer (COH-16, D-2051), made again by each copy, as it reads with the copy's meta and prices.
	 *
	 * @var WooKitOffers
	 */
	private WooKitOffers $offers;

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
	 * Reads several products' meta in one query, for "Not offered in the builder" (1.2.0); null in a container of 1.1.0.
	 *
	 * @var ProductMeta|null
	 */
	private ?ProductMeta $meta = null;

	/**
	 * What a price depends on beside the part, which the slots' parts and the rows are kept for.
	 *
	 * @var PriceContext
	 */
	private PriceContext $prices;

	/**
	 * Constructor.
	 *
	 * @since 0.4.0
	 *
	 * @param Products        $products Loads products in batches.
	 * @param DocumentSchemas $schemas  The documents' schemas.
	 * @param SpecIndex       $index    The parts' specs.
	 * @param PartFacts       $facts    What is kept of each part.
	 * @param Clock           $clock    The time.
	 */
	public function __construct( private Products $products, private DocumentSchemas $schemas, private SpecIndex $index, PartFacts $facts, private Clock $clock ) {
		$this->kept   = new KeptPartFacts( $facts, $clock, $facts instanceof PartRows ? $facts : null );
		$this->prices = new WooPriceContext();
		$this->offers = $this->offering();
	}

	/**
	 * What reads the slots' parts, with this copy's meta and prices.
	 */
	private function offering(): WooKitOffers {
		return new WooKitOffers( $this->products, $this->schemas, $this->index, $this->kept, $this->clock, $this->prices, $this->meta );
	}

	/**
	 * A copy that reads the parts' and their products' meta together, so the box each has asks no query a part
	 * (#116, D-351). Called only from the container's additions (D-208).
	 *
	 * @since 1.2.0
	 *
	 * @param ProductMeta $meta Reads several products' meta in one query.
	 */
	public function withMeta( ProductMeta $meta ): self {
		$copy         = clone $this;
		$copy->meta   = $meta;
		$copy->offers = $copy->offering();
		return $copy;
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
		$copy->offers = $copy->offering();
		return $copy;
	}

	/**
	 * A copy whose term edits queue the refill of the rows they age (PERF-1, D-1773). Called only from the container's
	 * additions (D-208).
	 *
	 * @since 1.7.0
	 *
	 * @param Queue $queue The queue.
	 */
	public function withQueue( Queue $queue ): self {
		$copy         = clone $this;
		$copy->kept   = $this->kept->withQueue( $queue );
		$copy->offers = $copy->offering();
		return $copy;
	}

	/**
	 * Every kit whose documents read, by the kit product's ID.
	 *
	 * @since 0.4.0
	 *
	 * @return array<int, array{name: string, kit: Kit}>
	 */
	public function all(): array {
		$kits = array();
		foreach ( $this->products->load( ...$this->ids() ) as $id => $product ) {
			$kit = WooKitReading::of( $product, $this->schemas );
			if ( null !== $kit ) {
				$kits[ $id ] = array(
					'name' => $product->get_name(),
					'kit'  => $kit,
				);
			}
		}
		ksort( $kits );
		return $kits;
	}

	/**
	 * One kit, or null when the product is no kit or its documents do not read.
	 *
	 * @since 0.4.0
	 *
	 * @param int $id The kit product's ID.
	 */
	public function kit( int $id ): ?Kit {
		$product = $this->products->load( $id )[ $id ] ?? null;
		return null === $product ? null : WooKitReading::of( $product, $this->schemas );
	}

	/**
	 * Every kit product's ID: all but those in the bin and those WordPress made and nobody saved.
	 *
	 * @since 0.4.0
	 *
	 * @return list<int>
	 */
	public function ids(): array {
		return WooKitMeta::live();
	}

	/**
	 * The parts that can fill one of a kit's slots, read now: `WooKitOffers` finds them (COH-16, D-2051).
	 *
	 * @since 0.4.0
	 *
	 * @param int    $kit  The kit product's ID.
	 * @param string $slot The slot's key.
	 * @return list<Part>
	 */
	public function candidates( int $kit, string $slot ): array {
		return $this->offers->candidates( $kit, $slot );
	}

	/**
	 * The parts these sources find, read from the shop now: `WooKitOffers` finds them.
	 *
	 * @since 0.4.0
	 *
	 * @param SlotSources $sources A slot's sources.
	 * @return list<Part>
	 */
	public function parts( SlotSources $sources ): array {
		return $this->offers->parts( $sources );
	}

	/**
	 * A slot's parts, from the parts table (D-116): `WooKitOffers` finds them.
	 *
	 * @since 0.4.0
	 *
	 * @param int  $kit  The kit product's ID.
	 * @param Slot $slot One of its slots.
	 * @return list<Part>
	 */
	public function offered( int $kit, Slot $slot ): array {
		return $this->offers->offered( $kit, $slot );
	}

	/**
	 * Do a piece of work that reads many builds, holding each slot's offered parts for its length.
	 *
	 * @since 0.8.0
	 *
	 * @template T
	 * @param \Closure(): T $work The work.
	 * @return T
	 */
	public function together( \Closure $work ): mixed {
		return $this->offers->together( $work );
	}

	/**
	 * A build's parts as the shop has them now (issue #26): `WooKitOffers` reads them.
	 *
	 * @since 0.5.0
	 *
	 * @param array<int|string, array{Slot, int}> $asked By any key: one of a kit's slots, and a product's or
	 *                                               variation's ID.
	 * @return array<int|string, Part> By the same keys.
	 */
	public function picked( array $asked ): array {
		return $this->offers->picked( $asked );
	}

	/**
	 * Forget what is kept of these products, or of every product when none is named.
	 *
	 * @since 0.4.0
	 *
	 * @param int ...$ids Products' and variations' IDs.
	 */
	public function forget( int ...$ids ): void {
		$this->offers->drop();
		// The kept rows ask to be settled when the request ends (C-68).
		$this->kept->forget( ...$ids );
	}

	/**
	 * Read these from the shop and keep their rows, in the price context of the request this runs in: a background
	 * job's, which has no shopper, so the shop's own language and the prices a visitor nothing is known of is shown
	 * (issue #28). A row is a product's, with its variations', so a variation stands for its parent. Only what
	 * some kit's slot could offer is read. What moved in this request is deleted first, for every context, so the
	 * rows written here are not deleted with it when the request ends.
	 *
	 * @since 0.6.0
	 *
	 * @param int ...$ids Products' and variations' IDs.
	 */
	public function warm( int ...$ids ): void {
		// The parts' posts read together, not a query a part as each one's parent is asked (the 1.9.0 audit's ALL-E4).
		_prime_post_caches( array_values( array_unique( $ids ) ), false, false );
		$owners = array();
		foreach ( $ids as $id ) {
			$parent                                = Cast::int( wp_get_post_parent_id( $id ) );
			$owners[ $parent > 0 ? $parent : $id ] = true;
		}
		$wanted = array();
		foreach ( $this->all() as $read ) {
			foreach ( $read['kit']->slots->all() as $slot ) {
				foreach ( array( ...WooSourceFinds::found( $slot->sources ), ...$slot->sources->products ) as $id ) {
					if ( isset( $owners[ $id ] ) ) {
						$wanted[ $id ] = $id;
					}
				}
			}
		}
		if ( array() === $wanted ) {
			return;
		}
		$wanted = array_values( $wanted );
		$this->kept->keep( $this->prices->key(), $wanted, $this->offers->says( $this->clock->now()->getTimestamp(), ...$wanted ) );
	}

	/**
	 * Delete the rows of what moved in this request, in one go: a product's save tells of the same product a dozen
	 * times over, once for each taxonomy it sets, and a row is deleted once. The kept rows run it themselves when the
	 * request ends, and before this request reads a row (C-68); this is for a caller that must see them settled
	 * sooner, as the tests of a save's request do.
	 *
	 * @since 0.4.0
	 * @api
	 */
	public function settle(): void {
		$this->kept->settle();
	}

	/**
	 * A term was edited or deleted. A brand's slug is in each row and a variation's attribute values are too, in any
	 * price context: every row is aged, keeping its look and card, read again by the next request that needs it and by
	 * a background refill (PERF-1, D-1773), not deleted. Which products a category holds is asked of the shop each
	 * time, and needs nothing forgotten.
	 *
	 * @since 0.4.0
	 *
	 * @param string $taxonomy The term's taxonomy.
	 */
	public function termMoved( string $taxonomy ): void {
		if ( PartTerms::inRows( $taxonomy ) ) {
			$this->offers->drop();
			$this->kept->ageAll();
		}
	}

	/**
	 * Whether a visitor may see this kit: it is a kit, published, and has no password.
	 *
	 * @since 0.4.0
	 *
	 * @param int $kit A product's ID.
	 */
	public function isPublic( int $kit ): bool {
		// One rule for one kit and for many (the 1.8.0 release audit's COH-10, D-2053).
		return array() !== $this->publicOf( $kit );
	}

	/**
	 * The keys of the slots, in these kits, whose sources take a product or variation: named by a slot, or among the
	 * products the slot's categories, brands and attributes find, up to MAX_PARTS, as a step finds them (S4-5).
	 *
	 * @since 0.4.0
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
	 * {@inheritDoc}
	 *
	 * @since 1.7.0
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
	 * {@inheritDoc}
	 *
	 * @since 1.7.0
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
				'posts_per_page'  => self::MAX_PARTS * 10, // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_posts_per_page -- IDs alone, bounded by what the slot's sources find.
				'orderby'         => 'ID',
				'order'           => 'ASC',
				'no_found_rows'   => true,
			)
		) )->posts;
		return array_values( array_unique( array( ...$found, ...array_map( Cast::int( ... ), is_array( $variations ) ? $variations : array() ) ) ) );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.7.0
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
	 * {@inheritDoc}
	 *
	 * @since 1.7.0
	 *
	 * @param int ...$kits Kit products' IDs.
	 * @return list<int>
	 */
	public function publicOf( int ...$kits ): array {
		$public = array();
		foreach ( $this->products->load( ...$kits ) as $id => $product ) {
			if ( KitType::is( $product ) && 'publish' === $product->get_status() && '' === $product->get_post_password() ) {
				$public[] = $id;
			}
		}
		return $public;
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
