<?php
/**
 * The shop's kits.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A kit is a product a shopper builds from parts (spec: Vocabulary): a product of the kit type, with its documents: four, and from 0.7.0 the picture's.
 *
 * What the kits' slots offer is `Port\KitOffers`, which this port extends, and what is kept of the parts
 * `Port\KitCache` (the 1.8.0 release audit's COH-16, D-2051). This port still declares the offers, and `forget()` and
 * `warm()`, as 1.7.0's code calls them through it, and a request that began on 1.7.0 runs on this release's adapter
 * (D-208): the offers by inheriting them, so every method 1.7.0 calls is still a method of this port. A caller that
 * needs only the offers is given `KitOffers`; 1.13.0 has the rest ask for it too, as 1.9.0's container still lists
 * `forget()` and `warm()` on this port's adapter (`services.json`, D-2584).
 *
 * @since 0.3.0
 * @since 1.8.0 Extends `Port\KitOffers` (D-2051).
 */
interface Kits extends KitOffers {

	/**
	 * Every kit whose documents read, by the kit product's ID.
	 *
	 * @since 0.3.0
	 *
	 * @return array<int, array{name: string, kit: Kit}>
	 */
	public function all(): array;

	/**
	 * One kit, or null when the product is no kit or its documents do not read. A request for one kit reads one.
	 *
	 * @since 0.4.0
	 *
	 * @param int $id The kit product's ID.
	 */
	public function kit( int $id ): ?Kit;

	/**
	 * Every kit product's ID, whatever its documents hold, for what must leave each one out of a listing.
	 *
	 * @since 0.4.0
	 *
	 * @return list<int>
	 */
	public function ids(): array;

	/**
	 * Forget what is kept of these products and variations, or of every one when none is named.
	 *
	 * @since 0.4.0
	 * @since 1.7.0 This release asks `Port\KitCache`, which the same adapter answers (S2-19, D-1823).
	 * @api 1.15.0's container lists it on `Adapter\WooKits` (`tests/Fixtures/previous-release/services.json`), and a
	 *      request that began on 1.15.0 may still run it on this release's adapter (D-208, D-1610): its `IndexJobs` and
	 *      `PartsUpkeepJobs` call it on a `Port\Kits` (D-4281). It goes in 1.17.0 if 1.16.0's list no longer names it
	 *      (D-2015, D-3686).
	 *
	 * @deprecated 1.7.0 Use `Port\KitCache::forget()`.
	 *
	 * @param int ...$ids Products' and variations' IDs.
	 */
	public function forget( int ...$ids ): void;

	/**
	 * Read these products and variations from the shop now and keep what a build is told of them, for the prices
	 * a visitor nothing is known of is shown: the background job's work, so that no visitor's request does it
	 * (issue #28). A product no kit's slot could offer is passed over.
	 *
	 * @since 0.6.0
	 * @since 1.7.0 This release asks `Port\KitCache`, which the same adapter answers (S2-19, D-1823).
	 * @api 1.15.0's container lists it on `Adapter\WooKits` (`tests/Fixtures/previous-release/services.json`), and a
	 *      request that began on 1.15.0 may still run it on this release's adapter (D-208, D-1610): its `IndexJobs` and
	 *      `PartsUpkeepJobs` call it on a `Port\Kits` (D-4281). It goes in 1.17.0 if 1.16.0's list no longer names it
	 *      (D-2015, D-3686).
	 *
	 * @deprecated 1.7.0 Use `Port\KitCache::warm()`.
	 *
	 * @param int ...$ids Products' and variations' IDs.
	 */
	public function warm( int ...$ids ): void;

	/**
	 * The keys of the slots, in these kits, whose sources take a product or variation, whether or not a shopper
	 * could buy it yet: a part's specs are filled in before it is published.
	 *
	 * @since 0.4.0
	 *
	 * @param int $product The product's or variation's ID.
	 * @param Kit ...$kits The kits, as all() gave them.
	 * @return list<string>
	 */
	public function slotsOf( int $product, Kit ...$kits ): array;

	/**
	 * Whether a visitor may see this kit: it is a kit, published, and has no password.
	 *
	 * @since 0.4.0
	 *
	 * @param int $kit A product's ID.
	 */
	public function isPublic( int $kit ): bool;
}
