<?php
/**
 * The slots many parts fill, and the parts a slot's sources find, without a product loaded for each.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotSources;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What `Kits` asks one product at a time, asked of a batch: the import's plan, a reindex's renditions and Site Health
 * asked `Kits::slotsOf()` once a part, a product query each, the renditions' update step loaded every drawn product to
 * choose 200 (PERF-7, PERF-12, D-1774), and a product's page read each kit again to choose one (PERF-8, D-1776). An interface of its own, as 1.6.0's `Kits` has no such methods and a
 * request that began on 1.6.0 can hold that interface (D-1352). `Adapter\WooKits` implements both; a caller asks
 * whether its kits do, and asks one part at a time where they do not.
 *
 * @since 1.7.0
 */
interface PartSlots {

	/**
	 * The keys of the slots, in these kits, that take each of these products or variations, as `Kits::slotsOf()`
	 * gives them, with every product loaded in one go.
	 *
	 * @since 1.7.0
	 *
	 * @param array<int> $parts   Products' and variations' IDs, by any keys: only the IDs are read.
	 * @param Kit        ...$kits The kits.
	 * @return array<int, list<string>> By part, every part asked for.
	 */
	public function slotsOfEach( array $parts, Kit ...$kits ): array;

	/**
	 * The IDs a slot's sources find, the products it names among them and the variations of each, whatever their
	 * status, with no product loaded: what a slot could offer, before each is asked whether it may be sold.
	 *
	 * @since 1.7.0
	 *
	 * @param SlotSources $sources A slot's sources.
	 * @return list<int>
	 */
	public function found( SlotSources $sources ): array;

	/**
	 * Whether each of these slots' sources takes a product or variation, in order, with it loaded once: a product's
	 * page asks only of each kit's first slot (PERF-8, D-1776).
	 *
	 * @since 1.7.0
	 *
	 * @param int         $product    The product's or variation's ID.
	 * @param SlotSources ...$sources The slots' sources.
	 * @return list<bool>
	 */
	public function takenBy( int $product, SlotSources ...$sources ): array;

	/**
	 * Which of these kits a visitor may see, as `Kits::isPublic()` says, each read in one go.
	 *
	 * @since 1.7.0
	 *
	 * @param int ...$kits Kit products' IDs.
	 * @return list<int>
	 */
	public function publicOf( int ...$kits ): array;
}
