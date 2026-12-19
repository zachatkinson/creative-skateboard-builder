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
use CreativeBranding\SkateboardBuilder\Support\KitType;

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
 * is `WooKitOffers`', which answers `Port\KitOffers` (the 1.8.0 release audit's COH-16, D-2051). From 1.10.0 which
 * slots take a part is `WooPartSlots`' and what is kept of the parts `WooKitCache`'s (the release audit's ALL-E4,
 * D-2982): this class reads the kits and passes the rest on, each in one line, since 1.9.0's container binds
 * `Kits`, `KitCache` and `PartSlots` to it (D-208).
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
	 * Which slots take a part (1.10.0, ALL-E4, D-2982), shared by this adapter's copies: it holds what each slot's
	 * sources find for the request.
	 *
	 * @var WooPartSlots
	 */
	private WooPartSlots $slots;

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
	 * The kits read while work is done together, by ID, and whether each is public, so a page of builds of one kit reads
	 * its documents once (D-3745); null outside it.
	 *
	 * @var array<int, array{Kit|null, bool}>|null
	 */
	private ?array $read = null;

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
		$this->slots  = new WooPartSlots( $products );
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
		return null === $this->read ? $this->kitNow( $id ) : $this->heldKit( $id )[0];
	}

	/**
	 * A kit and whether it is public, read once while work is done together.
	 *
	 * @param int $id The kit product's ID.
	 * @return array{Kit|null, bool}
	 */
	private function heldKit( int $id ): array {
		return $this->read[ $id ] ??= array( $this->kitNow( $id ), array() !== $this->publicOf( $id ) );
	}

	/**
	 * One kit, read now.
	 *
	 * @param int $id The kit product's ID.
	 */
	private function kitNow( int $id ): ?Kit {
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
		if ( null !== $this->read ) {
			return $this->offers->together( $work );
		}
		$this->read = array();
		try {
			return $this->offers->together( $work );
		} finally {
			$this->read = null;
		}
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
	 * What is kept of the kits' parts, with what this copy holds (`WooKitCache`; ALL-E4, D-2982).
	 */
	private function cache(): WooKitCache {
		return new WooKitCache( $this->offers, $this->kept, $this->prices, $this->clock, $this->all( ... ) );
	}

	/**
	 * Forget what is kept of these products, or of every product when none is named (`WooKitCache::forget()`).
	 *
	 * @since 0.4.0
	 *
	 * @param int ...$ids Products' and variations' IDs.
	 */
	public function forget( int ...$ids ): void {
		$this->cache()->forget( ...$ids );
	}

	/**
	 * Read these from the shop and keep their rows, in the price context of the request this runs in
	 * (`WooKitCache::warm()`).
	 *
	 * @since 0.6.0
	 *
	 * @param int ...$ids Products' and variations' IDs.
	 */
	public function warm( int ...$ids ): void {
		$this->cache()->warm( ...$ids );
	}

	/**
	 * Delete the rows of what moved in this request, in one go (`WooKitCache::settle()`).
	 *
	 * @since 0.4.0
	 * @api
	 */
	public function settle(): void {
		$this->cache()->settle();
	}

	/**
	 * A term was edited or deleted (`WooKitCache::termMoved()`).
	 *
	 * @since 0.4.0
	 *
	 * @param string $taxonomy The term's taxonomy.
	 */
	public function termMoved( string $taxonomy ): void {
		$this->cache()->termMoved( $taxonomy );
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
		return null === $this->read ? array() !== $this->publicOf( $kit ) : $this->heldKit( $kit )[1];
	}

	/**
	 * The keys of the slots, in these kits, whose sources take a product or variation (`WooPartSlots::slotsOf()`).
	 *
	 * @since 0.4.0
	 *
	 * @param int $product The product's or variation's ID.
	 * @param Kit ...$kits The kits.
	 * @return list<string>
	 */
	public function slotsOf( int $product, Kit ...$kits ): array {
		return $this->slots->slotsOf( $product, ...$kits );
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
		return $this->slots->slotsOfEach( $parts, ...$kits );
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
		return $this->slots->found( $sources );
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
		return $this->slots->takenBy( $product, ...$sources );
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
}
