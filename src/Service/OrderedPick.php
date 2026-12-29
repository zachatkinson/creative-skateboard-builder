<?php
/**
 * One slot of a build on an order.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A slot's part as it was sold, from the kit's snapshot, and the order's line that holds it now.
 *
 * @since 0.8.0
 */
final readonly class OrderedPick {

	/**
	 * Constructor.
	 *
	 * @since 0.8.0
	 *
	 * @param string                $slot     The slot's key; nothing reads it.
	 * @param string                $label    The slot's label as the shopper read it; its key where none was kept.
	 * @param string                $name     The part's name when it was sold; empty where none was kept.
	 * @param string                $sku      The part's SKU when it was sold; empty where it had none.
	 * @param int                   $part     The part's product or variation ID.
	 * @param int                   $quantity How many of it one board takes.
	 * @param array<string, string> $specs    Its specs when it was sold, spec key to value as the index held them.
	 * @param int                   $item     The order item that holds it now, 0 where none does; nothing reads it.
	 */
	public function __construct(
		/**
		 * The slot's key, which nothing reads.
		 *
		 * @api 1.6.0's OrderReading builds a pick with it as its first argument, and its code may run on this class in the
		 *      update's request (D-208, D-1450).
		 * @deprecated 1.7.0 Kept as a public property that nothing reads: each release's `OrderReading` builds this with
		 *             8 arguments (`constructions.json`, D-1450), a required parameter that can't be left out; it goes
		 *             in 2.0.0 (D-4193).
		 */
		public string $slot,
		public string $label,
		public string $name,
		public string $sku,
		public int $part,
		public int $quantity,
		public array $specs,
		/**
		 * The order item that holds it now, which nothing reads.
		 *
		 * @api 1.6.0's OrderReading builds a pick with it as its eighth argument, and its code may run on this class in the
		 *      update's request (D-208, D-1450).
		 * @deprecated 1.7.0 Kept as a public property that nothing reads: each release's `OrderReading` builds this with
		 *             8 arguments (`constructions.json`, D-1450), a required parameter that can't be left out; it goes
		 *             in 2.0.0 (D-4193).
		 */
		public int $item
	) {}
}
