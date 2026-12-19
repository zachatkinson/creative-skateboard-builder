<?php
/**
 * What the kits' slots offer, from the shop.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Slot;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotSources;
use CreativeBranding\SkateboardBuilder\Port\Clock;
use CreativeBranding\SkateboardBuilder\Port\DocumentSchemas;
use CreativeBranding\SkateboardBuilder\Port\KitOffers;
use CreativeBranding\SkateboardBuilder\Port\PartFact;
use CreativeBranding\SkateboardBuilder\Port\PriceContext;
use CreativeBranding\SkateboardBuilder\Port\ProductMeta;
use CreativeBranding\SkateboardBuilder\Port\SpecIndex;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The parts a kit's slots offer, as D-101 finds them (see `WooKits`): read from the shop now for the owner's screens,
 * from the kept rows for a shopper's (D-116), and held while work reads many builds together. `WooKits` answers the
 * kits and their cache and asks this for the offers (the 1.8.0 release audit's COH-16, D-2051).
 *
 * @since 1.8.0
 */
final class WooKitOffers implements KitOffers {

	/**
	 * Each slot's offered parts while work is done together, by kit, slot and price context; null outside it.
	 *
	 * @var array<int, array<string, array<string, list<Part>>>>|null
	 */
	private ?array $held = null;

	/**
	 * Each of a kit's stored slots' sources and offered parts, read together while work is done together, by kit and
	 * price context, so a build's slots read their kept parts in one query, not one a slot (the 1.10.0 audit's
	 * PERF-6); null outside it.
	 *
	 * @var array<int, array<string, array<string, array{SlotSources, list<Part>}>>>|null
	 */
	private ?array $batch = null;

	/**
	 * What the shop said of each part a build asked for while work is done together, by ID, so a page of builds that
	 * share their parts reads each part once (D-3745); null outside it.
	 *
	 * @var array<int, PartFact>|null
	 */
	private ?array $said = null;

	/**
	 * Constructor.
	 *
	 * @since 1.8.0
	 *
	 * @param Products         $products Loads products in batches.
	 * @param DocumentSchemas  $schemas  The documents' schemas.
	 * @param SpecIndex        $index    The parts' specs.
	 * @param KeptPartFacts    $kept     The parts' rows, kept between requests.
	 * @param Clock            $clock    The time.
	 * @param PriceContext     $prices   What a price depends on beside the part.
	 * @param ProductMeta|null $meta     Reads several products' meta in one query, where the container gives it.
	 */
	public function __construct( private Products $products, private DocumentSchemas $schemas, private SpecIndex $index, private KeptPartFacts $kept, private Clock $clock, private PriceContext $prices, private ?ProductMeta $meta ) {}

	/**
	 * What the shop says now of these products and their variations, by ID.
	 *
	 * @since 1.8.0
	 *
	 * @param int $now    The time, a UTC timestamp.
	 * @param int ...$ids Products' and variations' IDs.
	 * @return array<int, PartFact>
	 */
	public function says( int $now, int ...$ids ): array {
		return ( new WooShopFacts( $this->products, $this->index, $this->meta ) )->of( $now, ...$ids );
	}

	/**
	 * Let go of the parts held for work done together, as what is kept of them moved; nothing outside such work.
	 *
	 * @since 1.8.0
	 */
	public function drop(): void {
		if ( null !== $this->held ) {
			$this->held  = array();
			$this->batch = array();
			$this->said  = array();
		}
	}

	/**
	 * The parts that can fill one of a kit's slots.
	 *
	 * @since 1.8.0
	 *
	 * @param int    $kit  The kit product's ID.
	 * @param string $slot The slot's key.
	 * @return list<Part>
	 */
	public function candidates( int $kit, string $slot ): array {
		$product = $this->products->load( $kit )[ $kit ] ?? null;
		$sources = null === $product ? null : WooKitReading::of( $product, $this->schemas )?->slots->get( $slot )?->sources;
		return null === $sources ? array() : $this->parts( $sources );
	}

	/**
	 * The parts these sources find, read from the shop now: every product loaded. For the owner's own screens and
	 * checks, which must show what is there.
	 *
	 * @since 1.8.0
	 *
	 * @param SlotSources $sources A slot's sources.
	 * @return list<Part>
	 */
	public function parts( SlotSources $sources ): array {
		$found = WooSourceFinds::found( $sources );
		return WooSlotParts::of( $sources, $found, $this->says( $this->clock->now()->getTimestamp(), ...$found, ...$sources->products ) );
	}

	/**
	 * A slot's parts, from the parts table (D-116): a product is loaded only when the table holds
	 * no row for it in this visitor's price context, or the row is past its hour. Which products the sources find
	 * is asked of the shop each time, in a query that loads none.
	 *
	 * @since 1.8.0
	 *
	 * @param int  $kit  The kit product's ID.
	 * @param Slot $slot One of its slots.
	 * @return list<Part>
	 */
	public function offered( int $kit, Slot $slot ): array {
		if ( null !== $this->held ) {
			$price = $this->prices->key();
			if ( ! isset( $this->held[ $kit ][ $slot->key ][ $price ] ) ) {
				$this->batch[ $kit ][ $price ] ??= $this->kitNow( $kit );
				// The kit's stored slot, read with the others; a slot whose sources are not the stored ones, as a draft's,
				// is read alone.
				$this->held[ $kit ][ $slot->key ][ $price ] = KitSlotOffers::taken( $this->batch[ $kit ][ $price ][ $slot->key ] ?? null, $slot, fn(): array => $this->offeredNow( $slot ) );
			}
			return $this->held[ $kit ][ $slot->key ][ $price ];
		}
		return $this->offeredNow( $slot );
	}

	/**
	 * Do a piece of work that reads many builds, holding each slot's offered parts for its length.
	 *
	 * @since 1.8.0
	 *
	 * @template T
	 * @param \Closure(): T $work The work.
	 * @return T
	 */
	public function together( \Closure $work ): mixed {
		if ( null !== $this->held ) {
			return $work();
		}
		$this->held  = array();
		$this->batch = array();
		$this->said  = array();
		try {
			return $work();
		} finally {
			$this->held  = null;
			$this->batch = null;
			$this->said  = null;
		}
	}

	/**
	 * Each of a stored kit's slots' sources and parts, read now, the kept parts of them all in one read (PERF-6): the
	 * kit read through WooCommerce, what `KitSlotOffers` reads of it.
	 *
	 * @param int $kit The kit product's ID.
	 * @return array<string, array{SlotSources, list<Part>}>
	 */
	private function kitNow( int $kit ): array {
		$product = $this->products->load( $kit )[ $kit ] ?? null;
		$slots   = null === $product ? null : WooKitReading::of( $product, $this->schemas )?->slots->all();
		$now     = $this->clock->now()->getTimestamp();
		return null === $slots ? array() : ( new KitSlotOffers( $this->kept, $this->clock, $this->prices, fn( array $missing ): array => $this->says( $now, ...$missing ) ) )->of( $slots );
	}

	/**
	 * A slot's parts, read now: what offered() gives outside work done together.
	 *
	 * @param Slot $slot One of a kit's slots.
	 * @return list<Part>
	 */
	private function offeredNow( Slot $slot ): array {
		$sources = $slot->sources;
		$found   = WooSourceFinds::found( $sources );
		$ids     = array_unique( array( ...$found, ...$sources->products ) );
		if ( array() === $ids ) {
			return array();
		}
		$now  = $this->clock->now()->getTimestamp();
		$kept = $this->kept->fresh( $this->prices->key(), $now, $ids, fn( array $missing ): array => $this->says( $now, ...$missing ) );
		return WooSlotParts::of( $sources, $found, $kept );
	}

	/**
	 * A build's parts as the shop has them now, read from WooCommerce and not from what is kept (issue #26), in
	 * one reading of the shop for them all (D-134).
	 *
	 * @since 1.8.0
	 *
	 * @param array<int|string, array{Slot, int}> $asked By any key: one of a kit's slots, and a product's or
	 *                                               variation's ID.
	 * @return array<int|string, Part> By the same keys; a key is left out when the ID is not one of its slot's parts.
	 */
	public function picked( array $asked ): array {
		return AskedParts::of( $asked, fn( array $ids ): array => $this->saidOf( $ids ) );
	}

	/**
	 * What the shop says of these IDs now: read once each while work is done together, every time outside it.
	 *
	 * @param list<int> $ids Products' and variations' IDs.
	 * @return array<int, PartFact> By ID.
	 */
	private function saidOf( array $ids ): array {
		$now = $this->clock->now()->getTimestamp();
		if ( null === $this->said ) {
			return $this->says( $now, ...$ids );
		}
		$missing = array_values( array_diff( $ids, array_keys( $this->said ) ) );
		if ( array() !== $missing ) {
			$this->said += $this->says( $now, ...$missing );
		}
		return array_intersect_key( $this->said, array_flip( $ids ) );
	}
}
