<?php
/**
 * One deck as a kit's deck step offers it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\InvalidMoney;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Pricing\Pricer;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\Money;
use CreativeBranding\SkateboardBuilder\Port\ShopSettings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A placement asks one thing of the kit: whether the deck it names is one its deck step offers, and how large it is.
 * `ArtPlacing` asked `BuildState`, which reads every slot's parts and walks the fit engine over them to answer, for
 * each placement of a drag, one every 150 ms: 81 ms at the median on a catalogue of 2,000 parts, and 35 queries for
 * the first (the release audit's PERF-4, D-3055). Here the one deck is read, as the cart reads a build's parts
 * (`Kits::picked()`, D-134), in the kit as it reads.
 *
 * A shop whose builds can't be priced places nothing, as before: `BuildState` threw for it. Its two causes are the
 * shop's, not the build's, a discount out of range and more price decimals than a fee has, and both are asked of the
 * pricer with no part.
 *
 * @since 1.10.0
 */
final class OfferedDeck {

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param Kits         $kits     The kits and their parts.
	 * @param ShopSettings $settings The shop's settings, for the discount.
	 * @param Money        $money    The shop's currency, for its decimals.
	 */
	public function __construct( private Kits $kits, private ShopSettings $settings, private Money $money ) {}

	/**
	 * The deck and its kit, or null where the shop has no such kit, the part is not one its deck step offers, or the
	 * shop's builds can't be priced.
	 *
	 * @since 1.10.0
	 *
	 * @param int $kit  The kit product's ID.
	 * @param int $deck The deck's part ID.
	 * @return array{0: Part, 1: Kit}|null
	 */
	public function of( int $kit, int $deck ): ?array {
		$read = $this->kits->kit( $kit );
		$slot = $read?->slots->get( SlotKey::DECK );
		// A kit that reads has a deck step, its first (`Slots`), so no slot is no kit.
		if ( null === $slot ) {
			return null;
		}
		try {
			( new Pricer() )->quote( $read, array(), true, $this->settings->terms()->discount, ShopDecimals::of( $this->money ) );
		} catch ( InvalidMoney ) {
			return null;
		}
		$part = $this->kits->picked( array( SlotKey::DECK => array( $slot, $deck ) ) )[ SlotKey::DECK ] ?? null;
		return null === $part ? null : array( $part, $read );
	}
}
