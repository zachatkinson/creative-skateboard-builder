<?php
/**
 * What is kept of the kits' parts, forgotten, aged and written again.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Port\Clock;
use CreativeBranding\SkateboardBuilder\Port\KitCache;
use CreativeBranding\SkateboardBuilder\Port\PriceContext;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\PartTerms;
use CreativeBranding\SkateboardBuilder\Support\Primed;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The parts' rows kept between requests (`KeptPartFacts`) and the offers held for one (`WooKitOffers`), told of what
 * moved: forgotten for a product saved, aged for a term, written again by a background job, settled when asked. It
 * was a third of `WooKits`, beside reading the kits and which slots take a part (the 1.10.0 audit's ALL-E4, D-2982).
 * `WooKits` makes one from what its copy holds each time it is asked, since each of its with-ers changes what that
 * is, and passes on; it still answers `Port\KitCache` in the container, as 1.9.0's does (D-208).
 *
 * @since 1.10.0
 */
final class WooKitCache implements KitCache {

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param WooKitOffers                                          $offers What the kits' slots offer, held for a request.
	 * @param KeptPartFacts                                         $kept   The parts' rows, kept between requests.
	 * @param PriceContext                                          $prices What a price depends on beside the part.
	 * @param Clock                                                 $clock  The time.
	 * @param \Closure(): array<int, array{name: string, kit: Kit}> $kits   Reads every kit (`WooKits::all()`).
	 */
	public function __construct( private WooKitOffers $offers, private KeptPartFacts $kept, private PriceContext $prices, private Clock $clock, private \Closure $kits ) {}

	/**
	 * Forget what is kept of these products, or of every product when none is named.
	 *
	 * @since 1.10.0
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
	 * @since 1.10.0
	 *
	 * @param int ...$ids Products' and variations' IDs.
	 */
	public function warm( int ...$ids ): void {
		self::unread( ...$ids );
		// The parts' posts read together, not a query a part as each one's parent is asked (the 1.9.0 audit's ALL-E4).
		Primed::posts( array_values( array_unique( $ids ) ), false, false );
		$owners = array();
		foreach ( $ids as $id ) {
			$parent                                = Cast::int( wp_get_post_parent_id( $id ) );
			$owners[ $parent > 0 ? $parent : $id ] = true;
		}
		self::unread( ...array_diff( array_keys( $owners ), $ids ) );
		$wanted = array();
		foreach ( ( $this->kits )() as $read ) {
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
		// Through `fresh()`, which takes the parts' forget marks before it reads them, so a part the shop changes while
		// this job reads it is left to be read again, not kept as it was (#392, D-3875). What moved here is settled
		// first, so each part forgotten or aged is read; one a request has read again since is fresh, and kept.
		$now = $this->clock->now()->getTimestamp();
		$this->kept->fresh( $this->prices->key(), $now, $wanted, fn( array $ids ): array => $this->offers->says( $now, ...$ids ) );
	}

	/**
	 * Drop what this request holds of these posts, so they are read from the shop as it is now (#416). Action Scheduler
	 * runs a batch of jobs in one request and empties WordPress's runtime cache only once the batch is done, so what an
	 * earlier job read of a part can be older than another request's change, and older than the forget that change
	 * made, which `fresh()` would then not see. The posts and their meta are all a part's row reads that moves.
	 *
	 * @param int ...$ids Posts' IDs.
	 */
	private static function unread( int ...$ids ): void {
		foreach ( $ids as $id ) {
			wp_cache_delete( $id, 'posts' );
			wp_cache_delete( $id, 'post_meta' );
		}
	}

	/**
	 * Delete the rows of what moved in this request, in one go: a product's save tells of the same product a dozen
	 * times over, once for each taxonomy it sets, and a row is deleted once. The kept rows run it themselves when the
	 * request ends, and before this request reads a row (C-68); this is for a caller that must see them settled
	 * sooner, as the tests of a save's request do.
	 *
	 * @since 1.10.0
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
	 * @since 1.10.0
	 *
	 * @param string $taxonomy The term's taxonomy.
	 */
	public function termMoved( string $taxonomy ): void {
		if ( PartTerms::inRows( $taxonomy ) ) {
			$this->offers->drop();
			$this->kept->ageAll();
		}
	}
}
