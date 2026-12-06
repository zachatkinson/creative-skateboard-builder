<?php
/**
 * What a kit's slots offer.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Slot;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotSources;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The parts a kit's slots offer: read from the shop now for the owner's screens, from what is kept for a shopper's
 * (D-116), and a build's own as the shop has them now (issue #26). `Port\Kits` reads the kits themselves and
 * `Port\KitCache` keeps the parts (the 1.8.0 release audit's COH-16, D-2051). `Kits` extends this port, so each
 * method 1.7.0's code calls through `Kits` is still one of its methods.
 *
 * @since 1.8.0
 */
interface KitOffers {

	/**
	 * The parts that can fill one of a kit's slots, as the catalogue finds them, with their specs from the index: only parts
	 * a shopper could be shown and could buy. One that is sold out is among them, marked so.
	 *
	 * @since 0.3.0
	 * @since 1.8.0 Declared by this port, which `Kits` extends (COH-16, D-2051).
	 *
	 * @param int    $kit  The kit product's ID.
	 * @param string $slot The slot's key.
	 * @return list<Part>
	 */
	public function candidates( int $kit, string $slot ): array;

	/**
	 * The parts these sources find, as candidates() finds a stored slot's: for sources that are not stored yet, as
	 * when a kit is being saved.
	 *
	 * @since 0.4.0
	 * @since 1.8.0 Declared by this port, which `Kits` extends (COH-16, D-2051).
	 *
	 * @param SlotSources $sources A slot's sources.
	 * @return list<Part>
	 */
	public function parts( SlotSources $sources ): array;

	/**
	 * The parts that can fill one of a kit's slots, as candidates() finds them, from what is kept of each part: a product is read from
	 * the shop only when nothing is kept of it, so a request with a budget can ask (D-116). What is kept is for the
	 * prices this visitor is shown, and is at most two hours old where the shop was not told of a change.
	 *
	 * @since 0.4.0
	 * @since 1.8.0 Declared by this port, which `Kits` extends (COH-16, D-2051).
	 *
	 * @param int  $kit  The kit product's ID.
	 * @param Slot $slot One of its slots, as kit() gave it: its sources are not read again.
	 * @return list<Part>
	 */
	public function offered( int $kit, Slot $slot ): array;

	/**
	 * Do a piece of work that reads many builds of the shop's kits, such as a customer's saved builds, holding each
	 * slot's offered parts for its length, so the parts are read once however many builds share a slot. Nothing is
	 * held past it.
	 *
	 * @since 0.8.0
	 * @since 1.8.0 Declared by this port, which `Kits` extends (COH-16, D-2051).
	 *
	 * @template T
	 * @param \Closure(): T $work The work.
	 * @return T
	 */
	public function together( \Closure $work ): mixed;

	/**
	 * A build's parts as the shop has them now, read from WooCommerce itself and not from what is kept of them,
	 * for a build on its way to the cart or in it (issue #26): each one's price, stock and specs as they are at
	 * this moment. They are read together, so a build of seven parts costs what one part does and not seven times
	 * that (D-134). A slot is left out of the answer when its ID is not one of the slot's parts, or not one a
	 * shopper could be shown and could buy.
	 *
	 * @since 0.5.0
	 * @since 1.8.0 Declared by this port, which `Kits` extends (COH-16, D-2051).
	 *
	 * @param array<int|string, array{Slot, int}> $asked By any key: one of a kit's slots, as kit() gave it, and a
	 *                                               product's or variation's ID.
	 * @return array<int|string, Part> By the same keys.
	 */
	public function picked( array $asked ): array;
}
